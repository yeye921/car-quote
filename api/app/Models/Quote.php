<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['quote_request_id', 'dealer_id', 'discount', 'months', 'interest_rate', 'final_price', 'monthly_payment'])]
class Quote extends Model
{
    protected function casts(): array
    {
        return ['interest_rate' => 'float'];
    }

    public function dealer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dealer_id');
    }

    /**
     * 조회 범위: 딜러는 자기 견적만.
     * 고객은 자기 요청 안의 견적만 불러오므로(QuoteRequest::visibleTo) 여기서는 제한하지 않는다.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->role === Role::Dealer) {
            $query->where('dealer_id', $user->id);
        }
    }
}
