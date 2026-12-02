<?php

use App\Assistant\Tools\ReadContrattiTool;
use App\Filament\Pages\Impostazioni;
use App\Filament\Resources\Contratti\ContrattoResource;
use App\Filament\Resources\Contratti\Pages\ListContratti;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Quotes\Pages\ViewQuote;
use App\Models\Client;
use App\Models\Contratto;
use App\Models\Impostazione;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\ControlloFattureContrattiNotification;
use App\Services\Contratti\ControlloFatturazione;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-02 09:00'));
    $this->user = User::factory()->admin()->create();
    $this->client = Client::create(['name' => 'Cliente Srl', 'emittente_id' => emittenteSocieta()->id, 'vat_rate' => 22]);
});

function contratto(array $attrs = []): Contratto
{
    return Contratto::create($attrs + [
        'client_id' => test()->client->id,
        'title' => 'Canone',
        'starts_on' => '2026-06-01',
        'period_months' => 1,
        'billing_timing' => Client::TIMING_ARREARS,
    ]);
}

function fattura(string $from, string $to, string $status = 'sent', ?Contratto $contratto = null, ?string $issued = null): Invoice
{
    $invoice = Invoice::create([
        'user_id' => test()->user->id, 'client_id' => test()->client->id, 'type' => Invoice::TYPE_INVOICE,
        'issue_date' => $issued ?? $to, 'period_from' => $from, 'period_to' => $to, 'vat_rate' => 22, 'status' => $status,
    ]);
    if ($contratto !== null) {
        $invoice->contratti()->attach($contratto->id);
    }

    return $invoice;
}

it('flags an arrears month as due on its last day, not before', function () {
    $c = contratto(['starts_on' => '2026-11-01']);
    $controllo = app(ControlloFatturazione::class);

    expect($controllo->esito($c, CarbonImmutable::parse('2026-11-29'))['stato'])->toBe(ControlloFatturazione::STATO_IN_REGOLA);
    expect($controllo->etichetta($c, CarbonImmutable::parse('2026-11-30')))->toBe('Da fatturare: novembre 2026');
});

it('flags an advance quarter from its first day and accepts an overlapping invoice', function () {
    $c = contratto(['starts_on' => '2026-09-01', 'period_months' => 3, 'billing_timing' => Client::TIMING_ADVANCE]);
    fattura('2026-09-01', '2026-11-30', 'sent', $c);

    expect(app(ControlloFatturazione::class)->etichetta($c))->toBe('Da fatturare: dicembre 2026 – febbraio 2027');

    fattura('2026-12-01', '2027-02-28', 'draft', $c);
    expect(app(ControlloFatturazione::class)->etichetta($c))->toBe('In bozza: dicembre 2026 – febbraio 2027');
});

it('counts unlinked invoices issued before the contract was registered, but not later ones', function () {
    // Storico: fatture emesse prima che il contratto esistesse in TrackFlow.
    fattura('2026-10-01', '2026-10-31', 'sent', null, '2026-10-31');
    $c = contratto(['starts_on' => '2026-10-01']);

    // Novembre fatturato dopo, ma senza indicare il contratto: non conta.
    $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00'));
    fattura('2026-11-01', '2026-11-30', 'sent', null, '2026-12-05');

    expect(app(ControlloFatturazione::class)->etichetta($c))->toBe('Da fatturare: novembre 2026');
});

it('does not let an invoice of another contract or of a quote cover the period', function () {
    $c = contratto(['starts_on' => '2026-11-01']);
    $altro = contratto(['title' => 'Altro', 'starts_on' => '2026-11-01']);
    fattura('2026-11-01', '2026-11-30', 'sent', $altro);

    $daPreventivo = fattura('2026-11-01', '2026-11-30', 'sent', null, '2026-11-15');
    Quote::create(['user_id' => $this->user->id, 'client_id' => $this->client->id, 'number' => 'P1', 'issue_date' => '2026-11-01', 'estimated_hours' => 6, 'hourly_rate' => 80, 'vat_rate' => 22, 'status' => Quote::STATUS_INVOICED, 'invoice_id' => $daPreventivo->id]);

    expect(app(ControlloFatturazione::class)->etichetta($c))->toBe('Da fatturare: novembre 2026');
    expect(app(ControlloFatturazione::class)->etichetta($altro))->toBe('In regola');
});

