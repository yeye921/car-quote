<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\QuoteRequest;
use App\Models\User;

class QuoteRequestPolicy
{
    /** 고객은 자기 요청만 볼 수 있다. 딜러와 관리자는 모든 요청을 볼 수 있다. */
    public function view(User $user, QuoteRequest $quoteRequest): bool
    {
        if ($user->role === Role::Customer) {
            return $quoteRequest->customer_id === $user->id;
        }

        return true;
    }

    /** 견적 요청 등록은 고객만 */
    public function create(User $user): bool
    {
        return $user->role === Role::Customer;
    }
}
