<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\ChildMedicalRecordAttachment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DeleteChildMedicalRecordAttachment
{
    public function execute(
        Child $child,
        ChildMedicalRecord $record,
        ChildMedicalRecordAttachment $attachment,
        User $user
    ): void {
        Gate::forUser($user)->authorize('update', $child);

        if (
            $record->child_id !== $child->id ||
            $record->trashed() ||
            $attachment->child_medical_record_id !== $record->id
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
