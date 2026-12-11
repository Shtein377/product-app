<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ChildJournalEntry;
use App\Models\ChildJournalPhoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChildJournalPhotoController extends Controller
{
    /**
     * Показать фотографию из журнала ребёнка.
     */
    public function show(
        Child $child,
        ChildJournalEntry $entry,
        ChildJournalPhoto $photo
    ): BinaryFileResponse {
        // Проверяем, что пользователь имеет доступ к ребёнку.
        Gate::authorize('view', $child);

        // Проверяем принадлежность записи и фотографии этому ребёнку.
        abort_unless(
            (int) $entry->child_id === (int) $child->id
                && (int) $photo->child_journal_entry_id === (int) $entry->id,
            404
        );

        // Получаем приватное хранилище.
        $disk = Storage::disk('local');

        // Проверяем, что файл существует.
        abort_unless($disk->exists($photo->path), 404);

        // Отдаём изображение браузеру.
        return response()->file($disk->path($photo->path));
    }
}
