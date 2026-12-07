<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'child_id',
    'growth_measurement_id',
    'path',
    'title',
    'description',
    'location',
    'taken_at',
    'created_by',
    'sort_order',
])]
class ChildPhoto extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'taken_at' => 'date',
            'sort_order' => 'integer',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function growthMeasurement(): BelongsTo
    {
        return $this->belongsTo(GrowthMeasurement::class)
            ->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
