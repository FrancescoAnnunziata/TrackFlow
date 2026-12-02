<?php

namespace App\Services\Billing;

use App\Models\Client;
use App\Models\Contratto;
use App\Models\Expense;
use App\Models\Hour;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Support\PeriodoFatturazione;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Genera una fattura bozza per un cliente e un mese, guidata SOLO dalle
 * condizioni dei suoi contratti (nessuna regola hardcoded per singolo cliente).
 *
 * Entrano in fattura i contratti periodici del cliente che hanno un periodo
 * che comincia nel mese scelto: se sono più d'uno, una sola fattura con le
 * voci di ciascuno. Copre: forfait; a ore (tariffa unica o per persona);
 * minimo garantito; anticipato con conguaglio del periodo precedente; a
 * giornata. Le spese del cliente entrano una volta sola.
 */
class InvoiceBuilder
{
    /**
     * Contratti che entrano nella fattura del mese indicato.
     *
     * @return Collection<int, Contratto>
     */
    public function contrattiPer(Client $client, CarbonInterface $periodStart): Collection
    {
        $mese = CarbonImmutable::parse($periodStart)->startOfMonth();

        return Contratto::query()
            ->with('client.userRates')
            ->where('client_id', $client->id)
            ->whereNotNull('period_months')
            ->orderBy('starts_on')
            ->get()
            ->filter(fn (Contratto $c): bool => $c->startsPeriodIn($mese))
            ->values();
    }

    /**
     * Spiegazione, una frase per riga, del perché nel mese scelto non si genera
     * niente: per ogni contratto periodico dice quale mese scegliere invece.
     *
     * @return list<string>
     */
    public function motiviNessunContratto(Client $client, CarbonInterface $periodStart): array
    {
        $mese = CarbonImmutable::parse($periodStart)->startOfMonth();
        $periodici = Contratto::query()
            ->where('client_id', $client->id)
            ->whereNotNull('period_months')
            ->orderBy('starts_on')
            ->get();

        if ($periodici->isEmpty()) {
            return [
                'Il cliente non ha contratti con fatturazione periodica.',
                'Crea il contratto dalla scheda del cliente, oppure crea la fattura a mano con «Crea vuota».',
            ];
        }

        return [
            'In '.$mese->locale('it')->translatedFormat('F Y').' non comincia nessun periodo da fatturare.',
            ...$periodici->map(fn (Contratto $c): ?string => $c->motivoNessunPeriodo($mese))->filter()->values()->all(),
            'Scegli il mese in cui comincia il periodo, oppure crea la fattura a mano con «Crea vuota».',
        ];
    }

    /**
     * @param  CarbonInterface  $periodStart  Primo mese del periodo da fatturare.
     *
     * @throws BillingException se nel mese non comincia il periodo di nessun contratto,
     *                          o se più contratti calcolano le righe dalle stesse ore.
     */
    public function build(Client $client, CarbonInterface $periodStart): Invoice
    {
        $contratti = $this->contrattiPer($client, $periodStart);

        if ($contratti->isEmpty()) {
            throw new BillingException(implode(' ', $this->motiviNessunContratto($client, $periodStart)));
        }

        if ($contratti->filter(fn (Contratto $c): bool => $c->isHoursBased())->count() > 1) {
            throw new BillingException('Più contratti di questo cliente si calcolano dalle ore registrate: le stesse ore finirebbero due volte in fattura. Genera la fattura a mano.');
        }

        $mese = CarbonImmutable::parse($periodStart)->startOfMonth();
        $periodi = $contratti->mapWithKeys(fn (Contratto $c): array => [$c->id => PeriodoFatturazione::per($c, $mese)]);

        // Le spese seguono il contratto principale: quello sulle ore, se c'è,
        // altrimenti il primo. Su un anticipato con conguaglio arrivano dal
        // periodo precedente (vedi PeriodoFatturazione).
        $principale = $contratti->first(fn (Contratto $c): bool => $c->isHoursBased()) ?? $contratti->first();
        $periodoSpese = $periodi[$principale->id];

        $from = $mese;
        $to = $periodi->max(fn (PeriodoFatturazione $p) => $p->a);

        return DB::transaction(function () use ($client, $contratti, $periodi, $periodoSpese, $from, $to): Invoice {
            $invoice = Invoice::create([
                'user_id' => auth()->id(),
                'client_id' => $client->id,
                // Nessun numero inventato: lo assegna FIC all'invio.
                'issue_date' => now(),
                'period_from' => $from,
                'period_to' => $to,
                'vat_rate' => $client->vat_rate ?? 22,
                'status' => 'draft',
            ]);

            $lines = collect();

            foreach ($contratti as $contratto) {
                $lines = $lines->merge($this->contrattoLines($contratto, $periodi[$contratto->id], $invoice));
            }

            // Le spese (art. 15) valgono per il cliente, una volta sola.
            $lines = $lines->merge($this->expenseLine($client, $periodoSpese->speseDa, $periodoSpese->speseA, $invoice));

            $lines->values()->each(function (array $line, int $i) use ($invoice): void {
                $invoice->items()->create($line + ['sort' => $i]);
            });

            // La fattura copre i contratti da cui sono nate le righe: è così che
            // il controllo di fine mese la conta.
            $invoice->contratti()->sync($contratti->pluck('id')->all());

            return $invoice->fresh(['items', 'hours', 'expenses', 'client']);
        });
    }

