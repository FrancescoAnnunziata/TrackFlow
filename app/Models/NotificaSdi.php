<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ricevuta dello SdI su una trasmissione: RC consegna, NS scarto, MC mancata
 * consegna, NE esito del committente (PA), DT decorrenza termini.
 */
class NotificaSdi extends Model
{
    protected $table = 'notifiche_sdi';

    protected $fillable = ['trasmissione_id', 'id_esterno', 'tipo', 'ricevuta_il', 'nome_file', 'contenuto'];

    protected $casts = [
        'ricevuta_il' => 'datetime',
        'contenuto' => 'array',
    ];

    public static function tipoLabel(?string $tipo): string
    {
        return match ($tipo) {
            'RC' => 'Ricevuta di consegna',
            'NS' => 'Notifica di scarto',
            'MC' => 'Mancata consegna',
            'NE' => 'Esito del committente',
            'DT' => 'Decorrenza termini',
            'AT' => 'Attestazione di trasmissione',
            'EC' => 'Esito inviato al fornitore',
            'SE' => 'Scarto dell\'esito',
            default => (string) $tipo,
        };
    }

    /**
     * Motivi dello scarto, se lo SdI li ha indicati.
     *
     * @return array<int, string>
     */
    public function motivi(): array
    {
        $motivi = [];
        $cerca = function ($nodo) use (&$cerca, &$motivi): void {
            if (! is_array($nodo)) {
                return;
            }
            // Lo SdI scrive «Codice»/«Descrizione», a volte arrivano in minuscolo.
            $chiavi = array_change_key_case($nodo, CASE_LOWER);
            if (isset($chiavi['descrizione']) && is_string($chiavi['descrizione'])) {
                $motivi[] = trim(($chiavi['codice'] ?? '').' '.$chiavi['descrizione']);
            }
            foreach ($nodo as $figlio) {
                $cerca($figlio);
            }
        };
        $cerca($this->contenuto ?? []);

        return array_values(array_unique($motivi));
    }

    public function trasmissione(): BelongsTo
    {
        return $this->belongsTo(Trasmissione::class);
    }
}
