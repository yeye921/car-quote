<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class QuotePolicy
{
    /** 견적 제출은 딜러만 */
    public function create(User $user): bool
    {
        return $user->role === Role::Dealer;
    }
}