    /**
     * Righe di un contratto per il suo periodo.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function contrattoLines(Contratto $contratto, PeriodoFatturazione $periodo, Invoice $invoice): Collection
    {
        $months = max(1, (int) $contratto->period_months);
        $lines = collect();

        if ($contratto->billing_model === Client::MODEL_FORFAIT) {
            $lines = $lines->merge($this->forfaitLines($contratto, $months));
        } elseif ($contratto->billing_model === Client::MODEL_DAILY) {
            $lines = $lines->merge($this->dailyLines($contratto, $periodo->da, $periodo->a, $invoice));
        } elseif ($contratto->billing_timing === Client::TIMING_ADVANCE) {
            $lines = $lines->merge($this->advanceLines($contratto, $months));

            if ($periodo->conguaglioDa !== null) {
                $lines = $lines->merge($this->reconciliationLines($contratto, $periodo->conguaglioDa, $periodo->conguaglioA, $invoice));
            }
        } else { // a ore, posticipato
            $lines = $lines->merge($this->hourlyLines($contratto, $periodo->da, $periodo->a, $months, $invoice));
        }

        // Extra fisso ricorrente: vale per tutti i modelli.
        return $lines->merge($this->extraLine($contratto, $months));
    }

    private function periodLabel(Contratto $contratto, ?string $suffix = null): string
    {
        $base = $contratto->consultingLabel();

        return $suffix ? $base.' — '.$suffix : $base;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function forfaitLines(Contratto $contratto, int $months): array
    {
        // Righe di dettaglio se configurate (importi mensili × mesi del periodo).
        $lines = collect($contratto->forfait_lines ?? [])
            ->filter(fn ($line): bool => filled($line['name'] ?? null) && filled($line['amount'] ?? null));

        if ($lines->isNotEmpty()) {
            return $lines->map(fn (array $line): array => [
                'name' => (string) $line['name'],
                'qty' => 1,
                'measure' => '',
                'net_price' => round((float) $line['amount'] * $months, 2),
                'vat_kind' => InvoiceItem::VAT_STANDARD,
                'line_kind' => 'consulting',
            ])->values()->all();
        }

        return [[
            'name' => $this->periodLabel($contratto),
            'qty' => 1,
            'measure' => '',
            'net_price' => round((float) ($contratto->forfait_amount ?? 0) * $months, 2),
            'vat_kind' => InvoiceItem::VAT_STANDARD,
            'line_kind' => 'consulting',
        ]];
    }

    /**
     * Riga a giornata: giornate = ceil(ore lavorate / ore per giornata), alla
     * tariffa giornaliera. Aggancia le ore coperte.
     *
     * @return array<int, array<string, mixed>>
     */
    private function dailyLines(Contratto $contratto, CarbonImmutable $from, CarbonImmutable $to, Invoice $invoice): array
    {
        $hours = $this->billableHours($contratto->client, $from, $to);
        $invoice->hours()->syncWithoutDetaching($hours->pluck('id')->all());

        $totalHours = (float) $hours->sum('hours');
        $perDay = (float) ($contratto->hours_per_day ?: 8);

        if ($totalHours <= 0 || $perDay <= 0) {
            return [];
        }

        $days = (int) ceil($totalHours / $perDay);

        return [[
            'name' => $this->periodLabel($contratto),
            'qty' => $days,
            'measure' => 'gg',
            'net_price' => (float) ($contratto->daily_rate ?? 0),
            'vat_kind' => InvoiceItem::VAT_STANDARD,
            'line_kind' => 'consulting',
        ]];
    }

    /**
     * Righe a ore (posticipato): una riga per utente con la sua tariffa, più
     * eventuale conguaglio del minimo garantito. Aggancia le ore coperte.
     *
     * @return array<int, array<string, mixed>>
     */
    private function hourlyLines(Contratto $contratto, CarbonImmutable $from, CarbonImmutable $to, int $months, Invoice $invoice): array
    {
        $hours = $this->billableHours($contratto->client, $from, $to);
        $invoice->hours()->syncWithoutDetaching($hours->pluck('id')->all());

        $lines = [];
        $totalHours = 0.0;

        foreach ($this->hoursByUser($hours) as $group) {
            $qty = round($group['hours'], 2);
            $totalHours += $qty;
            $rate = (float) ($contratto->rateForUser($group['user_id']) ?? 0);

            $lines[] = [
                'name' => $this->periodLabel($contratto, $group['user_name']),
                'qty' => $qty,
                'measure' => 'h',
                'net_price' => $rate,
                'vat_kind' => InvoiceItem::VAT_STANDARD,
                'line_kind' => 'consulting',
            ];
        }

        // Minimo garantito: se le ore lavorate sono sotto il minimo, aggiungi la
        // differenza alla tariffa di default.
        $guaranteed = (float) ($contratto->minimum_hours_per_month ?? 0) * $months;
        if ($guaranteed > 0 && $totalHours < $guaranteed) {
            $lines[] = [
                'name' => $this->periodLabel($contratto, 'minimo garantito'),
                'qty' => round($guaranteed - $totalHours, 2),
                'measure' => 'h',
                'net_price' => (float) ($contratto->default_hourly_rate ?? 0),
                'vat_kind' => InvoiceItem::VAT_STANDARD,
                'line_kind' => 'consulting',
            ];
        }

        return $lines;
    }

