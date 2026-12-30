<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;

interface Timestamped
{
    public function recordCreation(DateTimeImmutable $now): void;

    public function recordUpdate(DateTimeImmutable $now): void;
}
