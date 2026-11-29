<?php

namespace App\Services\Acube;

use RuntimeException;

/**
 * Errore nel dialogo con A-Cube o dati della fattura non sufficienti per
 * prepararla. Il messaggio è pensato per chi usa il pannello.
 */
class AcubeException extends RuntimeException {}
