<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildSleepEntry;
use App\Models\User;
use App\Support\ChildSleepEntryConflictChecker;
use App\Support\ChildSleepEntryRules;
use App\Support\ChildSleepEntryTime;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveChildSleepEntry
{
    public function __construct(
        private ChildSleepEntryTime $time,
        private ChildSleepEntryConflictChecker $conflictChecker,
    ) {}

    public function execute(
        Child $child,
        User $user,
        array $data,
    ): ChildSleepEntry {
        // Создавать записи могут только пользователи
        // с правом редактирования данных ребёнка.
        $user->can('update', $child) || abort(403);

        $validated = Validator::make(
            $data,
            ChildSleepEntryRules::rules($data),
        )->validate();

        $timezone = $user->timezone ?: config('app.timezone');

        // Переводим локальное время пользователя в UTC.
        $startedAt = $this->time->toUtc(
            $validated['started_at'],
            $timezone,
        );

        $endedAt = !empty($validated['ended_at'])
            ? $this->time->toUtc(
                $validated['ended_at'],
                $timezone,
            )
            : null;

        // Проверяем пересечения уже после перевода в UTC.
        if ($this->conflictChecker->hasConflict(
            $child->id,
            $startedAt->toDateTimeString(),
            $endedAt?->toDateTimeString(),
        )) {
            throw ValidationException::withMessages([
                'sleep' => 'Это время пересекается с другой записью сна.',
            ]);
        }

        return $child->sleepEntries()->create([
            'created_by' => $user->id,
            'type' => $validated['type'],
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'night_wakings' => $validated['night_wakings'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);
    }
}
