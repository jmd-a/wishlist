<?php

declare(strict_types=1);

namespace App\Enum;

enum OwnOccasionsPreference: string
{
    case All = 'all';
    case PublicOnly = 'public_only';
    case None = 'none';
}
