<?php

namespace App\Assistant\Tools;

use App\Assistant\AssistantTool;
use App\Assistant\AssistantToolResult;
use App\Assistant\LinkDocumento;
use App\Models\Contratto;
use App\Models\Quote;
use App\Services\Contratti\ControlloFatturazione;
use Illuminate\Database\Eloquent\Builder;

/**
 * Legge i contratti con i clienti e dice, per ciascuno, se le fatture dovute
 * sono state emesse; in coda i preventivi completati senza fattura. È lo
 * stesso calcolo della mail di fine mese.
 *
 * Esposto solo a chi gestisce la finanza: il commercialista non vede i
 * contratti (scelta del 02/12/2026, da rivedere solo con una decisione esplicita).
 */
class ReadContrattiTool implements AssistantTool
{
    public function __construct(private ControlloFatturazione $controllo) {}

    public function name(): string
    {
        return 'read_contracts';
    }

    public function description(): string
    {
        return 'Legge i CONTRATTI con i clienti (durata, cadenza di fatturazione, voci economiche) e, per ciascuno, lo '
            .'stato della fatturazione: «In regola», «Da fatturare: <periodi>» o «In bozza: <periodi>». In coda elenca i '
            .'preventivi accettati e completati che non hanno ancora una fattura. Usalo per domande come «ho fatto '
            .'tutte le fatture di novembre?», «cosa devo ancora fatturare?» o «quando scade il contratto con X?». '
            .'Guarda solo gli ultimi 6 mesi.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'search' => ['type' => 'string', 'description' => 'Testo nel nome del cliente o nel titolo del contratto'],
                'only_open' => ['type' => 'boolean', 'description' => 'Solo i contratti con qualcosa da fatturare o in bozza'],
                'include_ended' => ['type' => 'boolean', 'description' => 'Includi anche i contratti conclusi (default no)'],
            ],
        ];
    }

    public function run(array $input): AssistantToolResult
    {
        $search = trim((string) ($input['search'] ?? ''));
        $onlyOpen = (bool) ($input['only_open'] ?? false);

        $contratti = Contratto::query()
            ->with(['client', 'emittente'])
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('title', 'like', '%'.$search.'%')
                ->orWhereHas('client', fn (Builder $c) => $c->where('name', 'like', '%'.$search.'%'))))
            ->when(! ($input['include_ended'] ?? false), fn (Builder $q) => $q->activeOn())
            ->orderBy('client_id')
            ->get()
            ->map(fn (Contratto $c): array => ['c' => $c, 'stato' => $this->controllo->etichetta($c)])
            ->when($onlyOpen, fn ($rows) => $rows->filter(fn (array $r): bool => str_starts_with($r['stato'], 'Da fatturare') || str_starts_with($r['stato'], 'In bozza')));

        $righe = $contratti->map(function (array $r): string {
            /** @var Contratto $c */
            $c = $r['c'];
            $voci = collect($c->services ?? [])->map(fn (array $s): string => sprintf(
                '%s (%s%s)',
                $s['description'] ?? '?',
                Contratto::kindOptions()[$s['kind'] ?? ''] ?? '?',
                is_numeric($s['amount'] ?? null) ? ' € '.number_format((float) $s['amount'], 2, ',', '.') : '',
            ))->implode('; ');

            return sprintf(
                '- id=%d | %s | %s | emittente: %s | dal %s %s | %s | voci: %s | FATTURAZIONE: %s | %s',
                $c->id,
                $c->client?->name ?? '—',
                $c->title,
                $c->emittente?->nome ?? '—',
                $c->starts_on->format('d/m/Y'),
                $c->ends_on === null ? 'a tempo indeterminato' : 'al '.$c->effectiveEndsOn()->format('d/m/Y').($c->tacit_renewal ? ' (rinnovo tacito)' : ''),
                $c->cadenceLabel(),
                $voci ?: '—',
                $r['stato'],
                LinkDocumento::contratto($c->id),
            );
        })->implode("\n");

        $preventivi = $this->controllo->preventiviDaFatturare()->map(fn (Quote $q): string => sprintf(
            '- preventivo %s | %s | completato il %s | imponibile € %s',
            $q->number,
            $q->client?->name ?? '—',
            $q->completed_at->format('d/m/Y'),
            number_format($q->taxableAmount(), 2, ',', '.'),
        ))->implode("\n");

        $testo = $righe === '' ? 'Nessun contratto trovato con questi filtri.' : "Contratti ({$contratti->count()}):\n{$righe}";
        $testo .= "\n\nPreventivi completati senza fattura: ".($preventivi === '' ? 'nessuno.' : "\n".$preventivi);

        return AssistantToolResult::ok($testo, 'Contratti: '.$contratti->count());
    }
}
