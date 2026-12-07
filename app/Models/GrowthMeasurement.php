<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'child_id',
    'measured_at',
    'height_cm',
    'height_measurement_method',
    'weight_kg',
    'head_circumference_cm',
    'notes',
])]

/**
 * @property \Illuminate\Support\Carbon|null $measured_at
 */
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

    /**
     * Возраст ребёнка на дату измерения в полных месяцах.
     */
    public function getAgeInMonthsAttribute(): ?int
    {
        $birthDate = $this->child?->birth_date;
        $measuredAt = $this->measured_at;

        if (!$birthDate || !$measuredAt) {
            return null;
        }

        if ($measuredAt->lt($birthDate)) {
            return null;
        }

        $months = (
            ($measuredAt->year - $birthDate->year) * 12
        ) + ($measuredAt->month - $birthDate->month);

        // Определяем дату очередной месячной годовщины.
        $anniversary = $birthDate->copy()->addMonthsNoOverflow($months);

        // Если месячная годовщина ещё не наступила,
        // уменьшаем количество полных месяцев.
        if ($measuredAt->lt($anniversary)) {
            $months--;
        }

        return max(0, $months);
    }

    /**
     * Возраст ребёнка на дату измерения в годах и месяцах.
     */
    public function getAgeLabelAttribute(): ?string
    {
        $months = $this->age_in_months;

        if ($months === null) {
            return null;
        }

        $years = intdiv($months, 12);
        $remainingMonths = $months % 12;

        if ($years === 0) {
            return "{$remainingMonths} мес.";
        }

        if ($remainingMonths === 0) {
            return "{$years} г.";
        }

        return "{$years} г. {$remainingMonths} мес.";
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ChildPhoto::class);
    }
}