it('lets one invoice cover two contracts of the same client', function () {
    $a = contratto(['starts_on' => '2026-11-01']);
    $b = contratto(['title' => 'Manutenzione', 'starts_on' => '2026-11-01']);
    fattura('2026-11-01', '2026-11-30', 'sent', $a)->contratti()->attach($b->id);

    expect(app(ControlloFatturazione::class)->etichetta($a))->toBe('In regola');
    expect(app(ControlloFatturazione::class)->etichetta($b))->toBe('In regola');
});

it('keeps a tacitly renewed contract going and stops an expired one', function () {
    $rinnovato = contratto(['starts_on' => '2025-08-01', 'ends_on' => '2026-07-31', 'tacit_renewal' => true]);
    $scaduto = contratto(['title' => 'Scaduto', 'starts_on' => '2026-02-01', 'ends_on' => '2026-08-01']);

    expect($rinnovato->isActiveOn())->toBeTrue();
    expect($rinnovato->effectiveEndsOn()->format('Y-m-d'))->toBe('2027-07-31');
    expect(app(ControlloFatturazione::class)->etichetta($rinnovato))->toContain('novembre 2026');

    expect($scaduto->isActiveOn())->toBeFalse();
    // Dopo la fine non nasce più niente da fatturare (il periodo di agosto resta, ma è fuori finestra).
    expect(app(ControlloFatturazione::class)->etichetta($scaduto))->not->toContain('novembre');
});

it('only looks back six months', function () {
    $c = contratto(['starts_on' => '2025-01-01']);

    expect(app(ControlloFatturazione::class)->etichetta($c))->not->toContain('2025')
        ->toContain('giugno 2026')->toContain('novembre 2026');
});

it('does not check one-off contracts', function () {
    $c = contratto(['period_months' => null]);

    expect(app(ControlloFatturazione::class)->etichetta($c))->toBe('Una tantum, non controllato');
});

it('lists completed quotes without an invoice, and lets an admin mark a quote completed', function () {
    $this->actingAs($this->user);
    $quote = Quote::create([
        'user_id' => $this->user->id, 'client_id' => $this->client->id, 'number' => 'P2026-010', 'issue_date' => '2026-11-01', 'status' => Quote::STATUS_ACCEPTED,
        'estimated_hours' => 6, 'hourly_rate' => 80, 'vat_rate' => 22, 'accepted_at' => now(),
    ]);

    expect(app(ControlloFatturazione::class)->preventiviDaFatturare())->toHaveCount(0);

    Livewire::test(ViewQuote::class, ['record' => $quote->id])
        ->callAction(TestAction::make('markCompleted'));

    expect($quote->fresh()->completed_at)->not->toBeNull();
    expect(app(ControlloFatturazione::class)->preventiviDaFatturare()->pluck('number')->all())->toBe(['P2026-010']);
});

it('sends the end-of-month mail to every recipient, even when everything is in order', function () {
    Notification::fake();
    Impostazione::set(Impostazione::DESTINATARI_CONTROLLO_FATTURE, ['uno@example.com', 'due@example.com']);

    $this->artisan('contratti:controllo-fatture')->assertSuccessful();

    Notification::assertSentOnDemandTimes(ControlloFattureContrattiNotification::class, 2);
    Notification::assertSentOnDemand(ControlloFattureContrattiNotification::class, function ($n, $channels, AnonymousNotifiable $to) {
        return $to->routes['mail'] === 'due@example.com'
            && str_contains($n->toMail($to)->subject, 'tutto in regola');
    });
});

