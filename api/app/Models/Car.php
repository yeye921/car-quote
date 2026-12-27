<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['brand', 'name', 'base_price'])]
class Car extends Model
{
    public function options(): HasMany
    {
        return $this->hasMany(CarOption::class);
    }
}
