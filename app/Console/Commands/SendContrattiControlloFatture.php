<?php

namespace App\Console\Commands;

use App\Models\Impostazione;
use App\Notifications\ControlloFattureContrattiNotification;
use App\Services\Contratti\ControlloFatturazione;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendContrattiControlloFatture extends Command
{
    protected $signature = 'contratti:controllo-fatture {--dry-run : Mostra cosa verrebbe inviato senza mandare nulla}';

    protected $description = 'Manda la mail di fine mese con le fatture dei contratti ancora da emettere e i preventivi completati da fatturare.';

    public function handle(ControlloFatturazione $controllo): int
    {
        $oggi = CarbonImmutable::today();
        $contratti = $controllo->contrattiScoperti($oggi);
        $preventivi = $controllo->preventiviDaFatturare();

        foreach ($contratti as $r) {
            $this->line(sprintf('%s · %s → %s', $r['contratto']->client?->name, $r['contratto']->title, $controllo->etichetta($r['contratto'], $oggi)));
        }
        foreach ($preventivi as $q) {
            $this->line(sprintf('Preventivo %s · %s → completato, da fatturare', $q->number, $q->client?->name));
        }

        // Si impostano da Impostazioni → Notifiche, non dal .env.
        $destinatari = Impostazione::destinatariControlloFatture();

        if ($this->option('dry-run')) {
            $this->info('[dry-run] mail non inviata a '.implode(', ', $destinatari).'.');

            return self::SUCCESS;
        }

        // La mail parte anche quando è tutto in regola: così l'assenza della
        // mail non si confonde con «niente da fare».
        foreach ($destinatari as $to) {
            Notification::route('mail', $to)->notify(new ControlloFattureContrattiNotification($contratti, $preventivi, $oggi));
        }

        $this->info('Mail inviata a '.implode(', ', $destinatari).'.');

        return self::SUCCESS;
    }
}
