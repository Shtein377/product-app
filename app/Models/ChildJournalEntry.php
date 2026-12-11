<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'child_id',
    'type',
    'title',
    'content',
    'occurred_at',
    'created_by',
])]
class ChildJournalEntry extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'occurred_at' => 'date',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }
    public function photos(): HasMany
    {
        return $this->hasMany(ChildJournalPhoto::class, 'child_journal_entry_id')
        ->orderBy('sort_order');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
