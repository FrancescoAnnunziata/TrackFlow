<?php

use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Models\Client;
use App\Models\Emittente;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PassiveInvoice;
use App\Models\Trasmissione;
use App\Models\User;
use App\Notifications\FatturaSdiRespintaNotification;
use App\Services\Acube\AcubeException;
use App\Services\Acube\AcubePassiveImporter;
use App\Services\Acube\AcubeSender;
use App\Services\Acube\AcubeStatusSync;
use App\Services\Acube\FatturaPaBuilder;
use App\Services\Acube\Numeratore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const API = 'https://api-sandbox.acubeapi.com';

beforeEach(function () {
    config()->set('services.acube', array_merge(config('services.acube'), [
        'env' => 'sandbox', 'email' => 'prova@example.com', 'password' => 'segreta',
    ]));
    Storage::fake('public');

    emittentePiva()->update([
        'canale_invio' => Emittente::CANALE_ACUBE,
        'partita_iva' => '01234567897',
        'codice_fiscale' => 'RSSMRA80A01F205X',
        'nome' => 'Mario Rossi',
        'indirizzo' => 'Via Roma 1',
        'cap' => '20100',
        'citta' => 'Milano',
        'provincia' => 'MI',
        'iban' => 'IT60X0542811101000000123456',
    ]);
});

function clientePiva(array $extra = []): Client
{
    return Client::create($extra + [
        'name' => 'Cliente Prova S.r.l.',
        'emittente_id' => emittentePiva()->id,
        'vat_number' => '09876543217',
        'address_street' => 'Via Milano 2',
        'address_postal_code' => '10100',
        'address_city' => 'Torino',
        'address_province' => 'TO',
        'ei_code' => 'ABC1234',
        'vat_rate' => 0,
    ]);
}

function bozzaPiva(?Client $client = null, float $netto = 1000, array $extra = []): Invoice
{
    $client ??= clientePiva();
    $invoice = Invoice::create($extra + [
        'user_id' => User::factory()->admin()->create()->id, 'client_id' => $client->id,
        'issue_date' => '2027-01-15', 'period_from' => '2026-12-01', 'period_to' => '2026-12-31',
        'vat_rate' => 0, 'status' => 'draft',
    ]);
    InvoiceItem::create(['invoice_id' => $invoice->id, 'name' => 'Manutenzione software dicembre', 'qty' => 1, 'net_price' => $netto, 'vat_kind' => InvoiceItem::VAT_STANDARD]);

    return $invoice->fresh(['items', 'client', 'emittente']);
}

function fakeAcube(array $extra = []): void
{
    Http::fake($extra + [
        'common-sandbox.api.acubeapi.com/login' => Http::response(['token' => 'jwt-di-prova']),
        API.'/invoices/validate' => Http::response([], 200),
        API.'/invoices' => Http::response(['uuid' => 'uuid-1'], 202),
    ]);
}

it('prepara una fattura forfettaria con natura N2.2, dicitura e bollo sopra 77,47 €', function () {
    $f = app(FatturaPaBuilder::class)->build(bozzaPiva(), '1/2027');
    $header = $f['fattura_elettronica_header'];
    $body = $f['fattura_elettronica_body'][0];
    $doc = $body['dati_generali']['dati_generali_documento'];

    expect($header['cedente_prestatore']['dati_anagrafici']['regime_fiscale'])->toBe('RF19')
        ->and($header['cedente_prestatore']['dati_anagrafici']['anagrafica'])->toBe(['nome' => 'Mario', 'cognome' => 'Rossi'])
        ->and($header['dati_trasmissione']['codice_destinatario'])->toBe('ABC1234')
        ->and($header['cessionario_committente']['dati_anagrafici']['anagrafica'])->toBe(['denominazione' => 'Cliente Prova S.r.l.'])
        ->and($doc['tipo_documento'])->toBe('TD01')
        ->and($doc['numero'])->toBe('1/2027')
        ->and($doc['dati_bollo'])->toBe(['bollo_virtuale' => 'SI', 'importo_bollo' => '2.00'])
        ->and($doc['importo_totale_documento'])->toBe('1000.00')
        ->and($doc['causale'][0])->toContain('190/2014')
        ->and($body['dati_beni_servizi']['dettaglio_linee'][0]['natura'])->toBe('N2.2')
        ->and($body['dati_beni_servizi']['dati_riepilogo'][0])->toMatchArray(['aliquota_iva' => '0.00', 'natura' => 'N2.2', 'imponibile_importo' => '1000.00', 'imposta' => '0.00'])
        ->and($body['dati_pagamento'][0]['dettaglio_pagamento'][0])->toMatchArray(['modalita_pagamento' => 'MP05', 'iban' => 'IT60X0542811101000000123456']);
});

