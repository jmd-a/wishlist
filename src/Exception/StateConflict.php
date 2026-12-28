<?php

declare(strict_types=1);

namespace App\Exception;

use DomainException;

abstract class StateConflict extends DomainException
{
}
