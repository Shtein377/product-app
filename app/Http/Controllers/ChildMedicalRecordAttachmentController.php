<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\ChildMedicalRecordAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ChildMedicalRecordAttachmentController extends Controller
{
    public function show(
        Child $child,
        ChildMedicalRecord $record,
        ChildMedicalRecordAttachment $attachment
    ) {
        Gate::authorize('view', $child);

        if (
            $record->child_id !== $child->id
            || $record->trashed()
            || $attachment->child_medical_record_id !== $record->id
        ) {
            abort(404);
        }

        $allowedMimeTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
        ];

        abort_unless(
            in_array($attachment->mime_type, $allowedMimeTypes, true),
            404
        );

        $disk = Storage::disk('local');

        abort_unless($disk->exists($attachment->path), 404);

        return response()
            ->file(
                $disk->path($attachment->path),
                [
                    'Content-Type' => $attachment->mime_type,
                    'X-Content-Type-Options' => 'nosniff',
                ]
            )
            ->setContentDisposition(
                'inline',
                $attachment->original_name
            );
    }
}
