<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'child_id',
    'growth_measurement_id',
    'journal_entry_id',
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


    protected static function booted(): void
    {
        static::saving(function (ChildPhoto $photo): void {
            // Одна фотография не может иметь две контекстные привязки.
            if (
                $photo->growth_measurement_id !== null
                && $photo->journal_entry_id !== null
            ) {
                throw ValidationException::withMessages([
                    'journal_entry_id' => 'Фотография может быть привязана только к одному событию или измерению.',
                ]);
            }

            // Запись журнала должна принадлежать тому же ребёнку.
            if ($photo->journal_entry_id !== null) {
                $entry = ChildJournalEntry::withTrashed()
                    ->find($photo->journal_entry_id);

                if (! $entry || (int) $entry->child_id !== (int) $photo->child_id) {
                    throw ValidationException::withMessages([
                        'journal_entry_id' => 'Запись журнала не принадлежит этому ребёнку.',
                    ]);
                }
            }

            // Измерение роста также должно принадлежать тому же ребёнку.
            if ($photo->growth_measurement_id !== null) {
                $measurement = GrowthMeasurement::withTrashed()
                    ->find($photo->growth_measurement_id);

                if (! $measurement || (int) $measurement->child_id !== (int) $photo->child_id) {
                    throw ValidationException::withMessages([
                        'growth_measurement_id' => 'Измерение не принадлежит этому ребёнку.',
                    ]);
                }
            }
        });
    }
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

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(ChildJournalEntry::class, 'journal_entry_id')
            ->withTrashed();
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
