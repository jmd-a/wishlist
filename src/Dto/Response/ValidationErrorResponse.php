<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Enum\ErrorCode;
use App\Enum\ViolationCode;
use Symfony\Component\Validator\ConstraintViolationListInterface;

final readonly class ValidationErrorResponse
{
    public ErrorCode $code;

    /**
     * @param list<ViolationResponse> $violations
     */
    public function __construct(
        public array $violations,
    ) {
        $this->code = ErrorCode::ValidationFailed;
    }

    public static function fromViolations(?ConstraintViolationListInterface $violations): self
    {
        $violationResponses = [];

        foreach ($violations ?? [] as $violation) {
            $violationResponses[] = new ViolationResponse(
                $violation->getPropertyPath(),
                ViolationCode::fromConstraintCode($violation->getCode()),
            );
        }

        return new self($violationResponses);
    }
}
