<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'child_id',
    'measured_at',
    'height_cm',
    'weight_kg',
    'head_circumference_cm',
    'notes',
])]
class GrowthMeasurement extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'measured_at' => 'date',
            'height_cm' => 'decimal:1',
            'weight_kg' => 'decimal:2',
            'head_circumference_cm' => 'decimal:1',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}