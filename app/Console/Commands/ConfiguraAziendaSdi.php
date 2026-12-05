<?php

namespace App\Console\Commands;

use App\Services\Sdi\OpenapiSdiClient;
use Illuminate\Console\Command;
use Throwable;

/**
 * Crea su Openapi la configurazione dell'azienda (business registry
 * configuration) per una P.IVA: va fatta una volta per ambiente, prima del
 * primo invio. Senza --conferma mostra soltanto cosa invierebbe, perché la
 * configurazione è quasi irreversibile: l'email non si cambia, la firma si
 * cambia solo cancellando e ricreando, e P.IVA ed email sono uniche su tutta
 * la piattaforma. Firma e conservazione restano spente: la conservazione è
 * quella gratuita dell'Agenzia delle Entrate.
 */
class ConfiguraAziendaSdi extends Command
{
    protected $signature = 'sdi:configura
        {partita_iva : P.IVA senza il prefisso IT}
        {--nome= : Nome del titolare della P.IVA}
        {--email= : Email per le comunicazioni di Openapi (non modificabile)}
        {--conferma : Crea davvero la configurazione; senza, mostra solo cosa invierebbe}';

    protected $description = 'Crea su Openapi la configurazione azienda di una P.IVA (firma e conservazione spente)';

    public function handle(OpenapiSdiClient $client): int
    {
        $piva = preg_replace('/^IT/i', '', trim((string) $this->argument('partita_iva')));
        if (! preg_match('/^\d{11}$/', $piva)) {
            $this->error('La P.IVA deve avere 11 cifre.');

            return self::FAILURE;
        }

        try {
            $esistente = $client->businessConfiguration($piva);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($esistente !== null) {
            $this->info("La P.IVA {$piva} è già configurata su Openapi ({$client->environment()}). Nessuna modifica.");
            $this->riepilogo($esistente);

            return self::SUCCESS;
        }

        $nome = trim((string) $this->option('nome'));
        $email = trim((string) $this->option('email'));
        if ($nome === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Servono --nome e un --email valido.');

            return self::FAILURE;
        }

        $dati = [
            'fiscal_id' => $piva,
            'name' => $nome,
            'email' => $email,
            'apply_signature' => false,
            'apply_legal_storage' => false,
        ];

        if (! $this->option('conferma')) {
            $this->warn("Prova senza effetti. Su Openapi ({$client->environment()}) verrebbe creata questa configurazione:");
            $this->riepilogo($dati);
            $this->line('L\'email non si potrà più cambiare. Per crearla, ripetere il comando con --conferma.');

            return self::SUCCESS;
        }

        try {
            $creata = $client->createBusinessConfiguration($piva, $nome, $email, false, false);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Configurazione creata su Openapi ({$client->environment()}).");
        $this->riepilogo($creata ?: $dati);
        $this->line('Restano da fare al passaggio: canale di invio nella pagina Emittenti, sdi:callback e codice destinatario sul portale AdE.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $dati
     */
    private function riepilogo(array $dati): void
    {
        $si = fn ($v): string => $v ? 'sì' : 'no';

        $this->table(['Campo', 'Valore'], [
            ['P.IVA', (string) ($dati['fiscal_id'] ?? '')],
            ['Nome', (string) ($dati['name'] ?? '')],
            ['Email', (string) ($dati['email'] ?? '')],
            ['Firma digitale', $si($dati['apply_signature'] ?? false)],
            ['Conservazione Openapi', $si($dati['apply_legal_storage'] ?? false)],
        ]);
    }
}
