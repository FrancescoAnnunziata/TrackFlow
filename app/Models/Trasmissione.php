<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un invio di una fattura allo SdI. Lo stato della fattura che vede chi lavora
 * è quello dell'ultima trasmissione.
 */
class Trasmissione extends Model
{
    protected $table = 'trasmissioni';

    /** Accettata da Openapi, non ancora arrivata allo SdI. */
    public const STATO_IN_ATTESA = 'in_attesa';

    /** Arrivata allo SdI, in attesa della ricevuta. */
    public const STATO_INVIATA = 'inviata';

    /** Ricevuta di consegna (RC): il cliente l'ha ricevuta. */
    public const STATO_CONSEGNATA = 'consegnata';

    /**
     * Mancata consegna (MC): fattura valida ed emessa, il cliente la trova nel
     * suo cassetto fiscale. Va avvisato di persona.
     */
    public const STATO_NON_CONSEGNATA = 'non_consegnata';

    /** Notifica di scarto (NS): la fattura non esiste, va corretta e reinviata. */
    public const STATO_SCARTATA = 'scartata';

    /** Errore di Openapi dopo i tentativi di invio. */
    public const STATO_ERRORE = 'errore';

    /** Stati dopo i quali non c'è più niente da controllare. */
    public const STATI_FINALI = [self::STATO_CONSEGNATA, self::STATO_NON_CONSEGNATA, self::STATO_SCARTATA, self::STATO_ERRORE];

    /** Stati in cui la fattura è emessa e vale fiscalmente (o lo sta per essere). */
    public const STATI_VALIDI = [self::STATO_IN_ATTESA, self::STATO_INVIATA, self::STATO_CONSEGNATA, self::STATO_NON_CONSEGNATA];

    protected $fillable = [
        'invoice_id',
        'canale',
        'id_esterno',
        'stato',
        'marking',
        'nome_file_sdi',
        'inviata_il',
        'ultimo_controllo',
        'errore',
    ];

    protected $casts = [
        'inviata_il' => 'datetime',
        'ultimo_controllo' => 'datetime',
    ];

    /**
     * @return array<string, string>
     */
    public static function stati(): array
    {
        return [
            self::STATO_IN_ATTESA => 'In attesa',
            self::STATO_INVIATA => 'Inviata allo SdI',
            self::STATO_CONSEGNATA => 'Consegnata',
            self::STATO_NON_CONSEGNATA => 'Non consegnata',
            self::STATO_SCARTATA => 'Scartata',
            self::STATO_ERRORE => 'Errore',
        ];
    }

    public static function statoLabel(?string $stato): string
    {
        return self::stati()[$stato] ?? (string) $stato;
    }

    public static function statoColore(?string $stato): string
    {
        return match ($stato) {
            self::STATO_CONSEGNATA => 'success',
            self::STATO_NON_CONSEGNATA => 'warning',
            self::STATO_SCARTATA, self::STATO_ERRORE => 'danger',
            default => 'info',
        };
    }

    public function isFinale(): bool
    {
        return in_array($this->stato, self::STATI_FINALI, true);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function notifiche(): HasMany
    {
        return $this->hasMany(NotificaSdi::class)->orderBy('ricevuta_il');
    }
}
