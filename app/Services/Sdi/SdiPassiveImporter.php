<?php

namespace App\Services\Sdi;

use App\Models\Emittente;
use App\Models\PassiveInvoice;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Importa in TrackFlow le fatture ricevute dagli emittenti che usano Openapi
 * (dal 2027 la P.IVA personale), come si fa da Fatture in Cloud per G8 Labs.
 * Le fatture arrivano dal webhook una alla volta (importUuid) e dal controllo
 * orario, che rilegge quelle degli ultimi giorni (import).
 *
 * Si importano fatture (TD01, TD02, TD06, TD24, TD25) e note di credito (TD04).
 * Integrazioni e autofatture (TD16-TD19, TD20...) non sono acquisti da pagare:
 * si saltano e si contano, così chi legge il riepilogo sa che esistono.
 */
class SdiPassiveImporter
{
    private const FATTURE = ['TD01', 'TD02', 'TD06', 'TD24', 'TD25', 'TD26', 'TD27'];

    private const DISK = 'public';

    private const DIR = 'passive-invoices';

    public function __construct(private readonly OpenapiSdiClient $client) {}

    /**
     * @return array{importate: int, gia_presenti: int, saltate: array<int, string>}
     */
    public function import(Emittente $emittente, Carbon $dal): array
    {
        $esito = ['importate' => 0, 'gia_presenti' => 0, 'saltate' => []];
        $piva = preg_replace('/^IT/i', '', (string) $emittente->partita_iva);
        if ($piva === '') {
            throw new SdiException("L'emittente {$emittente->nome} non ha la partita IVA.");
        }

        for ($pagina = 1; $pagina <= 50; $pagina++) {
            [$elenco, $altre] = $this->client->supplierInvoices($piva, $dal->toIso8601String(), $pagina);
            foreach ($elenco as $riga) {
                $uuid = (string) ($riga['uuid'] ?? '');
                if ($uuid === '') {
                    continue;
                }
                if ($this->giaImportata($uuid)) {
                    $esito['gia_presenti']++;

                    continue;
                }

                $completa = isset($riga['payload']) ? $riga : $this->client->invoiceWithPayload($uuid);
                $motivo = $this->importOne($emittente, $completa);
                $motivo === null ? $esito['importate']++ : $esito['saltate'][] = $motivo;
            }
            if (! $altre) {
                break;
            }
        }

        return $esito;
    }

    /**
     * Una fattura ricevuta segnalata dal webhook. Il contenuto si rilegge da
     * Openapi: del webhook si usa solo l'identificativo.
     *
     * @return string|null motivo per cui non è stata importata (null anche se c'era già)
     */
    public function importUuid(Emittente $emittente, string $uuid): ?string
    {
        if ($this->giaImportata($uuid)) {
            return null;
        }

        $dati = $this->client->invoiceWithPayload($uuid);
        $destinatario = (string) ($dati['recipient']['business_vat_number_code'] ?? '');
        $piva = preg_replace('/^IT/i', '', (string) $emittente->partita_iva);
        if ($destinatario !== '' && $destinatario !== $piva) {
            return "documento {$uuid} indirizzato a un'altra partita IVA";
        }

        return $this->importOne($emittente, $dati);
    }

    private function giaImportata(string $uuid): bool
    {
        return PassiveInvoice::conIntegrazioni()->where('sdi_uuid', $uuid)->exists();
    }

