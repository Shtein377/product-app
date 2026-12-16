<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'child_id',
    'created_by',
    'type',
    'title',
    'occurred_at',
    'diagnosis',
    'specialist',
    'institution',
    'notes',
])]
class ChildMedicalRecord extends Model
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ChildMedicalRecordAttachment::class);
    }
}
