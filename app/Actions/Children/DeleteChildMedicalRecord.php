<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class DeleteChildMedicalRecord
{
    public function execute(
        Child $child,
        ChildMedicalRecord $record,
        User $user
    ): void {
        Gate::forUser($user)->authorize('update', $child);

        if ($record->child_id !== $child->id || $record->trashed()) {
            abort(404);
        }

        $record->delete();
    }
}
