<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'type', 'sort_order', 'is_active'])]
class PaymentMethod extends Model
{
    public const TYPES = ['cash', 'transfer', 'qris', 'ewallet'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
