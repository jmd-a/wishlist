<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Enum\ErrorCode;

final readonly class ErrorResponse
{
    public function __construct(
        public ErrorCode $code,
    ) {
    }
}
