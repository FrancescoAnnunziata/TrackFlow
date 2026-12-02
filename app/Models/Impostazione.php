<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Impostazione modificabile dall'interfaccia: una chiave, un valore JSON.
 * Si usa al posto di una variabile d'ambiente quando chi gestisce TrackFlow
 * deve poterla cambiare da solo (pagina Impostazioni → Notifiche).
 */
class Impostazione extends Model
{
    public const DESTINATARI_CONTROLLO_FATTURE = 'mail.controllo_fatture';

    public const DESTINATARI_ABBONAMENTI = 'mail.promemoria_abbonamenti';

    protected $table = 'impostazioni';

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::query()->where('key', $key)->first()?->value;

        return $value ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Destinatari del promemoria abbonamenti: quelli impostati dalla pagina,
     * altrimenti il valore di riserva della configurazione.
     *
     * @return array<int, string>
     */
    public static function destinatariAbbonamenti(): array
    {
        $impostati = self::emails(self::get(self::DESTINATARI_ABBONAMENTI, []));

        return $impostati !== [] ? $impostati : self::emails(explode(',', (string) config('services.abbonamenti.promemoria_a')));
    }

    /**
     * Destinatari della mail di fine mese sulle fatture dei contratti; se non
     * sono impostati, gli stessi del promemoria abbonamenti.
     *
     * @return array<int, string>
     */
    public static function destinatariControlloFatture(): array
    {
        $impostati = self::emails(self::get(self::DESTINATARI_CONTROLLO_FATTURE, []));

        return $impostati !== [] ? $impostati : self::destinatariAbbonamenti();
    }

    /** @return array<int, string> */
    private static function emails(mixed $values): array
    {
        return collect(is_array($values) ? $values : [])
            ->map(fn ($v): string => trim((string) $v))
            ->filter(fn (string $v): bool => filter_var($v, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
    }
}
