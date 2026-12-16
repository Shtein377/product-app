<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildFeedingEntry;
use App\Models\User;
use App\Support\ChildFeedingEntryRules;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveChildFeedingEntry
{
    public function execute(
        Child $child,
        User $user,
        array $data,
    ): ChildFeedingEntry {
        abort_unless($user->can('update', $child), 403);

        $validated = Validator::make(
            $data,
            ChildFeedingEntryRules::rules($data),
        )->validate();

        $timezone = $user->timezone ?: config('app.timezone');

        $fedAt = CarbonImmutable::parse(
            $validated['fed_at'],
            $timezone,
        )->utc();

        if ($fedAt->isAfter(now('UTC'))) {
            throw ValidationException::withMessages([
                'fed_at' => 'Время кормления не может быть в будущем.',
            ]);
        }

        $validated = ChildFeedingEntryRules::prepareForSave(
            $validated,
        );

        $validated['fed_at'] = $fedAt;
        $validated['created_by'] = $user->id;

        return $child->feedingEntries()->create($validated);
    }
}
