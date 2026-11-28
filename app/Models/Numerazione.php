<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Ultimo numero assegnato da TrackFlow per emittente, anno e tipo di
 * documento (vedi App\Services\Acube\Numeratore).
 */
class Numerazione extends Model
{
    protected $table = 'numerazioni';

    protected $fillable = ['emittente_id', 'anno', 'tipo', 'ultimo_numero'];

    protected $casts = ['anno' => 'integer', 'ultimo_numero' => 'integer'];
}
