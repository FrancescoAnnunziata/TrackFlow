<?php

namespace App\Services\Sdi;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Chiamate all'API SDI di Openapi: invio della fattura in XML FatturaPA,
 * stato, ricevute SdI, PDF, fatture ricevute e indirizzi dei webhook.
 * Sandbox e produzione si scelgono con OPENAPI_SDI_ENV; il token Bearer è
 * diverso per i due ambienti.
 */
class OpenapiSdiClient
{
    /** Massimo di fatture per pagina accettato da GET /invoices. */
    private const PER_PAGINA = 30;

    /** Eventi per cui Openapi chiama il webhook di TrackFlow. */
    public const EVENTI_WEBHOOK = [
        'customer-notification',
        'supplier-invoice',
        'invoice-status-quarantena',
        'invoice-status-invoice-error',
    ];

    public function configured(): bool
    {
        return filled(config('services.openapi_sdi.token'));
    }

    public function environment(): string
    {
        return config('services.openapi_sdi.env') === 'production' ? 'production' : 'sandbox';
    }

    /**
     * Invia allo SdI la fattura in XML FatturaPA. Restituisce l'identificativo
     * Openapi della fattura.
     */
    public function send(string $xml): string
    {
        $response = $this->check(
            $this->request()->withBody($xml, 'application/xml')->post($this->url('/invoices')),
            'L\'invio della fattura',
        );
        $uuid = (string) $response->json('data.uuid');

        if ($uuid === '') {
            throw new SdiException('Openapi ha accettato la fattura senza restituirne l\'identificativo.');
        }

        return $uuid;
    }

    /**
     * Stato della fattura (marking, nome file SdI, ...), senza il contenuto.
     *
     * @return array<string, mixed>
     */
    public function invoice(string $uuid): array
    {
        $dati = $this->invoiceWithPayload($uuid);
        unset($dati['payload']);

        return $dati;
    }

    /**
     * Fattura completa, compreso il contenuto FatturaPA in JSON (per le passive).
     *
     * @return array<string, mixed>
     */
    public function invoiceWithPayload(string $uuid): array
    {
        return (array) $this->check($this->request()->get($this->url("/invoices/{$uuid}")), 'La lettura della fattura')->json('data');
    }

    /**
     * Ricevute SdI della fattura (RC, NS, MC, ...).
     *
     * @return array<int, array<string, mixed>>
     */
    public function notifications(string $uuid): array
    {
        $json = $this->check($this->request()->get($this->url("/invoices_notifications/{$uuid}")), 'La lettura delle notifiche SdI')->json('data');

        return array_values((array) $json);
    }

    public function pdf(string $uuid): string
    {
        return $this->check(
            $this->request()->accept('application/pdf')->get($this->url("/invoices_download/{$uuid}")),
            'Il download del PDF',
        )->body();
    }

    /**
     * Una pagina di fatture ricevute dalla P.IVA indicata, arrivate dopo la data.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: bool} fatture e «ci sono altre pagine»
     */
    public function supplierInvoices(string $partitaIva, string $dopo, int $pagina = 1): array
    {
        $json = $this->check($this->request()->get($this->url('/invoices'), [
            'type' => 1,
            'recipient' => $partitaIva,
            'createdAt[after]' => $dopo,
            'page' => $pagina,
            'itemsPerPage' => self::PER_PAGINA,
        ]), 'La lettura delle fatture ricevute')->json();

        return [array_values((array) ($json['data'] ?? [])), (bool) ($json['hasMore'] ?? false)];
    }

    /**
     * Configurazione dell'azienda su Openapi (firma, conservazione, email), o
     * null se la P.IVA non è ancora configurata in questo ambiente.
     *
     * @return array<string, mixed>|null
     */
    public function businessConfiguration(string $partitaIva): ?array
    {
        $response = $this->request()->get($this->url("/business_registry_configurations/{$partitaIva}"));
        if ($response->status() === 404) {
            return null;
        }

        return (array) $this->check($response, 'La lettura della configurazione azienda')->json('data');
    }

    /**
     * Crea la configurazione dell'azienda: serve una volta per P.IVA e per
     * ambiente, prima di inviare fatture. P.IVA ed email sono uniche su tutta
     * la piattaforma Openapi e l'email non si può cambiare; la firma non si
     * modifica senza cancellare e ricreare la configurazione.
     *
     * @return array<string, mixed>
     */
    public function createBusinessConfiguration(string $partitaIva, string $nome, string $email, bool $firma, bool $conservazione): array
    {
        return (array) $this->check(
            $this->request()->asJson()->post($this->url('/business_registry_configurations'), [
                'fiscal_id' => $partitaIva,
                'name' => $nome,
                'email' => $email,
                'apply_signature' => $firma,
                'apply_legal_storage' => $conservazione,
            ]),
            'La creazione della configurazione azienda',
        )->json('data');
    }

    /**
     * Registra l'indirizzo del webhook per tutti gli eventi che servono. La
     * chiamata sostituisce i webhook già registrati per quella P.IVA, e abilita
     * la ricezione delle fatture passive.
     *
     * @return array<int, array<string, mixed>>
     */
    public function configureCallbacks(string $partitaIva, string $url): array
    {
        $callbacks = array_map(fn (string $evento): array => ['event' => $evento, 'url' => $url], self::EVENTI_WEBHOOK);

        return (array) $this->check(
            $this->request()->asJson()->post($this->url('/api_configurations'), ['fiscal_id' => $partitaIva, 'callbacks' => $callbacks]),
            'La registrazione del webhook',
        )->json('data');
    }

    private function request(): PendingRequest
    {
        if (! $this->configured()) {
            throw new SdiException('Openapi non è configurato: manca OPENAPI_SDI_TOKEN nel .env.');
        }

        return Http::acceptJson()
            ->timeout(60)
            ->withToken((string) config('services.openapi_sdi.token'));
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.openapi_sdi.base_url.'.$this->environment()), '/').$path;
    }

    private function check(Response $response, string $operazione): Response
    {
        if ($response->successful() && $response->json('success') !== false) {
            return $response;
        }

        $dettaglio = self::errori($response);
        if ($response->status() === 401) {
            $dettaglio .= ' Controlla OPENAPI_SDI_TOKEN e OPENAPI_SDI_ENV.';
        }

        throw new SdiException(sprintf('%s non è riuscita (HTTP %d): %s', $operazione, $response->status(), $dettaglio));
    }

    /**
     * Errore leggibile dalla risposta di Openapi: messaggio e codice.
     */
    public static function errori(Response $response): string
    {
        $json = $response->json();
        if (! is_array($json)) {
            return trim(mb_substr($response->body(), 0, 300)) ?: 'nessun dettaglio';
        }

        $messaggio = trim((string) ($json['message'] ?? $json['detail'] ?? 'nessun dettaglio'));
        $codice = $json['error'] ?? null;

        return is_scalar($codice) && (string) $codice !== '' ? "{$messaggio} (codice {$codice})" : $messaggio;
    }
}