it('puts the missing invoices in the mail', function () {
    Notification::fake();
    Impostazione::set(Impostazione::DESTINATARI_CONTROLLO_FATTURE, ['uno@example.com']);
    contratto(['starts_on' => '2026-11-01', 'title' => 'Canone SaaS']);

    $this->artisan('contratti:controllo-fatture')->assertSuccessful();

    Notification::assertSentOnDemand(ControlloFattureContrattiNotification::class, function ($n, $channels, AnonymousNotifiable $to) {
        $mail = $n->toMail($to);
        $text = implode("\n", $mail->introLines);

        return str_contains($mail->subject, '1 cosa da controllare')
            && str_contains($text, 'Cliente Srl · Canone SaaS')
            && str_contains($text, 'Da fatturare: novembre 2026');
    });
});

it('gives the assistant the same billing status, with a link', function () {
    $c = contratto(['starts_on' => '2026-11-01', 'title' => 'Canone SaaS']);

    $result = app(ReadContrattiTool::class)->run(['only_open' => true]);

    expect($result->forModel())->toContain("id={$c->id}")
        ->toContain('FATTURAZIONE: Da fatturare: novembre 2026')
        ->toContain('/contratti/'.$c->id.'/edit');
});

it('shows the billing status in the contracts list and filters what is due', function () {
    $this->actingAs($this->user);
    $due = contratto(['starts_on' => '2026-11-01', 'title' => 'Scoperto']);
    $ok = contratto(['starts_on' => '2026-11-01', 'title' => 'Coperto']);
    fattura('2026-11-01', '2026-11-30', 'sent', $ok);

    Livewire::test(ListContratti::class)
        ->assertCanSeeTableRecords([$due, $ok])
        ->filterTable('da_fatturare')
        ->assertCanSeeTableRecords([$due])
        ->assertCanNotSeeTableRecords([$ok]);
});

it('renders the contract pages and the invoice form with the contracts field', function () {
    $this->actingAs($this->user);
    $c = contratto(['services' => [['description' => 'Canone', 'kind' => Contratto::KIND_FEE, 'amount' => 500]]]);
    $invoice = fattura('2026-11-01', '2026-11-30', 'draft', $c);

    $this->get(ContrattoResource::getUrl('create'))->assertOk();
    $this->get(ContrattoResource::getUrl('edit', ['record' => $c]))->assertOk()->assertSee('Voci economiche');
    $this->get(InvoiceResource::getUrl('edit', ['record' => $invoice]))->assertOk()->assertSee('Contratti');
});

it('falls back to the subscriptions recipients when none are set for the billing check', function () {
    config(['services.abbonamenti.promemoria_a' => 'riserva@example.com']);
    expect(Impostazione::destinatariControlloFatture())->toBe(['riserva@example.com']);

    Impostazione::set(Impostazione::DESTINATARI_ABBONAMENTI, ['abbonamenti@example.com']);
    expect(Impostazione::destinatariControlloFatture())->toBe(['abbonamenti@example.com']);

    Impostazione::set(Impostazione::DESTINATARI_CONTROLLO_FATTURE, ['fatture@example.com', 'non-una-mail']);
    expect(Impostazione::destinatariControlloFatture())->toBe(['fatture@example.com']);
});

it('lets a finance user set the mail recipients from the settings page', function () {
    $this->actingAs($this->user);

    Livewire::test(Impostazioni::class)
        ->fillForm(['controllo_fatture' => ['uno@example.com', 'due@example.com'], 'abbonamenti' => ['uno@example.com']])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Impostazione::destinatariControlloFatture())->toBe(['uno@example.com', 'due@example.com']);
    expect(Impostazione::destinatariAbbonamenti())->toBe(['uno@example.com']);
});

it('keeps the settings page away from users who do not manage finance', function () {
    $this->actingAs(User::factory()->create(['role' => 'accountant']));

    $this->get(Impostazioni::getUrl())->assertForbidden();
});
