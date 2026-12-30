<?php

namespace App\Services\Billing;

use App\Models\Client;
use App\Models\Contratto;
use App\Models\Emittente;
use App\Models\Expense;
use App\Support\PeriodoFatturazione;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * Riepilogo mostrato dentro «Genera fattura» prima di generare: canale, IVA,
 * contratti che entrano in fattura e — la parte che si sbaglia più spesso — da
 * quale periodo arrivano le spese.
 *
 * Sui contratti anticipati con conguaglio il periodo delle spese non è quello
 * fatturato ma il precedente: scritto qui si vede prima di generare, invece di
 * scoprirlo dalla fattura vuota.
 */
class RiepilogoGenerazione
{
    public function __construct(private InvoiceBuilder $builder) {}

    public function html(?int $clientId, ?string $periodStart): HtmlString
    {
        $client = $clientId ? Client::find($clientId) : null;

        if ($client === null) {
            return new HtmlString('');
        }

        $righe = [
            'Emittente' => e($client->emittente?->nome ?? '—'),
            'Canale' => match ($client->emittente?->canale_invio) {
                Emittente::CANALE_FIC => '<strong>Fatture in Cloud</strong> — si invia da qui col pulsante «Invia a Fatture in Cloud»',
                Emittente::CANALE_OPENAPI => '<strong>Openapi</strong> — si invia da qui col pulsante «Invia allo SdI»',
                Emittente::CANALE_FISCOZEN => '<strong>Fiscozen</strong> — da <u>ricreare a mano</u> su Fiscozen, qui resta la brutta copia',
                default => '<strong>Gestionale esterno</strong> — non si invia da qui',
            },
        ];

        $iva = (float) ($client->vat_rate ?? 22);
        $righe['IVA'] = $iva > 0
            ? number_format($iva, 0).'% sulle righe standard'
            : '<strong>0%</strong> — regime forfettario, nessuna IVA da aggiungere';

        if (blank($periodStart)) {
            return $this->render($righe);
        }

        $mese = Carbon::parse($periodStart);
        $contratti = $this->builder->contrattiPer($client, $mese);

        if ($contratti->isEmpty()) {
            $righe['Contratti'] = '<strong>Nessun contratto</strong> ha un periodo che comincia in questo mese: la fattura non si può generare.<br>'
                .collect($this->builder->motiviNessunContratto($client, $mese))->map(fn (string $r): string => e($r))->join('<br>');

            return $this->render($righe);
        }

        foreach ($contratti as $i => $contratto) {
            $periodo = PeriodoFatturazione::per($contratto, $mese);
            $testo = '<strong>'.e($contratto->title).'</strong><br>'
                .implode(' · ', [$this->modello($contratto), mb_strtolower($contratto->cadenceLabel()), 'periodo '.$periodo->etichettaPeriodo()]);

            if ($periodo->conguaglioDa !== null) {
                $testo .= '<br>Conguaglio ore '.PeriodoFatturazione::etichetta($periodo->conguaglioDa, $periodo->conguaglioA)
                    .' — ore oltre il minimo garantito del periodo già fatturato';
            }

            $righe[$contratti->count() === 1 ? 'Contratto' : 'Contratto '.($i + 1)] = $testo;
        }

        $principale = $contratti->first(fn (Contratto $c): bool => $c->isHoursBased()) ?? $contratti->first();
        $righe['Rimborsi spese'] = $this->rimborsi($client, PeriodoFatturazione::per($principale, $mese));

        return $this->render($righe);
    }

    /** @param  array<string, string>  $righe */
    private function render(array $righe): HtmlString
    {
        $html = '<div style="display:flex; flex-direction:column; gap:.35rem; font-size:.8rem; line-height:1.45;">';

        foreach ($righe as $etichetta => $valore) {
            $html .= '<div style="display:flex; gap:.5rem;">'
                .'<span style="flex:0 0 8.5rem; opacity:.6;">'.e($etichetta).'</span>'
                .'<span>'.$valore.'</span>'
                .'</div>';
        }

        return new HtmlString($html.'</div>');
    }

    private function modello(Contratto $contratto): string
    {
        return match ($contratto->billing_model) {
            Client::MODEL_FORFAIT => 'forfait '.$this->euro($contratto->forfait_lines
                ? collect($contratto->forfait_lines)->sum('amount')
                : $contratto->forfait_amount).'/mese',
            Client::MODEL_DAILY => 'a giornata '.$this->euro($contratto->daily_rate).'/gg',
            default => 'a ore '.$this->euro($contratto->default_hourly_rate).'/h',
        };
    }

    /**
     * Le spese che finirebbero in fattura, con il periodo da cui arrivano: è la
     * riga che evita di generare la fattura sul trimestre sbagliato.
     */
    private function rimborsi(Client $client, PeriodoFatturazione $periodo): string
    {
        $spese = Expense::query()
            ->where('client_id', $client->id)
            ->whereDate('date', '>=', $periodo->speseDa)
            ->whereDate('date', '<=', $periodo->speseA)
            ->whereDoesntHave('invoices')
            ->get();

        $finestra = $periodo->etichettaSpese();

        $testo = $spese->isEmpty()
            ? "nessuna spesa da riaddebitare in {$finestra}"
            : sprintf(
                '<strong>%d %s</strong> per %s da %s, in art. 15',
                $spese->count(),
                $spese->count() === 1 ? 'spesa' : 'spese',
                $this->euro($spese->sum('amount')),
                $finestra,
            );

        if ($periodo->speseSfasate()) {
            $testo .= '<br><span style="opacity:.75;">⚠️ Contratto anticipato: le spese arrivano dal periodo <u>precedente</u>, non da quello fatturato.</span>';
        }

        return $testo;
    }

    private function euro(mixed $importo): string
    {
        return '€ '.number_format((float) $importo, 2, ',', '.');
    }
}
