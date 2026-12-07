<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ChildPhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Filesystem\FilesystemAdapter;

class ChildPhotoController extends Controller
{
    /**
     * Показывает фотографию ребёнка из приватного хранилища.
     */
    public function show(
        Child $child,
        ChildPhoto $photo
    ): StreamedResponse {
        Gate::authorize('view', $child);

        // Проверяем, что фотография принадлежит именно этому ребёнку.
        abort_unless(
            (int) $photo->child_id === (int) $child->id,
            404
        );

       /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        // Если файл отсутствует, не пытаемся его показать.
        abort_unless($disk->exists($photo->path), 404);

        return $disk->response($photo->path);
    }
}
