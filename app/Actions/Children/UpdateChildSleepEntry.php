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

class UpdateChildSleepEntry
{
    public function __construct(
        private ChildSleepEntryTime $time,
        private ChildSleepEntryConflictChecker $conflictChecker,
    ) {}

    public function execute(
        Child $child,
        ChildSleepEntry $entry,
        User $user,
        array $data,
    ): ChildSleepEntry {
        $user->can('update', $child) || abort(403);

        // Нельзя редактировать запись, принадлежащую другому ребёнку.
        abort_if($entry->child_id !== $child->id, 404);

        $validated = Validator::make(
            $data,
            ChildSleepEntryRules::rules($data),
        )->validate();

        $timezone = $user->timezone ?: config('app.timezone');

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

        $now = now('UTC');

        if ($startedAt->isAfter($now)) {
            throw ValidationException::withMessages([
                'started_at' => 'Время начала сна не может быть в будущем.',
            ]);
        }

        if ($endedAt !== null && $endedAt->isAfter($now)) {
            throw ValidationException::withMessages([
                'ended_at' => 'Время окончания сна не может быть в будущем.',
            ]);
        }

        if (
            $endedAt !== null
            && $endedAt->isAfter($startedAt->addHours(24))
        ) {
            throw ValidationException::withMessages([
                'ended_at' => 'Продолжительность одной записи сна не может превышать 24 часа.',
            ]);
        }

        if ($this->conflictChecker->hasConflict(
            $child->id,
            $startedAt->toDateTimeString(),
            $endedAt?->toDateTimeString(),
            $entry->id,
        )) {
            throw ValidationException::withMessages([
                'sleep' => 'Это время пересекается с другой записью сна.',
            ]);
        }

        $entry->update([
            'type' => $validated['type'],
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'night_wakings' => $validated['night_wakings'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return $entry->refresh();
    }
}
