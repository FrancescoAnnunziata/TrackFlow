<?php

namespace App\Services\Shopify;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Lettura degli ordini dall'Admin API di Shopify (GraphQL).
 *
 * Un'app con il solo scope `read_orders`: non scriviamo nulla sul negozio.
 * L'unica cosa che ci interessa è quanto è entrato in un dato giorno.
 *
 * Le app del Dev Dashboard danno Client ID e Client secret, con cui si chiede un
 * token che dura 24 ore: lo teniamo in cache e lo rinnoviamo da soli. Le vecchie
 * app create dal pannello del negozio (non più creabili dal 2026) hanno invece
 * un token permanente, che se presente ha la precedenza.
 */
class ShopifyClient
{
    public function __construct(
        private readonly ?string $domain = null,
        private readonly ?string $token = null,
        private readonly ?string $apiVersion = null,
        private readonly ?string $clientId = null,
        private readonly ?string $clientSecret = null,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            domain: config('services.shopify.domain'),
            token: config('services.shopify.token'),
            apiVersion: config('services.shopify.api_version'),
            clientId: config('services.shopify.client_id'),
            clientSecret: config('services.shopify.client_secret'),
        );
    }

    public function isConfigured(): bool
    {
        return filled($this->domain)
            && (filled($this->token) || (filled($this->clientId) && filled($this->clientSecret)));
    }

    /**
     * Gli ordini con data di pagamento (`processedAt`) nell'intervallo dato,
     * estremi inclusi. Segue la paginazione fino in fondo.
     *
     * Di ogni ordine tiene solo ciò che serve al conteggio: quando è stato
     * incassato, il totale, e quanto ne è stato rimborsato finora.
     *
     * @return array<int, array{processed_at: Carbon, gross: float, refunded: float}>
     */
    public function paidOrdersBetween(Carbon $from, Carbon $to): array
    {
        $this->ensureConfigured();

        $filter = sprintf(
            'processed_at:>=%s processed_at:<=%s',
            $from->copy()->startOfDay()->toIso8601String(),
            $to->copy()->endOfDay()->toIso8601String(),
        );

        $orders = [];
        $cursor = null;

        do {
            $page = $this->graphql(self::ORDERS_QUERY, [
                'query' => $filter,
                'cursor' => $cursor,
            ]);

            $connection = $page['orders'] ?? [];

            foreach ($connection['nodes'] ?? [] as $node) {
                $order = $this->normalize($node);

                if ($order !== null) {
                    $orders[] = $order;
                }
            }

            $cursor = ($connection['pageInfo']['hasNextPage'] ?? false)
                ? ($connection['pageInfo']['endCursor'] ?? null)
                : null;
        } while ($cursor !== null);

        return $orders;
    }

    /**
     * Un ordine nella forma che ci serve, oppure null se non va contato.
     *
     * Scartiamo gli ordini di test e quelli non incassati (carrelli abbandonati,
     * bonifici in attesa, ordini annullati prima del pagamento): la soglia del
     * forfettario ragiona per cassa, quindi conta solo ciò che è entrato.
     *
     * @param  array<string, mixed>  $node
     * @return array{processed_at: Carbon, gross: float, refunded: float}|null
     */
    private function normalize(array $node): ?array
    {
        if (($node['test'] ?? false) === true) {
            return null;
        }

        $incassati = ['PAID', 'PARTIALLY_REFUNDED', 'REFUNDED'];

        if (! in_array($node['displayFinancialStatus'] ?? null, $incassati, true)) {
            return null;
        }

        $processedAt = $node['processedAt'] ?? null;

        if (blank($processedAt)) {
            return null;
        }

        return [
            // In ora italiana: è il fuso in cui "il giorno" ha senso qui.
            'processed_at' => Carbon::parse($processedAt)->setTimezone('Europe/Rome'),
            'gross' => (float) ($node['totalPriceSet']['shopMoney']['amount'] ?? 0),
            'refunded' => (float) ($node['totalRefundedSet']['shopMoney']['amount'] ?? 0),
        ];
    }

    /**
     * Esegue una query GraphQL e ritorna il nodo `data`.
     *
     * GraphQL risponde 200 anche quando fallisce, con gli errori nel corpo:
     * vanno controllati a mano o si finisce per salvare zeri credendoli veri.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    private function graphql(string $query, array $variables): array
    {
        $payload = ['query' => $query, 'variables' => $variables];

        $response = $this->client()->post($this->endpoint(), $payload);

        // Token in cache revocato prima della scadenza (app reinstallata, secret
        // ruotato): se ne chiede uno nuovo, una volta sola.
        if ($response->status() === 401 && blank($this->token)) {
            Cache::forget($this->tokenCacheKey());

            $response = $this->client()->post($this->endpoint(), $payload);
        }

        if ($response->failed()) {
            throw new ShopifyException(sprintf(
                'Shopify ha risposto %d: %s',
                $response->status(),
                mb_substr((string) $response->body(), 0, 300),
            ));
        }

        $body = (array) $response->json();

        if (! empty($body['errors'])) {
            $messaggi = array_map(
                fn ($errore) => (string) ($errore['message'] ?? 'errore sconosciuto'),
                (array) $body['errors'],
            );

            throw new ShopifyException('Shopify: '.implode(' · ', $messaggi));
        }

        return (array) ($body['data'] ?? []);
    }

    private function client(): PendingRequest
    {
        return $this->http()->withHeaders(['X-Shopify-Access-Token' => $this->accessToken()]);
    }

    /**
     * Il token da usare: quello permanente se c'è, altrimenti quello a scadenza
     * ottenuto con le credenziali dell'app. In cache sta cifrato.
     */
    private function accessToken(): string
    {
        if (filled($this->token)) {
            return (string) $this->token;
        }

        $cached = Cache::get($this->tokenCacheKey());

        if (is_string($cached)) {
            try {
                return Crypt::decryptString($cached);
            } catch (DecryptException) {
                // APP_KEY cambiata: il valore in cache non serve più.
            }
        }

        $response = $this->http()->asForm()->post($this->url('oauth/access_token'), [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ]);

        $token = $response->json('access_token');

        if ($response->failed() || ! is_string($token) || $token === '') {
            // Il corpo della risposta resta fuori dal messaggio: finisce nei log
            // e a video, e riguarda le credenziali.
            throw new ShopifyException(sprintf(
                'Shopify non ha rilasciato il token (risposta %d): controlla SHOPIFY_CLIENT_ID, SHOPIFY_CLIENT_SECRET e che l\'app sia installata sul negozio.',
                $response->status(),
            ));
        }

        // Cinque minuti di margine, per non usarlo mentre scade.
        $durata = max(60, (int) ($response->json('expires_in') ?? 86399) - 300);
        Cache::put($this->tokenCacheKey(), Crypt::encryptString($token), $durata);

        return $token;
    }

    private function tokenCacheKey(): string
    {
        return 'shopify:token:'.sha1($this->domain.'|'.$this->clientId.'|'.$this->clientSecret);
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()
            ->timeout(30)
            // Shopify limita le chiamate (429) e il rate limit si ricarica in
            // pochi secondi. Su 401/404 invece riprovare non serve: è il token
            // o il dominio a essere sbagliato, e va detto subito.
            ->retry(3, 2000, function ($exception): bool {
                $status = $exception instanceof RequestException
                    ? $exception->response->status()
                    : 0;

                return $status === 429 || $status >= 500 || $status === 0;
            }, throw: false);
    }

    private function endpoint(): string
    {
        return $this->url(sprintf('api/%s/graphql.json', $this->apiVersion));
    }

    private function url(string $path): string
    {
        return sprintf('https://%s/admin/%s', trim((string) $this->domain, '/'), $path);
    }

    private function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new ShopifyException(
                'Shopify non è configurato: servono SHOPIFY_SHOP_DOMAIN, SHOPIFY_CLIENT_ID e SHOPIFY_CLIENT_SECRET.'
            );
        }
    }

    private const ORDERS_QUERY = <<<'GRAPHQL'
        query TrackFlowOrders($query: String!, $cursor: String) {
          orders(first: 250, after: $cursor, query: $query, sortKey: PROCESSED_AT) {
            pageInfo { hasNextPage endCursor }
            nodes {
              id
              processedAt
              test
              displayFinancialStatus
              totalPriceSet { shopMoney { amount } }
              totalRefundedSet { shopMoney { amount } }
            }
          }
        }
        GRAPHQL;
}
