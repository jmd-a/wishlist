<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Validator\ValidPassword;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ChangePasswordRequest
{
    public function __construct(
        // Sequentially stops at the first failure, so an empty field gets a single violation
        #[Assert\Sequentially([new Assert\NotBlank(), new UserPassword()])]
        public ?string $currentPassword = null,
        #[Assert\NotBlank]
        #[ValidPassword]
        public ?string $newPassword = null,
    ) {
    }
}
