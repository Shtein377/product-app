<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\ChildJournalEntry;
use App\Models\ChildFeedingEntry;
use App\Models\ChildSleepEntry;


#[Fillable([
    'name',
    'birth_date',
    'gender',
    'birth_weight_g',
    'birth_height_cm',
    'gestation_weeks',
    'blood_type',
    'rh_factor',
    'allergies',
    'notes',
    'avatar_path',
])]

/**
 * @property \Illuminate\Support\Carbon|null $birth_date
 */
class Child extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'birth_weight_g' => 'integer',
            'birth_height_cm' => 'decimal:1',
            'gestation_weeks' => 'integer',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function growthMeasurements(): HasMany
    {
        return $this->hasMany(GrowthMeasurement::class);
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(ChildJournalEntry::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ChildPhoto::class);
    }

    public function feedingEntries(): HasMany
    {
        return $this->hasMany(ChildFeedingEntry::class);
    }

    public function sleepEntries(): HasMany
    {
        return $this->hasMany(ChildSleepEntry::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(ChildMedicalRecord::class);
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(ChildVaccination::class);
    }
}
