<?php

namespace App\Console\Commands;

use App\Models\Emittente;
use App\Models\Trasmissione;
use App\Services\Acube\AcubeClient;
use App\Services\Acube\AcubePassiveImporter;
use App\Services\Acube\AcubeStatusSync;
use Illuminate\Console\Command;
use Throwable;

/**
 * Giro periodico su A-Cube: aggiorna gli esiti SdI delle fatture inviate e
 * importa le fatture ricevute degli emittenti che usano A-Cube.
 */
class SyncAcube extends Command
{
    protected $signature = 'acube:sync
        {--giorni=30 : Fatture ricevute degli ultimi N giorni da controllare}';

    protected $description = 'Aggiorna gli esiti SdI e importa le fatture ricevute da A-Cube';

    public function handle(AcubeClient $client, AcubeStatusSync $sync, AcubePassiveImporter $importer): int
    {
        if (! $client->configured()) {
            $this->warn('A-Cube non è configurato: niente da fare.');

            return self::SUCCESS;
        }

        $errori = 0;
        $aperte = Trasmissione::query()
            ->where('canale', Emittente::CANALE_ACUBE)
            ->whereNotIn('stato', Trasmissione::STATI_FINALI)
            ->with('invoice')
            ->get();
        foreach ($aperte as $t) {
            try {
                $prima = $t->stato;
                $sync->sync($t);
                if ($t->stato !== $prima) {
                    $this->line(sprintf('Fattura %s: %s → %s', $t->invoice?->number ?? '?', Trasmissione::statoLabel($prima), Trasmissione::statoLabel($t->stato)));
                }
            } catch (Throwable $e) {
                $errori++;
                $this->error("Trasmissione {$t->id}: {$e->getMessage()}");
            }
        }

        $dal = now()->subDays(max(1, (int) $this->option('giorni')));
        foreach (Emittente::where('canale_invio', Emittente::CANALE_ACUBE)->get() as $emittente) {
            try {
                $esito = $importer->import($emittente, $dal);
                $this->line(sprintf('%s: %d passive importate, %d già presenti.', $emittente->nome, $esito['importate'], $esito['gia_presenti']));
                foreach ($esito['saltate'] as $motivo) {
                    $this->line("  saltata: {$motivo}");
                }
            } catch (Throwable $e) {
                $errori++;
                $this->error("Passive di {$emittente->nome}: {$e->getMessage()}");
            }
        }

        return $errori === 0 ? self::SUCCESS : self::FAILURE;
    }
}