    /**
     * Righe anticipo: minimo garantito del NUOVO periodo, alla tariffa di
     * default. Nessuna ora agganciata (non ancora lavorate).
     *
     * @return array<int, array<string, mixed>>
     */
    private function advanceLines(Contratto $contratto, int $months): array
    {
        $qty = round((float) ($contratto->minimum_hours_per_month ?? 0) * $months, 2);

        if ($qty <= 0) {
            return [];
        }

        return [[
            'name' => $this->periodLabel($contratto, 'minimo garantito anticipato'),
            'qty' => $qty,
            'measure' => 'h',
            'net_price' => (float) ($contratto->default_hourly_rate ?? 0),
            'vat_kind' => InvoiceItem::VAT_STANDARD,
            'line_kind' => 'advance',
        ]];
    }

    /**
     * Conguaglio del periodo precedente: ore oltre il minimo già fatturato,
     * alla tariffa di default. Aggancia le ore extra coperte.
     *
     * @return array<int, array<string, mixed>>
     */
    private function reconciliationLines(Contratto $contratto, CarbonImmutable $from, CarbonImmutable $to, Invoice $invoice): array
    {
        $months = max(1, (int) $contratto->period_months);
        $hours = $this->billableHours($contratto->client, $from, $to);
        $worked = round((float) $hours->sum('hours'), 2);
        $guaranteed = (float) ($contratto->minimum_hours_per_month ?? 0) * $months;
        $overage = round($worked - $guaranteed, 2);

        if ($overage <= 0) {
            return [];
        }

        // Aggancia le ore del periodo precedente (tracciabilità).
        $invoice->hours()->syncWithoutDetaching($hours->pluck('id')->all());

        return [[
            'name' => $this->periodLabel($contratto, sprintf(
                'conguaglio ore extra %s-%s',
                $from->format('m/Y'),
                $to->format('m/Y'),
            )),
            'qty' => $overage,
            'measure' => 'h',
            'net_price' => (float) ($contratto->default_hourly_rate ?? 0),
            'vat_kind' => InvoiceItem::VAT_STANDARD,
            'line_kind' => 'reconciliation',
        ]];
    }

    /**
     * Extra fisso ricorrente (× mesi del periodo), se previsto.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extraLine(Contratto $contratto, int $months): array
    {
        $extra = round((float) ($contratto->monthly_extra_amount ?? 0) * $months, 2);

        if ($extra <= 0) {
            return [];
        }

        $name = trim((string) ($contratto->monthly_extra_label ?? '')) ?: $this->periodLabel($contratto, 'extra');

        return [[
            'name' => $name,
            'qty' => 1,
            'measure' => '',
            'net_price' => $extra,
            'vat_kind' => InvoiceItem::VAT_STANDARD,
            'line_kind' => 'extra',
        ]];
    }

    /**
     * Riga unica "Rimborsi spese" (art. 15) col totale delle spese del periodo;
     * aggancia le spese coperte (il dettaglio finisce nelle note del payload).
     *
     * @return array<int, array<string, mixed>>
     */
    private function expenseLine(Client $client, CarbonImmutable $from, CarbonImmutable $to, Invoice $invoice): array
    {
        $expenses = Expense::query()
            ->where('client_id', $client->id)
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->whereDoesntHave('invoices')
            ->get();

        if ($expenses->isEmpty()) {
            return [];
        }

        $invoice->expenses()->syncWithoutDetaching($expenses->pluck('id')->all());

        return [[
            'name' => 'Rimborsi spese',
            'description' => 'Vedi note',
            'qty' => 1,
            'measure' => '',
            'net_price' => round((float) $expenses->sum('amount'), 2),
            'vat_kind' => InvoiceItem::VAT_ART15,
            'line_kind' => 'expenses',
        ]];
    }

    private function billableHours(Client $client, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Hour::query()
            ->where('billable', true)
            ->where('client_id', $client->id)
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->whereDoesntHave('invoices')
            ->with('user')
            ->get();
    }

    /**
     * @return array<int, array{user_id: int, user_name: string, hours: float}>
     */
    private function hoursByUser(Collection $hours): array
    {
        return $hours
            ->groupBy('user_id')
            ->map(fn (Collection $group) => [
                'user_id' => (int) $group->first()->user_id,
                'user_name' => $group->first()->user?->name ?? '—',
                'hours' => (float) $group->sum('hours'),
            ])
            ->values()
            ->all();
    }
}
