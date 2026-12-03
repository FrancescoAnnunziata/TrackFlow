<?php

namespace App\Notifications;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use App\Models\Trasmissione;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Lo SdI ha scartato una fattura, o Openapi non è riuscito a consegnargliela.
 * Per il fisco la fattura non esiste: va corretta e reinviata con lo stesso
 * numero entro cinque giorni dallo scarto.
 */
class FatturaSdiRespintaNotification extends Notification
{
    public function __construct(public Invoice $invoice, public Trasmissione $trasmissione) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $numero = $this->invoice->number ?: '(senza numero)';
        $cliente = $this->invoice->client?->name ?? 'cliente sconosciuto';
        $esito = $this->trasmissione->stato === Trasmissione::STATO_SCARTATA ? 'scartata dallo SdI' : 'non consegnata allo SdI';

        $mail = (new MailMessage)
            ->subject("Fattura {$numero} {$esito}")
            ->line("La fattura **{$numero}** per **{$cliente}** è stata {$esito}. Per il fisco non è emessa.")
            ->line('Motivo: '.($this->trasmissione->errore ?: 'non indicato.'))
            ->line('La fattura è tornata in bozza con lo stesso numero. Correggila e inviala di nuovo: dopo uno scarto ci sono 5 giorni per reinviarla con lo stesso numero e la stessa data.');

        return $mail->action('Apri la fattura', InvoiceResource::getUrl('view', ['record' => $this->invoice]));
    }
}
