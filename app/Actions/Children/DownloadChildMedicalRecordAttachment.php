<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\ChildMedicalRecordAttachment;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DownloadChildMedicalRecordAttachment
{
    public function execute(
        Child $child,
        ChildMedicalRecord $record,
        ChildMedicalRecordAttachment $attachment,
        User $user
    ): BinaryFileResponse {
        Gate::forUser($user)->authorize('view', $child);

        if (
            $record->child_id !== $child->id
            || $record->trashed()
            || $attachment->child_medical_record_id !== $record->id
        ) {
            abort(404);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($attachment->path)) {
            abort(404);
        }

        return response()->download(
            Storage::disk('local')->path($attachment->path),
            $attachment->original_name
        );
    }
}
