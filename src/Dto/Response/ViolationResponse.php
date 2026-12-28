<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Enum\ViolationCode;

final readonly class ViolationResponse
{
    public function __construct(
        public string $field,
        public ViolationCode $code,
    ) {
    }
}
