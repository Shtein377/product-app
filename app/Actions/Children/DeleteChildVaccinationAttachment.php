<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\ChildVaccinationAttachment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DeleteChildVaccinationAttachment
{
    public function execute(
        Child $child,
        ChildVaccination $vaccination,
        ChildVaccinationAttachment $attachment,
        User $user
    ): void {
        Gate::forUser($user)->authorize('update', $child);

        if (
            $vaccination->child_id !== $child->id ||
            $vaccination->trashed() ||
            $attachment->child_vaccination_id !== $vaccination->id
        ) {
            abort(404);
        }

        DB::transaction(function () use ($attachment) {
            $path = $attachment->path;

            $attachment->delete();

            Storage::disk('local')->delete($path);
        });
    }
}
