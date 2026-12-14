<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildSleepEntry;
use App\Models\User;

class DeleteChildSleepEntry
{
    public function execute(
        Child $child,
        ChildSleepEntry $entry,
        User $user,
    ): void {
        $user->can('update', $child) || abort(403);

        // Запись должна принадлежать именно этому ребёнку.
        abort_if($entry->child_id !== $child->id, 404);

        // Soft delete — запись остаётся в базе.
        $entry->delete();
    }
}
