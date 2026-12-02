<?php

namespace App\Services\Billing;

use RuntimeException;

/**
 * La fattura non si può generare dalle condizioni dei contratti: il messaggio
 * è scritto per chi la sta generando e dice cosa fare.
 */
class BillingException extends RuntimeException {}
