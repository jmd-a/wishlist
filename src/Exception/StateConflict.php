<?php

declare(strict_types=1);

namespace App\Exception;

use DomainException;
use Psr\Log\LogLevel;
use Symfony\Component\HttpKernel\Attribute\WithLogLevel;

#[WithLogLevel(LogLevel::ERROR)]
abstract class StateConflict extends DomainException
{
}