    /**
     * @param  array<string, mixed>  $dati
     * @return string|null motivo per cui il documento non è stato importato
     */
    private function importOne(Emittente $emittente, array $dati): ?string
    {
        $payload = is_string($dati['payload'] ?? null) ? json_decode($dati['payload'], true) : ($dati['payload'] ?? null);
        if (! is_array($payload)) {
            return 'documento '.$dati['uuid'].' senza contenuto leggibile';
        }

        $body = $payload['fattura_elettronica_body'][0] ?? [];
        $doc = $body['dati_generali']['dati_generali_documento'] ?? [];
        $tipo = strtoupper((string) ($doc['tipo_documento'] ?? $dati['document_type'] ?? ''));
        $numero = trim((string) ($doc['numero'] ?? ''));

        if ($tipo !== 'TD04' && ! in_array($tipo, self::FATTURE, true)) {
            return "{$tipo} {$numero}: integrazione o autofattura, non è un acquisto da pagare";
        }

        $netto = 0.0;
        $iva = 0.0;
        foreach ((array) ($body['dati_beni_servizi']['dati_riepilogo'] ?? []) as $r) {
            $netto += (float) ($r['imponibile_importo'] ?? 0);
            $iva += (float) ($r['imposta'] ?? 0);
        }
        $lordo = filled($doc['importo_totale_documento'] ?? null)
            ? (float) $doc['importo_totale_documento']
            : $netto + $iva;

        $scadenza = null;
        foreach ((array) ($body['dati_pagamento'] ?? []) as $pag) {
            foreach ((array) ($pag['dettaglio_pagamento'] ?? []) as $det) {
                $scadenza ??= $det['data_scadenza_pagamento'] ?? null;
            }
        }

        $fornitore = $this->fornitore($payload['fattura_elettronica_header']['cedente_prestatore'] ?? []);

        DB::transaction(function () use ($emittente, $dati, $fornitore, $numero, $tipo, $doc, $scadenza, $netto, $iva, $lordo): void {
            $passiva = PassiveInvoice::create([
                'emittente_id' => $emittente->id,
                'sdi_uuid' => (string) $dati['uuid'],
                'supplier_id' => $fornitore->id,
                'number' => $numero !== '' ? $numero : (string) $dati['uuid'],
                'type' => $tipo === 'TD04' ? PassiveInvoice::TYPE_CREDIT_NOTE : 'expense',
                'document_date' => $doc['data'] ?? now()->toDateString(),
                'due_date' => $scadenza,
                'amount_net' => round($netto, 2),
                'amount_vat' => round($iva, 2),
                'amount_gross' => round($lordo, 2),
                'currency' => (string) ($doc['divisa'] ?? 'EUR'),
                'payment_status' => PassiveInvoice::STATUS_NOT_PAID,
                'imported' => true,
                'notes' => 'Ricevuta tramite Openapi.',
            ]);

            $path = self::DIR.'/'.Str::ulid().'.pdf';
            Storage::disk(self::DISK)->put($path, $this->client->pdf((string) $dati['uuid']));
            $passiva->forceFill(['attachment' => $path])->save();
        });

        return null;
    }

    /**
     * @param  array<string, mixed>  $cedente
     */
    private function fornitore(array $cedente): Supplier
    {
        $anag = $cedente['dati_anagrafici'] ?? [];
        $paese = strtoupper((string) ($anag['id_fiscale_iva']['id_paese'] ?? 'IT'));
        $codice = (string) ($anag['id_fiscale_iva']['id_codice'] ?? '');
        $nome = trim((string) ($anag['anagrafica']['denominazione'] ?? ''))
            ?: trim(($anag['anagrafica']['nome'] ?? '').' '.($anag['anagrafica']['cognome'] ?? ''));

        if ($codice !== '') {
            $esistente = Supplier::whereIn('vat_number', [$codice, $paese.$codice])->first();
            if ($esistente !== null) {
                return $esistente;
            }
        }

        $sede = $cedente['sede'] ?? [];

        return Supplier::create([
            'name' => $nome !== '' ? $nome : 'Fornitore senza nome',
            'entity_type' => filled($anag['anagrafica']['denominazione'] ?? null) ? 'company' : 'person',
            'vat_number' => $codice !== '' ? $codice : null,
            'tax_code' => $anag['codice_fiscale'] ?? null,
            'address_street' => $sede['indirizzo'] ?? null,
            'address_postal_code' => $sede['cap'] ?? null,
            'address_city' => $sede['comune'] ?? null,
            'address_province' => $sede['provincia'] ?? null,
            'country_iso' => $paese,
            'notes' => 'Creato dall\'import delle fatture ricevute tramite Openapi.',
        ]);
    }
}
