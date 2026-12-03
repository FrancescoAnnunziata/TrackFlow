<?php

namespace App\Console\Commands;

use App\Models\Emittente;
use App\Services\Sdi\OpenapiSdiClient;
use Illuminate\Console\Command;
use Throwable;

/**
 * Registra su Openapi l'indirizzo del webhook di TrackFlow per gli emittenti
 * che usano Openapi. Va lanciato una volta per ambiente (sandbox e
 * produzione) e di nuovo se cambia l'indirizzo del sito o il segreto. La
 * registrazione abilita anche la ricezione delle fatture passive.
 *
 * Non tocca la configurazione dell'azienda su Openapi (quella si modifica a
 * pagamento): i webhook sono una risorsa separata e gratuita.
 */
class RegistraWebhookSdi extends Command
{
    protected $signature = 'sdi:callback
        {--url= : Indirizzo base del sito, se diverso da APP_URL}';

    protected $description = 'Registra su Openapi il webhook per esiti SdI e fatture ricevute';

    public function handle(OpenapiSdiClient $client): int
    {
        $segreto = (string) config('services.openapi_sdi.webhook_secret');
        if (strlen($segreto) < 32) {
            $this->error('Serve OPENAPI_SDI_WEBHOOK_SECRET nel .env, di almeno 32 caratteri casuali (per esempio: php -r "echo bin2hex(random_bytes(24));").');

            return self::FAILURE;
        }

        $base = rtrim((string) ($this->option('url') ?: config('app.url')), '/');
        $url = $base.'/api/webhooks/openapi-sdi/'.$segreto;

        $emittenti = Emittente::where('canale_invio', Emittente::CANALE_OPENAPI)->get();
        if ($emittenti->isEmpty()) {
            $this->warn('Nessun emittente usa Openapi: imposta prima il canale nella pagina Emittenti.');

            return self::FAILURE;
        }

        $errori = 0;
        foreach ($emittenti as $emittente) {
            $piva = preg_replace('/^IT/i', '', (string) $emittente->partita_iva);
            try {
                $client->configureCallbacks($piva, $url);
                $this->info("{$emittente->nome} ({$client->environment()}): webhook registrato su {$base}/api/webhooks/openapi-sdi/…");
            } catch (Throwable $e) {
                $errori++;
                $this->error("{$emittente->nome}: {$e->getMessage()}");
            }
        }

        return $errori === 0 ? self::SUCCESS : self::FAILURE;
    }
}
