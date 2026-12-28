<?php

namespace App\Exceptions;

/**
 * Exception métier : une opération est refusée par une règle du cahier des charges (RMx).
 * Le contrôleur l'intercepte et restitue son message à l'utilisateur (jamais de détail technique).
 */
class RegleMetierException extends \RuntimeException
{
}
