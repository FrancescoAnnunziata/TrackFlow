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
use App\Services\Billing\RiepilogoGenerazione;
use App\Services\Sdi\FatturaPaBuilder;
use App\Services\Sdi\FatturaPaXml;
use App\Services\Sdi\Numeratore;
use App\Services\Sdi\SdiException;
use App\Services\Sdi\SdiPassiveImporter;
use App\Services\Sdi\SdiSender;
use App\Services\Sdi\SdiStatusSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const API = 'https://test.sdi.openapi.it';

const SEGRETO = 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx';

beforeEach(function () {
    config()->set('services.openapi_sdi', array_merge(config('services.openapi_sdi'), [
        'env' => 'sandbox', 'token' => 'token-di-prova', 'webhook_secret' => SEGRETO,
    ]));
    Storage::fake('public');

    emittentePiva()->update([
        'canale_invio' => Emittente::CANALE_OPENAPI,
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

function fakeOpenapi(array $extra = []): void
{
    Http::fake($extra + [
        API.'/invoices' => Http::response(['data' => ['uuid' => 'uuid-1'], 'success' => true, 'message' => 'Created 1 invoice', 'error' => null]),
    ]);
}

/** Risposta di GET /invoices/{uuid}. */
function statoOpenapi(string $marking): array
{
    return ['data' => ['uuid' => 'uuid-1', 'marking' => $marking, 'sdi_file_name' => 'IT01234567897_00001.xml', 'payload' => '{}'], 'success' => true];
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
        ->toThrow(SdiException::class, 'P.IVA o codice fiscale del cliente, indirizzo del cliente');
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

it('trasforma la fattura nell\'XML FatturaPA con gli elementi dello schema', function () {
    $xml = app(FatturaPaXml::class)->xml(app(FatturaPaBuilder::class)->build(bozzaPiva(), '1/2027'), 'abc-T1');
    $doc = new DOMDocument;
    $doc->loadXML($xml);
    $x = new DOMXPath($doc);
    $x->registerNamespace('p', FatturaPaXml::NAMESPACE_FATTURA);
    $v = fn (string $path): string => (string) $x->evaluate("string(/p:FatturaElettronica/{$path})");

    expect($doc->documentElement->getAttribute('versione'))->toBe('FPR12')
        ->and($v('FatturaElettronicaHeader/DatiTrasmissione/IdTrasmittente/IdCodice'))->toBe('01234567897')
        ->and($v('FatturaElettronicaHeader/DatiTrasmissione/ProgressivoInvio'))->toBe('abcT1')
        ->and($v('FatturaElettronicaHeader/DatiTrasmissione/CodiceDestinatario'))->toBe('ABC1234')
        ->and($v('FatturaElettronicaHeader/CedentePrestatore/DatiAnagrafici/IdFiscaleIVA/IdCodice'))->toBe('01234567897')
        ->and($v('FatturaElettronicaHeader/CedentePrestatore/DatiAnagrafici/RegimeFiscale'))->toBe('RF19')
        ->and($v('FatturaElettronicaHeader/CedentePrestatore/Sede/CAP'))->toBe('20100')
        ->and($v('FatturaElettronicaBody/DatiGenerali/DatiGeneraliDocumento/Numero'))->toBe('1/2027')
        ->and($v('FatturaElettronicaBody/DatiGenerali/DatiGeneraliDocumento/DatiBollo/BolloVirtuale'))->toBe('SI')
        ->and($v('FatturaElettronicaBody/DatiBeniServizi/DettaglioLinee/AliquotaIVA'))->toBe('0.00')
        ->and($v('FatturaElettronicaBody/DatiBeniServizi/DettaglioLinee/Natura'))->toBe('N2.2')
        ->and($v('FatturaElettronicaBody/DatiPagamento/DettaglioPagamento/IBAN'))->toBe('IT60X0542811101000000123456');

    // L'ordine dei blocchi è quello dello schema.
    $header = array_map(fn ($n) => $n->nodeName, iterator_to_array($x->query('/p:FatturaElettronica/FatturaElettronicaHeader/DatiTrasmissione/*')));
    expect($header)->toBe(['IdTrasmittente', 'ProgressivoInvio', 'FormatoTrasmissione', 'CodiceDestinatario']);
});

it('ripete gli elementi delle liste: una DettaglioLinee per riga', function () {
    $invoice = bozzaPiva();
    InvoiceItem::create(['invoice_id' => $invoice->id, 'name' => 'Seconda riga', 'qty' => 2, 'net_price' => 50, 'vat_kind' => InvoiceItem::VAT_STANDARD]);
    $xml = app(FatturaPaXml::class)->xml(app(FatturaPaBuilder::class)->build($invoice->fresh(['items', 'client', 'emittente']), '1/2027'), '1');

    expect(substr_count($xml, '<DettaglioLinee>'))->toBe(2)
        ->and(substr_count($xml, '<DatiRiepilogo>'))->toBe(1);
});

it('invia la fattura in XML assegnando il numero e registrando la trasmissione', function () {
    fakeOpenapi();
    $invoice = bozzaPiva();

    $t = app(SdiSender::class)->send($invoice);

    expect($invoice->fresh()->number)->toBe('1/2027')
        ->and($invoice->fresh()->status)->toBe('sent')
        ->and($invoice->fresh()->canale)->toBe(Emittente::CANALE_OPENAPI)
        ->and($t->stato)->toBe(Trasmissione::STATO_IN_ATTESA)
        ->and($t->id_esterno)->toBe('uuid-1');
    Http::assertSent(fn (Request $r) => $r->url() === API.'/invoices'
        && $r->hasHeader('Content-Type', 'application/xml')
        && $r->hasHeader('Authorization', 'Bearer token-di-prova')
        && str_contains($r->body(), '<Numero>1/2027</Numero>'));
});

it('non consuma il numero se Openapi rifiuta la fattura', function () {
    $rifiuta = true;
    Http::fake([
        API.'/invoices' => function () use (&$rifiuta) {
            return $rifiuta
                ? Http::response(['success' => false, 'message' => 'Parsing error: malformed XML', 'error' => '802', 'data' => null], 422)
                : Http::response(['data' => ['uuid' => 'uuid-1'], 'success' => true]);
        },
    ]);
    $invoice = bozzaPiva();

    expect(fn () => app(SdiSender::class)->send($invoice))->toThrow(SdiException::class, 'malformed XML (codice 802)');
    expect($invoice->fresh()->number)->toBeNull()
        ->and($invoice->fresh()->status)->toBe('draft')
        ->and(Trasmissione::count())->toBe(0);

    $rifiuta = false;
    app(SdiSender::class)->send($invoice->fresh());
    expect($invoice->fresh()->number)->toBe('1/2027');
});

it('in produzione non invia se Openapi è ancora sulla sandbox', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(app(SdiSender::class)->impedimento(bozzaPiva()))->toContain('OPENAPI_SDI_ENV=production');

    config()->set('services.openapi_sdi.env', 'production');
    expect(app(SdiSender::class)->impedimento(bozzaPiva()))->toBeNull();
});

it('segna consegnata la fattura alla ricevuta RC e ne salva il PDF', function () {
    fakeOpenapi([
        API.'/invoices_notifications/uuid-1' => Http::response(['data' => [['uuid' => 'n-1', 'type' => 'RC', 'created_at' => '2027-01-15T10:00:00+00:00', 'file_name' => 'rc.xml', 'message' => []]], 'success' => true]),
        API.'/invoices_download/uuid-1' => Http::response('%PDF-1.4 prova', 200, ['Content-Type' => 'application/pdf']),
        API.'/invoices/uuid-1' => Http::response(statoOpenapi('delivered')),
    ]);
    $invoice = bozzaPiva();
    $t = app(SdiSender::class)->send($invoice);

    app(SdiStatusSync::class)->sync($t);

    expect($t->fresh()->stato)->toBe(Trasmissione::STATO_CONSEGNATA)
        ->and($t->fresh()->nome_file_sdi)->toBe('IT01234567897_00001.xml')
        ->and($invoice->fresh()->attachment)->not->toBeNull();
    Storage::disk('public')->assertExists($invoice->fresh()->attachment);
});

it('riporta in bozza la fattura scartata, avvisa gli admin e la reinvia con lo stesso numero', function () {
    Notification::fake();
    User::factory()->admin()->create();
    $uuid = 'uuid-1';
    fakeOpenapi([
        API.'/invoices' => function () use (&$uuid) {
            return Http::response(['data' => ['uuid' => $uuid], 'success' => true]);
        },
        API.'/invoices_notifications/uuid-1' => Http::response(['data' => [['uuid' => 'n-2', 'type' => 'NS', 'created_at' => '2027-01-15T10:00:00+00:00', 'message' => ['lista_errori' => ['Errore' => ['Codice' => '00305', 'Descrizione' => 'IdFiscaleIVA del CessionarioCommittente non valido']]]]], 'success' => true]),
        API.'/invoices/uuid-1' => Http::response(statoOpenapi('rejected')),
    ]);
    $invoice = bozzaPiva();
    $t = app(SdiSender::class)->send($invoice);

    app(SdiStatusSync::class)->sync($t);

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
    $nuova = app(SdiSender::class)->send($invoice->fresh());

    expect($nuova->id_esterno)->toBe('uuid-2')
        ->and($invoice->fresh()->number)->toBe('1/2027')
        ->and($invoice->fresh()->trasmissioni()->count())->toBe(2);
});

it('registra la ricevuta che arriva dal webhook', function () {
    fakeOpenapi([
        API.'/invoices_download/uuid-1' => Http::response('%PDF-1.4 prova', 200, ['Content-Type' => 'application/pdf']),
        // In sandbox la ricevuta simulata arriva solo dal webhook: l'API la ignora.
        API.'/invoices/uuid-1' => Http::response(statoOpenapi('sent')),
    ]);
    $invoice = bozzaPiva();
    $t = app(SdiSender::class)->send($invoice);

    $this->postJson('/api/webhooks/openapi-sdi/'.SEGRETO, ['event' => 'customer-notification', 'data' => ['notification' => [
        'uuid' => 'n-9', 'invoice_uuid' => 'uuid-1', 'created_at' => '2027-01-15T10:00:00+00:00', 'type' => 'RC',
        'message' => ['identificativo_sdi' => '111'], 'file_name' => 'rc.xml',
    ]]])->assertOk();

    expect($t->fresh()->stato)->toBe(Trasmissione::STATO_CONSEGNATA)
        ->and($t->fresh()->notifiche()->count())->toBe(1)
        ->and($invoice->fresh()->attachment)->not->toBeNull();
});

it('rifiuta il webhook senza il segreto giusto', function () {
    fakeOpenapi();
    $t = app(SdiSender::class)->send(bozzaPiva());

    $this->postJson('/api/webhooks/openapi-sdi/sbagliato', ['event' => 'customer-notification', 'data' => ['notification' => ['uuid' => 'n-1', 'invoice_uuid' => 'uuid-1', 'type' => 'NS']]])
        ->assertNotFound();

    config()->set('services.openapi_sdi.webhook_secret', null);
    $this->postJson('/api/webhooks/openapi-sdi/', [])->assertNotFound();

    expect($t->fresh()->notifiche()->count())->toBe(0);
});

it('non invia una fattura già trasmessa o di un emittente senza Openapi', function () {
    fakeOpenapi();
    $invoice = bozzaPiva();
    app(SdiSender::class)->send($invoice);

    $invoice->forceFill(['status' => 'draft'])->save();
    expect(app(SdiSender::class)->impedimento($invoice->fresh()))->toBe('La fattura è già stata inviata allo SdI.');

    $g8 = Client::create(['name' => 'Cliente G8', 'emittente_id' => emittenteSocieta()->id]);
    expect(app(SdiSender::class)->impedimento(bozzaPiva($g8)))->toBe('L\'emittente di questa fattura non invia con Openapi.');
});

/** Fattura ricevuta come la restituisce GET /invoices. */
function passivaOpenapi(string $uuid, string $tipo, string $numero): array
{
    return ['uuid' => $uuid, 'type' => 1, 'recipient' => ['business_vat_number_code' => '01234567897'], 'payload' => json_encode(['fattura_elettronica_header' => [
        'cedente_prestatore' => ['dati_anagrafici' => ['id_fiscale_iva' => ['id_paese' => 'IT', 'id_codice' => '11111111115'], 'anagrafica' => ['denominazione' => 'Fornitore Prova S.r.l.']], 'sede' => ['indirizzo' => 'Via Fornitori 3', 'cap' => '20100', 'comune' => 'Milano', 'provincia' => 'MI', 'nazione' => 'IT']],
    ], 'fattura_elettronica_body' => [[
        'dati_generali' => ['dati_generali_documento' => ['tipo_documento' => $tipo, 'divisa' => 'EUR', 'data' => '2027-01-10', 'numero' => $numero, 'importo_totale_documento' => '122.00']],
        'dati_beni_servizi' => ['dati_riepilogo' => [['aliquota_iva' => '22.00', 'imponibile_importo' => '100.00', 'imposta' => '22.00']]],
    ]]])];
}

it('importa le fatture ricevute sulla P.IVA, senza doppioni e saltando le integrazioni', function () {
    Http::fake([
        API.'/invoices?*' => Http::response(['data' => [passivaOpenapi('p-1', 'TD01', 'F-1'), passivaOpenapi('p-2', 'TD17', 'AUT-1')], 'page' => 1, 'hasMore' => false, 'success' => true]),
        API.'/invoices_download/p-1' => Http::response('%PDF', 200, ['Content-Type' => 'application/pdf']),
    ]);

    $prima = app(SdiPassiveImporter::class)->import(emittentePiva(), now()->subDays(30));
    $seconda = app(SdiPassiveImporter::class)->import(emittentePiva(), now()->subDays(30));

    $p = PassiveInvoice::where('sdi_uuid', 'p-1')->sole();
    expect($prima['importate'])->toBe(1)
        ->and($prima['saltate'])->toHaveCount(1)
        ->and($seconda['importate'])->toBe(0)
        ->and($seconda['gia_presenti'])->toBe(1)
        ->and($p->emittente_id)->toBe(emittentePiva()->id)
        ->and($p->supplier->name)->toBe('Fornitore Prova S.r.l.')
        ->and((float) $p->amount_gross)->toBe(122.0)
        ->and($p->attachment)->not->toBeNull();
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'type=1') && str_contains($r->url(), 'recipient=01234567897'));
});

it('importa la fattura ricevuta segnalata dal webhook', function () {
    Http::fake([
        API.'/invoices/p-7' => Http::response(['data' => passivaOpenapi('p-7', 'TD01', 'F-7'), 'success' => true]),
        API.'/invoices_download/p-7' => Http::response('%PDF', 200, ['Content-Type' => 'application/pdf']),
    ]);

    $chiama = fn () => $this->postJson('/api/webhooks/openapi-sdi/'.SEGRETO, ['event' => 'supplier-invoice', 'data' => ['invoice' => ['uuid' => 'p-7']]])->assertOk();
    $chiama();
    $chiama();

    expect(PassiveInvoice::where('sdi_uuid', 'p-7')->count())->toBe(1)
        ->and(PassiveInvoice::where('sdi_uuid', 'p-7')->sole()->number)->toBe('F-7');
});

it('registra il webhook su Openapi per gli emittenti che lo usano', function () {
    config()->set('app.url', 'https://trackflow.example');
    Http::fake([API.'/api_configurations' => Http::response(['data' => [], 'success' => true])]);

    $this->artisan('sdi:callback')->assertSuccessful();

    Http::assertSent(fn (Request $r) => $r->url() === API.'/api_configurations'
        && $r['fiscal_id'] === '01234567897'
        && $r['callbacks'][0]['url'] === 'https://trackflow.example/api/webhooks/openapi-sdi/'.SEGRETO
        && collect($r['callbacks'])->pluck('event')->contains('supplier-invoice'));
});

it('mostra «Invia allo SdI» solo sulle bozze degli emittenti con Openapi', function () {
    $this->actingAs(User::factory()->admin()->create());
    $piva = bozzaPiva();
    $g8 = bozzaPiva(Client::create(['name' => 'Cliente G8', 'emittente_id' => emittenteSocieta()->id]));

    Livewire::test(ViewInvoice::class, ['record' => $piva->getRouteKey()])->assertActionVisible('sendToSdi');
    Livewire::test(ViewInvoice::class, ['record' => $g8->getRouteKey()])->assertActionHidden('sendToSdi');
});

it('senza --conferma mostra la configurazione azienda senza crearla', function () {
    Http::fake([API.'/business_registry_configurations/01234567897' => Http::response(['message' => 'Not found'], 404)]);

    $this->artisan('sdi:configura', ['partita_iva' => 'IT01234567897', '--nome' => 'Mario Rossi', '--email' => 'mario@example.com'])
        ->expectsOutputToContain('Prova senza effetti')
        ->assertSuccessful();

    Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
});

it('con --conferma crea la configurazione azienda con firma e conservazione spente', function () {
    Http::fake([
        API.'/business_registry_configurations/01234567897' => Http::response(['message' => 'Not found'], 404),
        API.'/business_registry_configurations' => Http::response(['data' => ['fiscal_id' => '01234567897', 'name' => 'Mario Rossi', 'email' => 'mario@example.com', 'apply_signature' => false, 'apply_legal_storage' => false], 'success' => true]),
    ]);

    $this->artisan('sdi:configura', ['partita_iva' => '01234567897', '--nome' => 'Mario Rossi', '--email' => 'mario@example.com', '--conferma' => true])
        ->expectsOutputToContain('Configurazione creata')
        ->assertSuccessful();

    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && $r->url() === API.'/business_registry_configurations'
        && $r['fiscal_id'] === '01234567897'
        && $r['email'] === 'mario@example.com'
        && $r['apply_signature'] === false
        && $r['apply_legal_storage'] === false);
});

it('non ricrea la configurazione azienda se esiste già', function () {
    Http::fake([API.'/business_registry_configurations/01234567897' => Http::response(['data' => ['fiscal_id' => '01234567897', 'email' => 'vecchia@example.com'], 'success' => true])]);

    $this->artisan('sdi:configura', ['partita_iva' => '01234567897', '--nome' => 'Mario Rossi', '--email' => 'mario@example.com', '--conferma' => true])
        ->expectsOutputToContain('già configurata')
        ->assertSuccessful();

    Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
});

it('scrive in fattura la ragione sociale, se diversa dal nome del cliente', function () {
    $client = clientePiva(['name' => 'Marchio', 'legal_name' => 'SOCIETA PROVA S.R.L.']);
    $anagrafica = fn (Client $c) => app(FatturaPaBuilder::class)->build(bozzaPiva($c), '1/2027')['fattura_elettronica_header']['cessionario_committente']['dati_anagrafici']['anagrafica'];

    expect($anagrafica($client))->toBe(['denominazione' => 'SOCIETA PROVA S.R.L.']);

    $client->update(['legal_name' => null]);

    expect($anagrafica($client->fresh()))->toBe(['denominazione' => 'Marchio']);
});

it('indica l\'invio allo SdI nel riepilogo di generazione', function () {
    $html = app(RiepilogoGenerazione::class)->html(clientePiva()->id, null)->toHtml();

    expect($html)->toContain('Invia allo SdI')->not->toContain('Gestionale esterno');
});