it('non applica il bollo fino a 77,47 €', function () {
    $doc = app(FatturaPaBuilder::class)->build(bozzaPiva(netto: 77.47), '1/2027')['fattura_elettronica_body'][0]['dati_generali']['dati_generali_documento'];

    expect($doc)->not->toHaveKey('dati_bollo');
});

it('tratta il cliente estero con N2.1, codice XXXXXXX e CAP convenzionale', function () {
    $estero = clientePiva(['name' => 'Foreign Inc.', 'vat_number' => 'CA123456789', 'country_iso' => 'CA', 'country' => 'Canada', 'ei_code' => null, 'address_postal_code' => null, 'tax_code' => null]);
    $f = app(FatturaPaBuilder::class)->build(bozzaPiva($estero, 250), '2/2027');

    expect($f['fattura_elettronica_header']['dati_trasmissione']['codice_destinatario'])->toBe('XXXXXXX')
        ->and($f['fattura_elettronica_header']['cessionario_committente']['dati_anagrafici']['id_fiscale_iva'])->toBe(['id_paese' => 'CA', 'id_codice' => '123456789'])
        ->and($f['fattura_elettronica_header']['cessionario_committente']['sede'])->toMatchArray(['cap' => '00000', 'nazione' => 'CA'])
        ->and($f['fattura_elettronica_body'][0]['dati_beni_servizi']['dettaglio_linee'][0]['natura'])->toBe('N2.1');
});

it('prepara la nota di credito con il riferimento alla fattura stornata', function () {
    $fattura = bozzaPiva();
    $fattura->forceFill(['number' => '3/2027', 'status' => 'sent'])->save();
    $nota = bozzaPiva($fattura->client, 1000, ['type' => Invoice::TYPE_CREDIT_NOTE, 'related_invoice_id' => $fattura->id]);

    $body = app(FatturaPaBuilder::class)->build($nota, 'NC/1/2027')['fattura_elettronica_body'][0];

    expect($body['dati_generali']['dati_generali_documento']['tipo_documento'])->toBe('TD04')
        ->and($body['dati_generali']['dati_fatture_collegate'][0])->toBe(['id_documento' => '3/2027', 'data' => '2027-01-15'])
        ->and($body)->not->toHaveKey('dati_pagamento');
});

it('usa l\'aliquota della fattura in regime ordinario', function () {
    emittentePiva()->update(['regime_fiscale' => Emittente::REGIME_ORDINARIO]);
    $f = app(FatturaPaBuilder::class)->build(bozzaPiva(extra: ['vat_rate' => 22]), '1/2027');
    $riepilogo = $f['fattura_elettronica_body'][0]['dati_beni_servizi']['dati_riepilogo'][0];

    expect($f['fattura_elettronica_header']['cedente_prestatore']['dati_anagrafici']['regime_fiscale'])->toBe('RF01')
        ->and($riepilogo)->toMatchArray(['aliquota_iva' => '22.00', 'imposta' => '220.00', 'esigibilita_iva' => 'I'])
        ->and($f['fattura_elettronica_body'][0]['dati_generali']['dati_generali_documento'])->not->toHaveKey('dati_bollo')
        ->and($f['fattura_elettronica_body'][0]['dati_generali']['dati_generali_documento']['importo_totale_documento'])->toBe('1220.00');
});

it('dice quali dati mancano invece di inviare una fattura incompleta', function () {
    $senzaDati = clientePiva(['vat_number' => null, 'address_street' => null]);

    expect(fn () => app(FatturaPaBuilder::class)->build(bozzaPiva($senzaDati), '1/2027'))
        ->toThrow(AcubeException::class, 'P.IVA o codice fiscale del cliente, indirizzo del cliente');
});

it('numera dopo l\'ultimo numero esistente, con serie separate per fatture e note di credito', function () {
    $esistente = bozzaPiva();
    $esistente->forceFill(['number' => '5/2027', 'status' => 'sent'])->save();
    $n = app(Numeratore::class);

    $numeri = DB::transaction(fn () => [
        $n->assegna(emittentePiva(), Invoice::TYPE_INVOICE, 2027),
        $n->assegna(emittentePiva(), Invoice::TYPE_INVOICE, 2027),
        $n->assegna(emittentePiva(), Invoice::TYPE_CREDIT_NOTE, 2027),
        $n->assegna(emittentePiva(), Invoice::TYPE_INVOICE, 2028),
    ]);

    expect($numeri)->toBe(['6/2027', '7/2027', 'NC/1/2027', '1/2028']);
});

