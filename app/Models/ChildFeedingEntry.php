<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'child_id',
    'created_by',
    'type',
    'fed_at',
    'duration_minutes',
    'breast_side',
    'amount_ml',
    'food_name',
    'quantity_value',
    'quantity_unit',
    'meal_type',
    'reaction',
    'notes',
])]
class ChildFeedingEntry extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'fed_at' => 'datetime',
            'duration_minutes' => 'integer',
            'amount_ml' => 'integer',
            'quantity_value' => 'decimal:2',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
