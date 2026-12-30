<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    public const MODEL_FORFAIT = 'forfait';

    public const MODEL_HOURLY = 'hourly';

    public const MODEL_DAILY = 'daily';

    public const TIMING_ARREARS = 'arrears';

    public const TIMING_ADVANCE = 'advance';

    protected $fillable = [
        'name',
        'legal_name',
        'asset_prefix',
        'logo',
        'notes',
        'entity_type',
        'vat_number',
        'tax_code',
        'address_street',
        'address_postal_code',
        'address_city',
        'address_province',
        'country',
        'country_iso',
        'email',
        'certified_email',
        'ei_code',
        'emittente_id',
        'vat_rate',
        'consulting_label',
        'payment_method_id',
        'ei_payment_method',
    ];

    protected $casts = [
        'vat_rate' => 'decimal:2',
    ];

    /**
     * Il nome da scrivere sulle fatture: la ragione sociale se indicata,
     * altrimenti il nome usato in TrackFlow, che può essere quello commerciale.
     */
    public function billingName(): string
    {
        return filled($this->legal_name) ? trim((string) $this->legal_name) : (string) $this->name;
    }

    /**
     * Indirizzo su una riga (via, CAP città (PROV)), saltando i pezzi mancanti.
     * Usato nell'intestazione dei documenti.
     */
    public function fullAddress(): ?string
    {
        $citta = trim(implode(' ', array_filter([
            $this->address_postal_code,
            $this->address_city,
            $this->address_province ? "({$this->address_province})" : null,
        ])));

        $parti = array_filter([$this->address_street, $citta ?: null]);

        return $parti ? implode(' — ', $parti) : null;
    }

    protected static function booted(): void
    {
        // Senza indicazione il cliente è della società.
        static::creating(function (Client $client): void {
            $client->emittente_id ??= Emittente::principale()->id;
        });
    }

    /**
     * Chi fattura questo cliente: G8 Labs o la P.IVA personale.
     */
    public function emittente(): BelongsTo
    {
        return $this->belongsTo(Emittente::class);
    }

    /**
     * True se le fatture di questo cliente partono da TrackFlow verso Fatture
     * in Cloud. Gli altri si fatturano con lo strumento del loro emittente.
     */
    public function isBillableHere(): bool
    {
        return (bool) $this->emittente?->inviaConFic();
    }

    /**
     * Nome dello strumento che emette le fatture di questo cliente e ne decide
     * la numerazione.
     */
    public function invoicingProviderLabel(): string
    {
        return $this->emittente
            ? Emittente::canaleLabel($this->emittente->canale_invio)
            : 'il gestionale esterno';
    }

    /**
     * Tariffe orarie specifiche per persona su questo cliente. Senza una
     * tariffa specifica vale quella del contratto (Contratto::rateForUser).
     */
    public function userRates(): HasMany
    {
        return $this->hasMany(ClientUserRate::class);
    }

    public function hours(): BelongsToMany
    {
        return $this->belongsToMany(Hour::class)->withTimestamps();
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function contratti(): HasMany
    {
        return $this->hasMany(Contratto::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Utenti associati a questo cliente tramite pivot (associazione
     * molti-a-molti). Include, dopo il backfill, anche chi ha questo cliente
     * come principale.
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'client_user')->withTimestamps();
    }

    /**
     * Utenti referente del cliente (ruolo client): destinatari delle
     * comunicazioni indirizzate al cliente (preventivi, solleciti, ...).
     */
    public function contacts(): HasMany
    {
        return $this->users()->where('role', 'client');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function securityChecks(): HasMany
    {
        return $this->hasMany(DeviceSecurityCheck::class);
    }

    public function findings(): HasMany
    {
        return $this->hasMany(SecurityFinding::class);
    }
}
