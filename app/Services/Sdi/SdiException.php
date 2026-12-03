<?php

namespace App\Services\Sdi;

use RuntimeException;

/**
 * Errore nel dialogo con Openapi o dati della fattura non sufficienti per
 * prepararla. Il messaggio è pensato per chi usa il pannello.
 */
class SdiException extends RuntimeException {}
