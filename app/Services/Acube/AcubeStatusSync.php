<?php

namespace App\Services\Acube;

use App\Models\Invoice;
use App\Models\NotificaSdi;
use App\Models\Trasmissione;
use App\Models\User;
use App\Notifications\FatturaSdiRespintaNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Aggiorna una trasmissione con lo stato di A-Cube e le ricevute dello SdI.
 *
 * - consegnata o non consegnata: la fattura è emessa; si scarica il PDF di
 *   cortesia se la fattura non ne ha uno;
 * - scartata o in errore: la fattura non esiste per il fisco. Torna in bozza
 *   con lo stesso numero, da correggere e reinviare, e gli admin ricevono una
 *   mail con i motivi.
 */
class AcubeStatusSync
{
    private const DISK = 'public';

    private const DIR = 'issued-invoice-pdfs';

    public function __construct(private readonly AcubeClient $client) {}

    public function sync(Trasmissione $trasmissione): Trasmissione
    {
        if ($trasmissione->id_esterno === null || $trasmissione->isFinale()) {
            return $trasmissione;
        }

        $dati = $this->client->invoice($trasmissione->id_esterno);
        foreach ($this->client->notifications($trasmissione->id_esterno) as $n) {
            if (blank($n['uuid'] ?? null)) {
                continue;
            }
            NotificaSdi::updateOrCreate(['id_esterno' => (string) $n['uuid']], [
                'trasmissione_id' => $trasmissione->id,
                'tipo' => strtoupper((string) ($n['type'] ?? '')),
                'ricevuta_il' => filled($n['created_at'] ?? null) ? Carbon::parse($n['created_at']) : null,
                'nome_file' => $n['file_name'] ?? null,
                'contenuto' => is_array($n['message'] ?? null) ? $n['message'] : null,
            ]);
        }

        $precedente = $trasmissione->stato;
        $trasmissione->load('notifiche');
        $trasmissione->fill([
            'marking' => $dati['marking'] ?? null,
            'nome_file_sdi' => $dati['sdi_file_name'] ?? $trasmissione->nome_file_sdi,
            'stato' => $this->stato($trasmissione, (string) ($dati['marking'] ?? '')),
            'errore' => $this->errore($trasmissione, $dati),
            'ultimo_controllo' => now(),
        ])->save();

        if ($trasmissione->stato !== $precedente) {
            $this->conseguenze($trasmissione);
        }

        return $trasmissione;
    }

    private function stato(Trasmissione $t, string $marking): string
    {
        $tipi = $t->notifiche->pluck('tipo')->all();

        return match (true) {
            in_array('NS', $tipi, true) => Trasmissione::STATO_SCARTATA,
            in_array('RC', $tipi, true) => Trasmissione::STATO_CONSEGNATA,
            in_array('MC', $tipi, true) => Trasmissione::STATO_NON_CONSEGNATA,
            $marking === 'invoice-error' => Trasmissione::STATO_ERRORE,
            in_array($marking, ['sent', 'delivered', 'received'], true) => Trasmissione::STATO_INVIATA,
            default => Trasmissione::STATO_IN_ATTESA,
        };
    }

    /**
     * @param  array<string, mixed>  $dati
     */
    private function errore(Trasmissione $t, array $dati): ?string
    {
        $scarto = $t->notifiche->firstWhere('tipo', 'NS');
        if ($scarto !== null) {
            return implode("\n", $scarto->motivi()) ?: 'Scartata dallo SdI.';
        }
        if (($dati['marking'] ?? null) === 'quarantena') {
            return 'A-Cube sta ritentando l\'invio allo SdI: '.(string) ($dati['notice'] ?? 'nessun dettaglio');
        }
        if (($dati['marking'] ?? null) === 'invoice-error') {
            return (string) ($dati['notice'] ?? 'A-Cube non è riuscito a consegnare la fattura allo SdI.');
        }

        return null;
    }

    private function conseguenze(Trasmissione $t): void
    {
        $invoice = $t->invoice;
        if ($invoice === null) {
            return;
        }

        if (in_array($t->stato, [Trasmissione::STATO_SCARTATA, Trasmissione::STATO_ERRORE], true)) {
            // Non emessa: torna in bozza con il suo numero, che va riusato.
            $invoice->forceFill(['status' => 'draft'])->save();
            Notification::send(
                User::query()->where('role', 'admin')->get(),
                new FatturaSdiRespintaNotification($invoice, $t),
            );

            return;
        }

        if (in_array($t->stato, [Trasmissione::STATO_CONSEGNATA, Trasmissione::STATO_NON_CONSEGNATA], true)
            && blank($invoice->attachment)) {
            $this->salvaPdf($invoice, $t);
        }
    }

    private function salvaPdf(Invoice $invoice, Trasmissione $t): void
    {
        $path = self::DIR.'/'.Str::ulid().'.pdf';
        Storage::disk(self::DISK)->put($path, $this->client->pdf((string) $t->id_esterno));
        $invoice->forceFill(['attachment' => $path])->save();
    }
}
