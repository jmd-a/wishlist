<?php

declare(strict_types=1);

namespace App\Tests\Support\Dto;

use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Constraints\Valid;

final readonly class ApiErrorTestRequest
{
    /**
     * @param list<ApiErrorTestItem> $items
     */
    public function __construct(
        #[NotBlank]
        public string $title = '',
        // Item type comes from phpdoc, so each item is denormalized and validated as ApiErrorTestItem
        #[Valid]
        #[Type('array')]
        public array $items = [],
    ) {
    }
}
