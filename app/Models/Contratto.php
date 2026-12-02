<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Contratto con un cliente: durata, cadenza di fatturazione, voci economiche e
 * PDF firmato. Un cliente può averne più d'uno, ciascuno con la sua cadenza.
 *
 * Dalla cadenza si ricavano i periodi da fatturare: il controllo mensile
 * (App\Services\Contratti\ControlloFatturazione) li confronta con le fatture
 * emesse. Niente elenco salvato di «fatture attese»: si ricalcola ogni volta.
 */
class Contratto extends Model
{
    public const KIND_FEE = 'fee';

    public const KIND_HOURLY = 'hourly';

    public const KIND_DAILY = 'daily';

    public const KIND_ONE_OFF = 'one_off';

    /** Disco privato del PDF firmato: non deve essere raggiungibile da URL pubblico. */
    public const DOCUMENTS_DISK = 'local';

    protected $table = 'contratti';

    protected $fillable = [
        'client_id',
        'emittente_id',
        'title',
        'signed_on',
        'starts_on',
        'ends_on',
        'tacit_renewal',
        'notice_days',
        'period_months',
        'billing_timing',
        'payment_days',
        'services',
        'notes',
        'signed_pdf_path',
    ];

    protected $casts = [
        'signed_on' => 'immutable_date',
        'starts_on' => 'immutable_date',
        'ends_on' => 'immutable_date',
        'tacit_renewal' => 'boolean',
        'notice_days' => 'integer',
        'period_months' => 'integer',
        'payment_days' => 'integer',
        'services' => 'array',
    ];

    /** @return array<int, string> */
    public static function periodOptions(): array
    {
        return [1 => 'Mensile', 3 => 'Trimestrale', 6 => 'Semestrale', 12 => 'Annuale'];
    }

    /** @return array<string, string> */
    public static function timingOptions(): array
    {
        return [
            Client::TIMING_ARREARS => 'Posticipata (a periodo finito)',
            Client::TIMING_ADVANCE => 'Anticipata (a inizio periodo)',
        ];
    }

    /** @return array<string, string> */
    public static function kindOptions(): array
    {
        return [
            self::KIND_FEE => 'Canone',
            self::KIND_HOURLY => 'A ore',
            self::KIND_DAILY => 'A giornata',
            self::KIND_ONE_OFF => 'Una tantum',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function emittente(): BelongsTo
    {
        return $this->belongsTo(Emittente::class);
    }

    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(Invoice::class)->withTimestamps();
    }

    public function isRecurring(): bool
    {
        return $this->period_months !== null && $this->period_months > 0;
    }

    public function cadenceLabel(): string
    {
        if (! $this->isRecurring()) {
            return 'Una tantum';
        }

        $base = self::periodOptions()[$this->period_months] ?? "Ogni {$this->period_months} mesi";

        return $base.', '.($this->billing_timing === Client::TIMING_ADVANCE ? 'anticipata' : 'posticipata');
    }

    /**
     * Fine effettiva alla data indicata: con il rinnovo tacito, una scadenza già
     * passata si sposta avanti di un anno alla volta. Null: tempo indeterminato.
     */
    public function effectiveEndsOn(?CarbonInterface $today = null): ?CarbonImmutable
    {
        if ($this->ends_on === null) {
            return null;
        }

        $today = CarbonImmutable::parse($today ?? now())->startOfDay();
        $end = $this->ends_on;

        if ($this->tacit_renewal) {
            while ($end->lt($today)) {
                $end = $end->addYearNoOverflow();
            }
        }

        return $end;
    }

    public function isActiveOn(?CarbonInterface $day = null): bool
    {
        $day = CarbonImmutable::parse($day ?? now())->startOfDay();
        $end = $this->effectiveEndsOn($day);

        return $this->starts_on->lte($day) && ($end === null || $end->gte($day));
    }

    /** Contratti in corso alla data (inizio passato, fine non ancora passata). */
    public function scopeActiveOn(Builder $query, ?CarbonInterface $day = null): Builder
    {
        $day = CarbonImmutable::parse($day ?? now())->toDateString();

        return $query->whereDate('starts_on', '<=', $day)
            ->where(fn (Builder $q) => $q->whereNull('ends_on')
                ->orWhereDate('ends_on', '>=', $day)
                ->orWhere('tacit_renewal', true));
    }

    /**
     * Periodi di fatturazione già dovuti alla data, dal più vecchio. Un periodo
     * posticipato è dovuto dall'ultimo giorno del periodo, uno anticipato dal
     * primo. I periodi partono dal mese di inizio del contratto.
     *
     * @return array<int, array{from: CarbonImmutable, to: CarbonImmutable, due: CarbonImmutable}>
     */
    public function duePeriods(?CarbonInterface $today = null, ?CarbonInterface $notBefore = null): array
    {
        if (! $this->isRecurring()) {
            return [];
        }

        $today = CarbonImmutable::parse($today ?? now())->startOfDay();
        $end = $this->effectiveEndsOn($today);
        $months = $this->period_months;
        $advance = $this->billing_timing === Client::TIMING_ADVANCE;

        $periods = [];
        $from = $this->starts_on->startOfMonth();

        // Limite di sicurezza: 50 anni di periodi mensili.
        for ($i = 0; $i < 600; $i++) {
            if ($end !== null && $from->gt($end)) {
                break;
            }

            $to = $from->addMonthsNoOverflow($months)->subDay();
            $due = $advance ? $from : $to;

            if ($due->gt($today)) {
                break;
            }

            if ($notBefore === null || $due->gte(CarbonImmutable::parse($notBefore)->startOfDay())) {
                $periods[] = ['from' => $from, 'to' => $to, 'due' => $due];
            }

            $from = $from->addMonthsNoOverflow($months);
        }

        return $periods;
    }

    /** «novembre 2026» per un mese, «dicembre 2026 – febbraio 2027» per più mesi. */
    public static function periodLabel(CarbonImmutable $from, CarbonImmutable $to): string
    {
        $da = $from->locale('it')->translatedFormat('F Y');
        $a = $to->locale('it')->translatedFormat('F Y');

        return $da === $a ? $da : "{$da} – {$a}";
    }

    /** Totale delle voci a canone, per l'elenco e la mail. Null se non ce ne sono. */
    public function feeAmount(): ?float
    {
        $fees = collect($this->services ?? [])
            ->filter(fn (array $s): bool => ($s['kind'] ?? null) === self::KIND_FEE && is_numeric($s['amount'] ?? null));

        return $fees->isEmpty() ? null : round((float) $fees->sum('amount'), 2);
    }

    public function signedPdfFileName(): string
    {
        return 'contratto-'.str($this->client?->name ?? 'cliente')->slug().'-'.str($this->title)->slug().'.pdf';
    }
}
