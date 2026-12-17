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

class UpdateChildVaccination
{
    public function execute(
        Child $child,
        ChildVaccination $vaccination,
        User $user,
        array $data
    ): ChildVaccination {
        Gate::forUser($user)->authorize('update', $child);

        if (
            $vaccination->child_id !== $child->id ||
            $vaccination->trashed()
        ) {
            abort(404);
        }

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

        $vaccination->update([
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

        return $vaccination->refresh();
    }
}
