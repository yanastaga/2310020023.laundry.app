<?php

namespace App\Models;

use Database\Factories\OrderSequenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['branch_id', 'period', 'last_number'])]
class OrderSequence extends Model
{
    /** @use HasFactory<OrderSequenceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['last_number' => 'integer'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
