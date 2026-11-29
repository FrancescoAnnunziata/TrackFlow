<?php

namespace App\Services\Acube;

use App\Models\Emittente;
use App\Models\Invoice;
use App\Models\Trasmissione;
use Illuminate\Support\Facades\DB;

/**
 * Invia allo SdI, tramite A-Cube, una fattura in bozza di un emittente che
 * usa quel canale.
 *
 * Ordine delle operazioni, pensato perché un errore non lasci buchi:
 * 1. validazione su A-Cube, senza numero definitivo: i dati sbagliati si
 *    scoprono prima di consumare un numero;
 * 2. in transazione: numero (se la fattura non ce l'ha già, come dopo uno
 *    scarto), invio, trasmissione registrata, fattura emessa. Se l'invio
 *    fallisce la transazione si annulla e il numero torna libero.
 */
class AcubeSender
{
    public function __construct(
        private readonly AcubeClient $client,
        private readonly FatturaPaBuilder $builder,
        private readonly Numeratore $numeratore,
    ) {}

    /**
     * Motivo per cui la fattura non si può inviare, o null se si può.
     */
    public function impedimento(Invoice $invoice): ?string
    {
        $invoice->loadMissing(['emittente', 'items']);

        if ($invoice->emittente?->canale_invio !== Emittente::CANALE_ACUBE) {
            return 'L\'emittente di questa fattura non invia con A-Cube.';
        }
        if ($invoice->status !== 'draft') {
            return 'Si inviano solo le fatture in bozza.';
        }
        if ($invoice->items->isEmpty()) {
            return 'La fattura non ha righe.';
        }
        if ($invoice->isCreditNote() && $invoice->related_invoice_id === null) {
            return 'La nota di credito non è collegata alla fattura che storna.';
        }
        $ultima = $invoice->ultimaTrasmissione;
        if ($ultima !== null && in_array($ultima->stato, Trasmissione::STATI_VALIDI, true)) {
            return 'La fattura è già stata inviata allo SdI.';
        }
        if (! $this->client->configured()) {
            return 'A-Cube non è configurato.';
        }

        return null;
    }

    public function send(Invoice $invoice): Trasmissione
    {
        if (($motivo = $this->impedimento($invoice)) !== null) {
            throw new AcubeException($motivo);
        }

        $anno = $invoice->issue_date->year;
        $provvisorio = $invoice->number ?: Numeratore::formatta($invoice->type, 0, $anno);
        $this->client->validate($this->builder->build($invoice, $provvisorio));

        return DB::transaction(function () use ($invoice, $anno): Trasmissione {
            $numero = $invoice->number ?: $this->numeratore->assegna($invoice->emittente, $invoice->type, $anno);
            $uuid = $this->client->send($this->builder->build($invoice, $numero));

            $invoice->forceFill([
                'number' => $numero,
                'status' => 'sent',
                'canale' => Emittente::CANALE_ACUBE,
            ])->save();

            return $invoice->trasmissioni()->create([
                'canale' => Emittente::CANALE_ACUBE,
                'id_esterno' => $uuid,
                'stato' => Trasmissione::STATO_IN_ATTESA,
                'inviata_il' => now(),
            ]);
        });
    }
}
