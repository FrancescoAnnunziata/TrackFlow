<?php

namespace App\Services\Acube;

use App\Models\Emittente;
use App\Models\Invoice;
use App\Models\Numerazione;
use Illuminate\Support\Facades\DB;

/**
 * Assegna il numero progressivo delle fatture che partono da TrackFlow verso
 * A-Cube: «12/2027» per le fatture, «NC/3/2027» per le note di credito, come
 * su Fiscozen. Una serie per emittente, anno e tipo di documento, che riparte
 * da 1 ogni anno.
 *
 * Va chiamato dentro una transazione: la riga della serie resta bloccata fino
 * al commit, così due invii contemporanei non prendono lo stesso numero, e se
 * l'invio fallisce il numero non si consuma.
 */
class Numeratore
{
    public function assegna(Emittente $emittente, string $tipo, int $anno): string
    {
        if (DB::transactionLevel() === 0) {
            throw new AcubeException('Il numero va assegnato dentro una transazione.');
        }

        $serie = Numerazione::query()
            ->where(['emittente_id' => $emittente->id, 'anno' => $anno, 'tipo' => $tipo])
            ->lockForUpdate()
            ->first();

        if ($serie === null) {
            // Prima fattura dell'anno con questo canale: si parte dopo l'ultimo
            // numero già presente (fatture registrate a mano o importate).
            $serie = Numerazione::create([
                'emittente_id' => $emittente->id,
                'anno' => $anno,
                'tipo' => $tipo,
                'ultimo_numero' => $this->ultimoEsistente($emittente, $tipo, $anno),
            ]);
            $serie = Numerazione::whereKey($serie->id)->lockForUpdate()->first();
        }

        $serie->ultimo_numero++;
        $serie->save();

        return self::formatta($tipo, $serie->ultimo_numero, $anno);
    }

    public static function formatta(string $tipo, int $numero, int $anno): string
    {
        return ($tipo === Invoice::TYPE_CREDIT_NOTE ? 'NC/' : '').$numero.'/'.$anno;
    }

    private function ultimoEsistente(Emittente $emittente, string $tipo, int $anno): int
    {
        $prefisso = $tipo === Invoice::TYPE_CREDIT_NOTE ? 'NC\/' : '';

        return (int) Invoice::query()
            ->where('emittente_id', $emittente->id)
            ->where('type', $tipo)
            ->whereYear('issue_date', $anno)
            ->whereNotNull('number')
            ->pluck('number')
            ->map(fn (string $n): int => preg_match('/^'.$prefisso.'(\d+)[a-z]*\/'.$anno.'$/i', trim($n), $m) ? (int) $m[1] : 0)
            ->max();
    }
}
