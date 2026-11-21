<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait FiltreParAgence
{
    public function scopeDansPerimetre(Builder $query, User $user): Builder
    {
        if ($user->estAdmin()) {
            return $query;
        }

        return $query->where($this->getTable() . '.agence_id', $user->agence_id ?? 0);
    }
}