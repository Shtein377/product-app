<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\ChildVaccinationAttachment;
use App\Models\User;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DownloadChildVaccinationAttachment
{
    public function execute(
        Child $child,
        ChildVaccination $vaccination,
        ChildVaccinationAttachment $attachment,
        User $user
    ): BinaryFileResponse {
        Gate::forUser($user)->authorize('view', $child);

        if (
            $vaccination->child_id !== $child->id ||
            $vaccination->trashed() ||
            $attachment->child_vaccination_id !== $vaccination->id
        ) {
            abort(404);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($attachment->path)) {
            abort(404);
        }

        return response()->download(
            $disk->path($attachment->path),
            $attachment->original_name
        );
    }
}
