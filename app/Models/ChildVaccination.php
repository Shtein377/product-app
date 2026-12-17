<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChildVaccination extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'child_id',
        'created_by',
        'vaccine_name',
        'disease',
        'status',
        'planned_at',
        'vaccinated_at',
        'dose',
        'batch_number',
        'manufacturer',
        'institution',
        'reaction',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'planned_at' => 'date',
            'vaccinated_at' => 'date',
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
        return $this->hasMany(ChildVaccinationAttachment::class);
    }
}
