<?php

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Throwable;

class UploadChildVaccinationAttachments
{
    public function execute(
        Child $child,
        ChildVaccination $vaccination,
        User $user,
        array $files
    ): array {
        Gate::forUser($user)->authorize('update', $child);

        if (
            $vaccination->child_id !== $child->id ||
            $vaccination->trashed()
        ) {
            abort(404);
        }

        $files = array_values(array_filter(
            $files,
            fn ($file) => $file instanceof UploadedFile
        ));

        if (empty($files)) {
            return [];
        }

        $existingCount = $vaccination->attachments()->count();

        if ($existingCount + count($files) > 5) {
            throw ValidationException::withMessages([
                'attachments' => 'К одной прививке можно прикрепить не более 5 файлов.',
            ]);
        }

        Validator::make(
            ['files' => $files],
            [
                'files' => [
                    'required',
                    'array',
                ],
                'files.*' => [
                    'required',
                    File::types(['pdf', 'jpg', 'jpeg', 'png', 'webp'])
                        ->max(10240),
                ],
            ]
        )->validate();

        $directory = "children/vaccinations/{$child->id}/{$vaccination->id}";

        $storedPaths = [];

        try {
            return DB::transaction(function () use (
                $files,
                $user,
                $vaccination,
                $directory,
                &$storedPaths
            ) {
                $attachments = [];

                foreach ($files as $file) {
                    $path = $file->store($directory, 'local');

                    $storedPaths[] = $path;

                    $attachments[] = $vaccination->attachments()->create([
                        'uploaded_by' => $user->id,
                        'original_name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }

                return $attachments;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);

            throw $exception;
        }
    }
}
