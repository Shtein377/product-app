<?php

namespace App\Support;

use App\Models\ChildSleepEntry;
use Carbon\Carbon;

class ChildSleepEntryConflictChecker
{
    public function hasConflict(
        int $childId,
        string $startedAt,
        ?string $endedAt,
        ?int $ignoreEntryId = null,
    ): bool {
        $start = Carbon::parse($startedAt);
        $end = $endedAt !== null
            ? Carbon::parse($endedAt)
            : null;

        $query = ChildSleepEntry::query()
            ->where('child_id', $childId);

        if ($ignoreEntryId !== null) {
            $query->whereKeyNot($ignoreEntryId);
        }

        // Новый незавершённый сон:
        // конфликтует с любым периодом, который продолжается
        // после начала нового сна или ещё не завершён.
        if ($end === null) {
            return (clone $query)
                ->where(function ($query) use ($start) {
                    $query
                        ->whereNull('ended_at')
                        ->orWhere('ended_at', '>', $start);
                })
                ->exists();
        }

        // Новый завершённый сон:
        // существующий период должен начаться раньше его окончания
        // и закончиться позже его начала либо быть незавершённым.
        return (clone $query)
            ->where('started_at', '<', $end)
            ->where(function ($query) use ($start) {
                $query
                    ->whereNull('ended_at')
                    ->orWhere('ended_at', '>', $start);
            })
            ->exists();
    }
}
