<?php

namespace App\Services\Contratti;

use App\Models\Contratto;
use App\Models\Invoice;
use App\Models\Quote;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Confronta i contratti con le fatture emesse e dice cosa manca.
 *
 * Un periodo di un contratto è coperto se esiste una fattura (non nota di
 * credito) il cui periodo dal/al si sovrappone al suo e che:
 *  - è collegata a quel contratto, oppure
 *  - non è collegata a nessun contratto, non nasce da un preventivo ed è
 *    stata emessa prima che il contratto fosse registrato in TrackFlow (lo
 *    storico). Dopo, una fattura conta solo se indica il contratto: una
 *    fattura fuori contratto non deve coprire per sbaglio il canone.
 * Se la fattura che lo copre è ancora una bozza, il periodo è «in bozza».
 *
 * Si guardano solo i periodi dovuti negli ultimi FINESTRA_MESI mesi: i buchi
 * di vecchie importazioni non devono diventare allarmi.
 */
class ControlloFatturazione
{
    public const FINESTRA_MESI = 6;

    public const STATO_IN_REGOLA = 'in_regola';

    public const STATO_DA_FATTURARE = 'da_fatturare';

    public const STATO_IN_BOZZA = 'in_bozza';

    public const STATO_NON_CONTROLLATO = 'non_controllato';

    /**
     * Esito di un contratto alla data.
     *
     * @return array{stato: string, mancanti: array<int, array{from: CarbonImmutable, to: CarbonImmutable, due: CarbonImmutable}>, bozze: array<int, array{from: CarbonImmutable, to: CarbonImmutable, due: CarbonImmutable, invoice_id: int}>}
     */
    public function esito(Contratto $contratto, ?CarbonInterface $oggi = null): array
    {
        $oggi = CarbonImmutable::parse($oggi ?? now())->startOfDay();

        if (! $contratto->isRecurring()) {
            return ['stato' => self::STATO_NON_CONTROLLATO, 'mancanti' => [], 'bozze' => []];
        }

        $periodi = $contratto->duePeriods($oggi, $oggi->subMonthsNoOverflow(self::FINESTRA_MESI));
        $fatture = $this->fattureCandidate($contratto);

        $mancanti = [];
        $bozze = [];

        foreach ($periodi as $periodo) {
            $coprenti = $fatture->filter(fn (Invoice $i): bool => $i->period_from !== null && $i->period_to !== null
                && CarbonImmutable::parse($i->period_from)->lte($periodo['to'])
                && CarbonImmutable::parse($i->period_to)->gte($periodo['from']));

            if ($coprenti->isEmpty()) {
                $mancanti[] = $periodo;

                continue;
            }

            if ($coprenti->every(fn (Invoice $i): bool => $i->status === 'draft')) {
                $bozze[] = $periodo + ['invoice_id' => (int) $coprenti->first()->id];
            }
        }

        $stato = match (true) {
            $mancanti !== [] => self::STATO_DA_FATTURARE,
            $bozze !== [] => self::STATO_IN_BOZZA,
            default => self::STATO_IN_REGOLA,
        };

        return ['stato' => $stato, 'mancanti' => $mancanti, 'bozze' => $bozze];
    }

    /** Testo breve dello stato, per elenco, mail e assistente. */
    public function etichetta(Contratto $contratto, ?CarbonInterface $oggi = null): string
    {
        $esito = $this->esito($contratto, $oggi);

        return match ($esito['stato']) {
            self::STATO_NON_CONTROLLATO => 'Una tantum, non controllato',
            self::STATO_IN_REGOLA => 'In regola',
            self::STATO_DA_FATTURARE => 'Da fatturare: '.$this->elenco($esito['mancanti']),
            self::STATO_IN_BOZZA => 'In bozza: '.$this->elenco($esito['bozze']),
        };
    }

    /**
     * Contratti in corso o finiti da poco che hanno qualcosa da fatturare o in
     * bozza, con il loro esito.
     *
     * @return Collection<int, array{contratto: Contratto, esito: array}>
     */
    public function contrattiScoperti(?CarbonInterface $oggi = null): Collection
    {
        $oggi = CarbonImmutable::parse($oggi ?? now())->startOfDay();

        return Contratto::query()
            ->with(['client', 'emittente'])
            ->whereNotNull('period_months')
            ->whereDate('starts_on', '<=', $oggi)
            ->orderBy('client_id')
            ->get()
            ->map(fn (Contratto $c): array => ['contratto' => $c, 'esito' => $this->esito($c, $oggi)])
            ->filter(fn (array $r): bool => in_array($r['esito']['stato'], [self::STATO_DA_FATTURARE, self::STATO_IN_BOZZA], true))
            ->values();
    }

    /**
     * Preventivi accettati e completati senza una fattura collegata.
     *
     * @return Collection<int, Quote>
     */
    public function preventiviDaFatturare(): Collection
    {
        return Quote::query()
            ->with('client')
            ->where('status', Quote::STATUS_ACCEPTED)
            ->whereNotNull('completed_at')
            ->whereNull('invoice_id')
            ->orderBy('completed_at')
            ->get();
    }

    /** Id dei contratti che hanno qualcosa da fatturare, per il filtro dell'elenco. */
    public function idDaFatturare(?CarbonInterface $oggi = null): array
    {
        return $this->contrattiScoperti($oggi)
            ->filter(fn (array $r): bool => $r['esito']['stato'] === self::STATO_DA_FATTURARE)
            ->map(fn (array $r): int => $r['contratto']->id)
            ->all();
    }

    /** @param  array<int, array{from: CarbonImmutable, to: CarbonImmutable}>  $periodi */
    public function elenco(array $periodi): string
    {
        return collect($periodi)
            ->map(fn (array $p): string => Contratto::periodLabel($p['from'], $p['to']))
            ->implode(', ');
    }

    /** @return Collection<int, Invoice> */
    private function fattureCandidate(Contratto $contratto): Collection
    {
        $daPreventivo = Quote::query()->whereNotNull('invoice_id')->pluck('invoice_id');

        return Invoice::query()
            ->where('client_id', $contratto->client_id)
            ->where(fn ($q) => $q->whereNull('type')->orWhere('type', '!=', Invoice::TYPE_CREDIT_NOTE))
            ->where(fn ($q) => $q
                ->whereHas('contratti', fn ($c) => $c->whereKey($contratto->id))
                ->orWhere(fn ($n) => $n->whereDoesntHave('contratti')
                    ->whereNotIn('id', $daPreventivo)
                    ->whereDate('issue_date', '<=', ($contratto->created_at ?? now())->toDateString())))
            ->get(['id', 'status', 'period_from', 'period_to']);
    }
}
