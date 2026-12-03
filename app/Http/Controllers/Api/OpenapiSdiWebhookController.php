<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Emittente;
use App\Models\Trasmissione;
use App\Services\Sdi\SdiPassiveImporter;
use App\Services\Sdi\SdiStatusSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Webhook di Openapi: ricevute SdI delle fatture inviate e fatture ricevute.
 *
 * Chi chiama si riconosce dal segreto nell'indirizzo, che conosce solo
 * Openapi. Del corpo si usano gli identificativi: stato e fatture passive si
 * rileggono comunque dall'API. Fa eccezione la ricevuta SdI, che si salva
 * com'è arrivata perché Openapi la consegna solo qui.
 *
 * Risponde sempre 200 a una chiamata autentica, anche se l'elaborazione
 * fallisce: l'errore va nel log e il controllo orario (sdi:sync) recupera.
 */
class OpenapiSdiWebhookController extends Controller
{
    public function __invoke(Request $request, string $segreto, SdiStatusSync $sync, SdiPassiveImporter $importer): JsonResponse
    {
        $atteso = (string) config('services.openapi_sdi.webhook_secret');
        if (strlen($atteso) < 32 || ! hash_equals($atteso, $segreto)) {
            abort(404);
        }

        $evento = (string) $request->input('event');
        $dati = (array) $request->input('data', []);

        try {
            match ($evento) {
                'customer-notification' => $this->ricevuta($dati, $sync),
                'invoice-status-quarantena', 'invoice-status-invoice-error' => $this->stato($dati, $sync),
                'supplier-invoice' => $this->passiva($dati, $importer),
                default => Log::info('Webhook Openapi SDI: evento ignorato', ['evento' => $evento]),
            };
        } catch (Throwable $e) {
            Log::error('Webhook Openapi SDI: elaborazione non riuscita', ['evento' => $evento, 'errore' => $e->getMessage()]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * @param  array<string, mixed>  $dati
     */
    private function ricevuta(array $dati, SdiStatusSync $sync): void
    {
        $notifica = (array) ($dati['notification'] ?? []);
        $trasmissione = $this->trasmissione((string) ($notifica['invoice_uuid'] ?? ''));
        if ($trasmissione !== null) {
            $sync->registra($trasmissione, $notifica);
        }
    }

    /**
     * @param  array<string, mixed>  $dati
     */
    private function stato(array $dati, SdiStatusSync $sync): void
    {
        $uuid = (string) ($dati['invoice']['uuid'] ?? $dati['invoice_uuid'] ?? $dati['uuid'] ?? '');
        $trasmissione = $this->trasmissione($uuid);
        if ($trasmissione !== null) {
            $sync->sync($trasmissione);
        }
    }

    /**
     * @param  array<string, mixed>  $dati
     */
    private function passiva(array $dati, SdiPassiveImporter $importer): void
    {
        $uuid = (string) ($dati['invoice']['uuid'] ?? '');
        if ($uuid === '') {
            return;
        }

        foreach (Emittente::where('canale_invio', Emittente::CANALE_OPENAPI)->get() as $emittente) {
            $motivo = $importer->importUuid($emittente, $uuid);
            if ($motivo === null) {
                return;
            }
            Log::info('Webhook Openapi SDI: passiva non importata', ['uuid' => $uuid, 'motivo' => $motivo]);
        }
    }

    private function trasmissione(string $uuid): ?Trasmissione
    {
        if ($uuid === '') {
            return null;
        }

        return Trasmissione::where('canale', Emittente::CANALE_OPENAPI)->where('id_esterno', $uuid)->first();
    }
}
