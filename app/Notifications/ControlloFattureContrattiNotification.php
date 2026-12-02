<?php

namespace App\Notifications;

use App\Filament\Resources\Contratti\ContrattoResource;
use App\Models\Contratto;
use App\Models\Quote;
use App\Services\Contratti\ControlloFatturazione;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Mail di fine mese: fatture dei contratti ancora da emettere (o in bozza) e
 * preventivi completati senza fattura.
 */
class ControlloFattureContrattiNotification extends Notification
{
    /**
     * @param  Collection<int, array{contratto: Contratto, esito: array}>  $contratti
     * @param  Collection<int, Quote>  $preventivi
     */
    public function __construct(
        public Collection $contratti,
        public Collection $preventivi,
        public CarbonImmutable $oggi,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mese = $this->oggi->locale('it')->translatedFormat('F Y');
        $controllo = app(ControlloFatturazione::class);
        $daFare = $this->contratti->count() + $this->preventivi->count();

        $mail = (new MailMessage)->subject($daFare === 0
            ? "Fatture di {$mese}: tutto in regola"
            : "Fatture di {$mese}: {$daFare} ".($daFare === 1 ? 'cosa' : 'cose').' da controllare');

        if ($daFare === 0) {
            return $mail
                ->line('Tutti i contratti in corso hanno la fattura del periodo, e non ci sono preventivi completati da fatturare.')
                ->action('Apri i contratti', ContrattoResource::getUrl('index', panel: 'app'));
        }

        if ($this->contratti->isNotEmpty()) {
            $mail->line('**Contratti**');
            foreach ($this->contratti as $r) {
                $c = $r['contratto'];
                $mail->line(sprintf(
                    '%s · %s%s: %s',
                    $c->client?->name ?? '—',
                    $c->title,
                    $c->emittente ? ' ('.$c->emittente->nome.')' : '',
                    $controllo->etichetta($c, $this->oggi),
                ));
            }
        }

        if ($this->preventivi->isNotEmpty()) {
            $mail->line('**Preventivi completati senza fattura**');
            foreach ($this->preventivi as $q) {
                $mail->line(sprintf(
                    '%s · %s, completato il %s, imponibile € %s',
                    $q->number,
                    $q->client?->name ?? '—',
                    $q->completed_at->format('d/m/Y'),
                    number_format($q->taxableAmount(), 2, ',', '.'),
                ));
            }
        }

        return $mail
            ->line('«In bozza» vuol dire che la fattura c\'è ma non è ancora stata emessa.')
            ->action('Apri i contratti', ContrattoResource::getUrl('index', panel: 'app'));
    }
}
