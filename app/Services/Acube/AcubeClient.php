<?php

namespace App\Services\Acube;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Chiamate alle API Italia di A-Cube: login (JWT di 24 ore, tenuto in cache),
 * validazione e invio delle fatture, stato, notifiche SdI, PDF e fatture
 * ricevute. Sandbox e produzione si scelgono con ACUBE_ENV.
 */
class AcubeClient
{
    private const TOKEN_TTL_HOURS = 23;

    public function configured(): bool
    {
        return filled(config('services.acube.email')) && filled(config('services.acube.password'));
    }

    public function environment(): string
    {
        return config('services.acube.env') === 'production' ? 'production' : 'sandbox';
    }

    /**
     * Controlla la fattura senza inviarla. Lancia un'eccezione con gli errori
     * se A-Cube la rifiuta.
     *
     * @param  array<string, mixed>  $fattura
     */
    public function validate(array $fattura): void
    {
        $this->check($this->request()->post($this->url('/invoices/validate'), $fattura), 'La validazione della fattura');
    }

    /**
     * Invia la fattura allo SdI. Restituisce l'identificativo A-Cube.
     *
     * @param  array<string, mixed>  $fattura
     */
    public function send(array $fattura): string
    {
        $response = $this->check($this->request()->post($this->url('/invoices'), $fattura), 'L\'invio della fattura');
        $uuid = (string) $response->json('uuid');

        if ($uuid === '') {
            throw new AcubeException('A-Cube ha accettato la fattura senza restituirne l\'identificativo.');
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
        $dati = (array) $this->check($this->request()->get($this->url("/invoices/{$uuid}")), 'La lettura della fattura')->json();
        unset($dati['payload']);

        return $dati;
    }

    /**
     * Fattura completa, compreso il contenuto FatturaPA (per le passive).
     *
     * @return array<string, mixed>
     */
    public function invoiceWithPayload(string $uuid): array
    {
        return (array) $this->check($this->request()->get($this->url("/invoices/{$uuid}")), 'La lettura della fattura')->json();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function notifications(string $uuid): array
    {
        $json = $this->check($this->request()->get($this->url("/invoices/{$uuid}/notifications")), 'La lettura delle notifiche SdI')->json();

        return array_values((array) ($json['hydra:member'] ?? $json));
    }

    public function pdf(string $uuid): string
    {
        $response = $this->check(
            $this->request()->accept('application/pdf')->get($this->url("/invoices/{$uuid}")),
            'Il download del PDF',
        );

        return $response->body();
    }

    /**
     * Fatture ricevute dalla P.IVA indicata, arrivate dopo la data indicata.
     *
     * @return array<int, array<string, mixed>>
     */
    public function supplierInvoices(string $partitaIva, string $dopo, int $pagina = 1): array
    {
        $json = $this->check($this->request()->get($this->url('/invoices'), [
            'type' => 1,
            'recipient.business_vat_number_code' => $partitaIva,
            'created_at[after]' => $dopo,
            'page' => $pagina,
            'itemsPerPage' => 50,
        ]), 'La lettura delle fatture ricevute')->json();

        return array_values((array) ($json['hydra:member'] ?? $json));
    }

    private function request(): PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->timeout(30)
            ->withToken($this->token());
    }

    private function token(): string
    {
        if (! $this->configured()) {
            throw new AcubeException('A-Cube non è configurato: mancano ACUBE_EMAIL e ACUBE_PASSWORD nel .env.');
        }

        return Cache::remember('acube.token.'.$this->environment(), now()->addHours(self::TOKEN_TTL_HOURS), function (): string {
            $response = Http::acceptJson()->asJson()->timeout(30)->post(
                (string) config('services.acube.login_url.'.$this->environment()),
                ['email' => config('services.acube.email'), 'password' => config('services.acube.password')],
            );

            if (! $response->successful() || blank($response->json('token'))) {
                throw new AcubeException('Accesso ad A-Cube non riuscito: controlla ACUBE_EMAIL, ACUBE_PASSWORD e ACUBE_ENV.');
            }

            return (string) $response->json('token');
        });
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.acube.base_url.'.$this->environment()), '/').$path;
    }

    private function check(Response $response, string $operazione): Response
    {
        if ($response->successful()) {
            return $response;
        }

        if ($response->status() === 401) {
            Cache::forget('acube.token.'.$this->environment());
        }

        throw new AcubeException(sprintf('%s non è riuscita (HTTP %d): %s', $operazione, $response->status(), self::errori($response)));
    }

    /**
     * Errori leggibili dalla risposta di A-Cube (violazioni di validazione o
     * messaggio generico).
     */
    public static function errori(Response $response): string
    {
        $json = $response->json();
        if (! is_array($json)) {
            return trim(mb_substr($response->body(), 0, 300)) ?: 'nessun dettaglio';
        }

        $righe = [];
        foreach ((array) ($json['violations'] ?? []) as $v) {
            $righe[] = trim(($v['propertyPath'] ?? '').': '.($v['message'] ?? ''), ': ');
        }
        foreach ((array) ($json['errors'] ?? []) as $chiave => $v) {
            $righe[] = is_array($v) ? $chiave.': '.implode(', ', array_map('strval', array_filter($v, 'is_scalar'))) : (string) $v;
        }
        if ($righe === []) {
            $righe[] = (string) ($json['hydra:description'] ?? $json['detail'] ?? $json['message'] ?? $json['title'] ?? 'nessun dettaglio');
        }

        return implode('; ', array_filter($righe));
    }
}
