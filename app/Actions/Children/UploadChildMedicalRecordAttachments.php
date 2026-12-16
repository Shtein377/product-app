<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\ChildMedicalRecordAttachment;
use App\Models\User;
use App\Support\ChildMedicalRecordAttachmentRules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class UploadChildMedicalRecordAttachments
{
    /**
     * @param array<int, UploadedFile> $files
     * @return array<int, ChildMedicalRecordAttachment>
     */
    public function execute(
        Child $child,
        ChildMedicalRecord $record,
        User $user,
        array $files
    ): array {
        Gate::forUser($user)->authorize('update', $child);

        if ($record->child_id !== $child->id || $record->trashed()) {
            abort(404);
        }

        $files = array_values(array_filter(
            $files,
            fn ($file) => $file instanceof UploadedFile
        ));

        if (count($files) === 0) {
            return [];
        }

        ChildMedicalRecordAttachmentRules::validateTotalCount(
            $record->attachments()->count(),
            count($files)
        );

        Validator::make(
            ['attachments' => $files],
            [
                'attachments' => ['required', 'array'],
                'attachments.*' => ChildMedicalRecordAttachmentRules::fileRules(),
            ]
        )->validate();

        $disk = Storage::disk('local');

        $uploadedAttachments = [];

        try {
            return DB::transaction(function () use (
                $record,
                $user,
                $files,
                $disk,
                &$uploadedAttachments
            ) {
                foreach ($files as $file) {
                    $path = $file->store(
                        "children/medical-records/{$record->child_id}/{$record->id}",
                        'local'
                    );

                    if ($path === false) {
                        throw new \RuntimeException(
                            'Не удалось сохранить файл.'
                        );
                    }

                    $attachment = $record->attachments()->create([
                        'uploaded_by' => $user->id,
                        'original_name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize(),
                    ]);

                    $uploadedAttachments[] = $attachment;

                }

                return $uploadedAttachments;
            });
        } catch (Throwable $exception) {
            foreach ($uploadedAttachments as $attachment) {
                $disk->delete($attachment->path);
            }

            throw $exception;
        }
    }
}