it('invia la fattura assegnando il numero e registrando la trasmissione', function () {
    fakeAcube();
    $invoice = bozzaPiva();

    $t = app(AcubeSender::class)->send($invoice);

    expect($invoice->fresh()->number)->toBe('1/2027')
        ->and($invoice->fresh()->status)->toBe('sent')
        ->and($invoice->fresh()->canale)->toBe(Emittente::CANALE_ACUBE)
        ->and($t->stato)->toBe(Trasmissione::STATO_IN_ATTESA)
        ->and($t->id_esterno)->toBe('uuid-1');
    Http::assertSent(fn (Request $r) => $r->url() === API.'/invoices'
        && $r['fattura_elettronica_body'][0]['dati_generali']['dati_generali_documento']['numero'] === '1/2027'
        && $r->hasHeader('Authorization', 'Bearer jwt-di-prova'));
});

it('non consuma il numero se A-Cube rifiuta la fattura', function () {
    $fase = 'validazione';
    Http::fake([
        'common-sandbox.api.acubeapi.com/login' => Http::response(['token' => 'jwt-di-prova']),
        API.'/invoices/validate' => function () use (&$fase) {
            return $fase === 'validazione'
                ? Http::response(['violations' => [['propertyPath' => 'cessionario', 'message' => 'dato non valido']]], 400)
                : Http::response([], 200);
        },
        API.'/invoices' => function () use (&$fase) {
            return $fase === 'invio' ? Http::response(['detail' => 'errore interno'], 500) : Http::response(['uuid' => 'uuid-1'], 202);
        },
    ]);
    $invoice = bozzaPiva();

    expect(fn () => app(AcubeSender::class)->send($invoice))->toThrow(AcubeException::class, 'cessionario: dato non valido');
    expect($invoice->fresh()->number)->toBeNull()
        ->and($invoice->fresh()->status)->toBe('draft')
        ->and(Trasmissione::count())->toBe(0);

    // Anche un errore all'invio vero annulla il numero.
    $fase = 'invio';
    expect(fn () => app(AcubeSender::class)->send($invoice->fresh()))->toThrow(AcubeException::class, 'errore interno');
    expect($invoice->fresh()->number)->toBeNull();

    $fase = 'ok';
    app(AcubeSender::class)->send($invoice->fresh());
    expect($invoice->fresh()->number)->toBe('1/2027');
});

it('segna consegnata la fattura alla ricevuta RC e ne salva il PDF', function () {
    fakeAcube([
        API.'/invoices/uuid-1/notifications' => Http::response([['uuid' => 'n-1', 'type' => 'RC', 'created_at' => '2027-01-15T10:00:00+00:00', 'file_name' => 'rc.xml', 'message' => []]]),
        API.'/invoices/uuid-1' => fn (Request $r) => $r->hasHeader('Accept', 'application/pdf')
            ? Http::response('%PDF-1.4 prova', 200, ['Content-Type' => 'application/pdf'])
            : Http::response(['uuid' => 'uuid-1', 'marking' => 'delivered', 'sdi_file_name' => 'IT01234567897_00001.xml']),
    ]);
    $invoice = bozzaPiva();
    $t = app(AcubeSender::class)->send($invoice);

    app(AcubeStatusSync::class)->sync($t);

    expect($t->fresh()->stato)->toBe(Trasmissione::STATO_CONSEGNATA)
        ->and($t->fresh()->nome_file_sdi)->toBe('IT01234567897_00001.xml')
        ->and($invoice->fresh()->attachment)->not->toBeNull();
    Storage::disk('public')->assertExists($invoice->fresh()->attachment);
});

it('riporta in bozza la fattura scartata, avvisa gli admin e la reinvia con lo stesso numero', function () {
    Notification::fake();
    User::factory()->admin()->create();
    $uuid = 'uuid-1';
    fakeAcube([
        API.'/invoices' => function () use (&$uuid) {
            return Http::response(['uuid' => $uuid], 202);
        },
        API.'/invoices/uuid-1/notifications' => Http::response([['uuid' => 'n-2', 'type' => 'NS', 'created_at' => '2027-01-15T10:00:00+00:00', 'message' => ['lista_errori' => ['Errore' => ['Codice' => '00305', 'Descrizione' => 'IdFiscaleIVA del CessionarioCommittente non valido']]]]]),
        API.'/invoices/uuid-1' => Http::response(['uuid' => 'uuid-1', 'marking' => 'rejected']),
    ]);
    $invoice = bozzaPiva();
    $t = app(AcubeSender::class)->send($invoice);

    app(AcubeStatusSync::class)->sync($t);

    expect($t->fresh()->stato)->toBe(Trasmissione::STATO_SCARTATA)
        ->and($t->fresh()->errore)->toContain('00305')
        ->and($invoice->fresh()->status)->toBe('draft')
        ->and($invoice->fresh()->number)->toBe('1/2027');
    Notification::assertSentTo(User::where('role', 'admin')->get(), FatturaSdiRespintaNotification::class);

    $this->actingAs(User::where('role', 'admin')->first());
    Livewire::test(ViewInvoice::class, ['record' => $invoice->getRouteKey()])
        ->assertSee('Scartata')
        ->assertSee('00305')
        ->assertActionVisible('sendToSdi');

    $uuid = 'uuid-2';
    $nuova = app(AcubeSender::class)->send($invoice->fresh());

    expect($nuova->id_esterno)->toBe('uuid-2')
        ->and($invoice->fresh()->number)->toBe('1/2027')
        ->and($invoice->fresh()->trasmissioni()->count())->toBe(2);
});

