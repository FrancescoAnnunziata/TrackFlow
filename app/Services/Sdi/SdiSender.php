<?php

namespace App\Services\Sdi;

use App\Models\Emittente;
use App\Models\Invoice;
use App\Models\Trasmissione;
use Illuminate\Support\Facades\DB;

/**
 * Invia allo SdI, tramite Openapi, una fattura in bozza di un emittente che
 * usa quel canale.
 *
 * Ordine delle operazioni, pensato perché un errore non lasci buchi:
 * 1. la fattura si prepara con un numero provvisorio: i dati mancanti si
 *    scoprono prima di consumare un numero;
 * 2. in transazione: numero (se la fattura non ce l'ha già, come dopo uno
 *    scarto), invio, trasmissione registrata, fattura emessa. Se Openapi
 *    rifiuta l'XML la transazione si annulla e il numero torna libero.
 */
class SdiSender
{
    public function __construct(
        private readonly OpenapiSdiClient $client,
        private readonly FatturaPaBuilder $builder,
        private readonly FatturaPaXml $xml,
        private readonly Numeratore $numeratore,
    ) {}

    /**
     * Motivo per cui la fattura non si può inviare, o null se si può.
     */
    public function impedimento(Invoice $invoice): ?string
    {
        $invoice->loadMissing(['emittente', 'items']);

        if ($invoice->emittente?->canale_invio !== Emittente::CANALE_OPENAPI) {
            return 'L\'emittente di questa fattura non invia con Openapi.';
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
            return 'Openapi non è configurato: manca OPENAPI_SDI_TOKEN nel .env.';
        }
        // In sandbox la fattura sembrerebbe inviata ma per il fisco non esiste.
        if (app()->isProduction() && $this->client->environment() !== 'production') {
            return 'Openapi è impostato sulla sandbox: da qui la fattura non arriverebbe allo SdI. Nel .env va messo OPENAPI_SDI_ENV=production con il token di produzione.';
        }

        return null;
    }

    public function send(Invoice $invoice): Trasmissione
    {
        if (($motivo = $this->impedimento($invoice)) !== null) {
            throw new SdiException($motivo);
        }

        $anno = $invoice->issue_date->year;
        $this->builder->build($invoice, $invoice->number ?: Numeratore::formatta($invoice->type, 0, $anno));

        return DB::transaction(function () use ($invoice, $anno): Trasmissione {
            $numero = $invoice->number ?: $this->numeratore->assegna($invoice->emittente, $invoice->type, $anno);
            $tentativo = $invoice->trasmissioni()->count() + 1;
            $xml = $this->xml->xml(
                $this->builder->build($invoice, $numero),
                base_convert((string) $invoice->id, 10, 36).'T'.$tentativo,
            );
            $uuid = $this->client->send($xml);

            $invoice->forceFill([
                'number' => $numero,
                'status' => 'sent',
                'canale' => Emittente::CANALE_OPENAPI,
            ])->save();

            return $invoice->trasmissioni()->create([
                'canale' => Emittente::CANALE_OPENAPI,
                'id_esterno' => $uuid,
                'stato' => Trasmissione::STATO_IN_ATTESA,
                'inviata_il' => now(),
            ]);
        });
    }
}
