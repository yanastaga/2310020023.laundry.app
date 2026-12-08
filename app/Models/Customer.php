<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email', 'address', 'type', 'notes', 'is_active'])]
class Customer extends Model
{
    public const TYPES = ['umum', 'member', 'korporat'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @param Builder<Customer> $query */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%");
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
