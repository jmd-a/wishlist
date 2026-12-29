<?php

declare(strict_types=1);

namespace App\Validator;

use Attribute;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Compound;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

// Format only: required-ness and uniqueness differ between registration and profile update
#[Attribute(Attribute::TARGET_PROPERTY)]
final class ValidUsername extends Compound
{
    /**
     * @param array<string, mixed> $options
     *
     * @return list<Constraint>
     */
    protected function getConstraints(array $options): array
    {
        return [
            new Length(min: 3, max: 255),
            new Regex(pattern: '/^[a-z0-9_.\-]+$/D'),
        ];
    }
}