it('non invia una fattura già trasmessa o di un emittente senza A-Cube', function () {
    fakeAcube();
    $invoice = bozzaPiva();
    app(AcubeSender::class)->send($invoice);

    $invoice->forceFill(['status' => 'draft'])->save();
    expect(app(AcubeSender::class)->impedimento($invoice->fresh()))->toBe('La fattura è già stata inviata allo SdI.');

    $g8 = Client::create(['name' => 'Cliente G8', 'emittente_id' => emittenteSocieta()->id]);
    expect(app(AcubeSender::class)->impedimento(bozzaPiva($g8)))->toBe('L\'emittente di questa fattura non invia con A-Cube.');
});

it('importa le fatture ricevute sulla P.IVA, senza doppioni e saltando le integrazioni', function () {
    $payload = fn (string $tipo, string $numero) => json_encode(['fattura_elettronica_header' => [
        'cedente_prestatore' => ['dati_anagrafici' => ['id_fiscale_iva' => ['id_paese' => 'IT', 'id_codice' => '11111111115'], 'anagrafica' => ['denominazione' => 'Fornitore Prova S.r.l.']], 'sede' => ['indirizzo' => 'Via Fornitori 3', 'cap' => '20100', 'comune' => 'Milano', 'provincia' => 'MI', 'nazione' => 'IT']],
    ], 'fattura_elettronica_body' => [[
        'dati_generali' => ['dati_generali_documento' => ['tipo_documento' => $tipo, 'divisa' => 'EUR', 'data' => '2027-01-10', 'numero' => $numero, 'importo_totale_documento' => '122.00']],
        'dati_beni_servizi' => ['dati_riepilogo' => [['aliquota_iva' => '22.00', 'imponibile_importo' => '100.00', 'imposta' => '22.00']]],
    ]]]);
    Http::fake([
        'common-sandbox.api.acubeapi.com/login' => Http::response(['token' => 't']),
        API.'/invoices?*' => Http::response(['hydra:member' => [
            ['uuid' => 'p-1', 'type' => 1, 'payload' => $payload('TD01', 'F-1')],
            ['uuid' => 'p-2', 'type' => 1, 'payload' => $payload('TD17', 'AUT-1')],
        ]]),
        API.'/invoices/p-1' => Http::response('%PDF', 200, ['Content-Type' => 'application/pdf']),
    ]);

    $prima = app(AcubePassiveImporter::class)->import(emittentePiva(), now()->subDays(30));
    $seconda = app(AcubePassiveImporter::class)->import(emittentePiva(), now()->subDays(30));

    $p = PassiveInvoice::where('acube_uuid', 'p-1')->sole();
    expect($prima['importate'])->toBe(1)
        ->and($prima['saltate'])->toHaveCount(1)
        ->and($seconda['importate'])->toBe(0)
        ->and($seconda['gia_presenti'])->toBe(1)
        ->and($p->emittente_id)->toBe(emittentePiva()->id)
        ->and($p->supplier->name)->toBe('Fornitore Prova S.r.l.')
        ->and((float) $p->amount_gross)->toBe(122.0)
        ->and($p->attachment)->not->toBeNull();
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'type=1') && str_contains($r->url(), 'recipient.business_vat_number_code=01234567897'));
});

it('mostra «Invia allo SdI» solo sulle bozze degli emittenti con A-Cube', function () {
    $this->actingAs(User::factory()->admin()->create());
    $piva = bozzaPiva();
    $g8 = bozzaPiva(Client::create(['name' => 'Cliente G8', 'emittente_id' => emittenteSocieta()->id]));

    Livewire::test(ViewInvoice::class, ['record' => $piva->getRouteKey()])->assertActionVisible('sendToSdi');
    Livewire::test(ViewInvoice::class, ['record' => $g8->getRouteKey()])->assertActionHidden('sendToSdi');
});
