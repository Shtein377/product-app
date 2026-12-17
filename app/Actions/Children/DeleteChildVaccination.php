<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class DeleteChildVaccination
{
    public function execute(
        Child $child,
        ChildVaccination $vaccination,
        User $user
    ): void {
        Gate::forUser($user)->authorize('update', $child);

        if (
            $vaccination->child_id !== $child->id ||
            $vaccination->trashed()
        ) {
            abort(404);
        }

        $vaccination->delete();
    }
}
