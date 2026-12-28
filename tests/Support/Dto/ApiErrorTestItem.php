<?php

declare(strict_types=1);

namespace App\Tests\Support\Dto;

use Symfony\Component\Validator\Constraints\NotBlank;

final readonly class ApiErrorTestItem
{
    public function __construct(
        #[NotBlank]
        public string $title = '',
    ) {
    }
}
