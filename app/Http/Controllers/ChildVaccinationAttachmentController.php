<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\ChildVaccinationAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ChildVaccinationAttachmentController extends Controller
{
    public function show(
        Child $child,
        ChildVaccination $vaccination,
        ChildVaccinationAttachment $attachment
    ) {
        Gate::authorize('view', $child);

        if (
            $vaccination->child_id !== $child->id
            || $vaccination->trashed()
            || $attachment->child_vaccination_id !== $vaccination->id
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
