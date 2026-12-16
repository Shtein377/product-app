<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildFeedingEntry;
use App\Models\User;

class DeleteChildFeedingEntry
{
    public function execute(
        Child $child,
        ChildFeedingEntry $entry,
        User $user,
    ): void {
        abort_unless($user->can('update', $child), 403);

        abort_unless(
            $entry->child_id === $child->id,
            404,
        );

        $entry->delete();
    }
}
