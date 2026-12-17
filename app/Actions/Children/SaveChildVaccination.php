<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\User;
use App\Support\ChildVaccinationRules;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveChildVaccination
{
    public function execute(
        Child $child,
        User $user,
        array $data
    ): ChildVaccination {
        Gate::forUser($user)->authorize('update', $child);

        $data = Validator::make(
            $data,
            ChildVaccinationRules::rules()
        )->validate();

        $data = ChildVaccinationRules::prepareForSave($data);

        if ($data['status'] === 'completed') {
            $timezone = $user->timezone ?: config('app.timezone');

            $today = CarbonImmutable::now($timezone)->toDateString();

            if ($data['vaccinated_at'] > $today) {
                throw ValidationException::withMessages([
                    'vaccinated_at' => 'Дата вакцинации не может быть в будущем.',
                ]);
            }
        }

        return $child->vaccinations()->create([
            'created_by' => $user->id,
            'vaccine_name' => $data['vaccine_name'],
            'disease' => $data['disease'] ?? null,
            'status' => $data['status'],
            'planned_at' => $data['planned_at'] ?? null,
            'vaccinated_at' => $data['vaccinated_at'] ?? null,
            'dose' => $data['dose'] ?? null,
            'batch_number' => $data['batch_number'] ?? null,
            'manufacturer' => $data['manufacturer'] ?? null,
            'institution' => $data['institution'] ?? null,
            'reaction' => $data['reaction'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }
}
