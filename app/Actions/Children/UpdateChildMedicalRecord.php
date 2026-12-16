<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\User;
use App\Support\ChildMedicalRecordRules;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UpdateChildMedicalRecord
{
    public function execute(
        Child $child,
        ChildMedicalRecord $record,
        User $user,
        array $data
    ): ChildMedicalRecord {
        Gate::forUser($user)->authorize('update', $child);

        if ($record->child_id !== $child->id || $record->trashed()) {
            abort(404);
        }

        $data = Validator::make(
            $data,
            ChildMedicalRecordRules::rules()
        )->validate();

        $data = ChildMedicalRecordRules::prepareForSave($data);

        $timezone = $user->timezone ?: config('app.timezone');

        $today = CarbonImmutable::now($timezone)->toDateString();

        if ($data['occurred_at'] > $today) {
            throw ValidationException::withMessages([
                'occurred_at' => 'Дата события не может быть в будущем.',
            ]);
        }

        $record->update([
            'type' => $data['type'],
            'title' => $data['title'],
            'occurred_at' => $data['occurred_at'],
            'diagnosis' => $data['diagnosis'] ?? null,
            'specialist' => $data['specialist'] ?? null,
            'institution' => $data['institution'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return $record->refresh();
    }
}
