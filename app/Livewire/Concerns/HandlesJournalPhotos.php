<?php

namespace App\Livewire\Concerns;

use App\Models\ChildJournalEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;
use Throwable;

/**
 * @method void resetValidation(?string $field = null)
 */
trait HandlesJournalPhotos
{
    use WithFileUploads;

    public array $entryPhotos = [];

    /**
     * Сбрасывает ошибки после выбора фотографий.
     */
    public function updatedEntryPhotos(): void
    {
        $this->resetValidation('entryPhotos');
    }

    /**
     * Удаляет выбранную, но ещё не сохранённую фотографию.
     */
    public function removeNewEntryPhoto(int $index): void
    {
        if (! array_key_exists($index, $this->entryPhotos)) {
            return;
        }

        unset($this->entryPhotos[$index]);

        $this->entryPhotos = array_values($this->entryPhotos);

        $this->resetValidation('entryPhotos');
    }

    /**
     * Правила проверки фотографий событий.
     */
    protected function journalPhotoRules(): array
    {
        return [
            'entryPhotos' => ['nullable', 'array', 'max:10'],
            'entryPhotos.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
        ];
    }

    /**
     * Сохраняет фотографии исключительно для записи журнала.
     * С фотоисторией ребёнка эти фотографии не связаны.
     */
    protected function saveJournalPhotos(ChildJournalEntry $entry): void
    {
        Validator::make(
            ['entryPhotos' => $this->entryPhotos],
            $this->journalPhotoRules(),
            [
                'entryPhotos.max' => 'Можно прикрепить не более 10 фотографий.',
                'entryPhotos.*.image' => 'Файл должен быть изображением.',
                'entryPhotos.*.mimes' => 'Допустимы JPG, JPEG, PNG и WebP.',
                'entryPhotos.*.max' => 'Размер фотографии не должен превышать 10 МБ.',
            ]
        )->validate();

        if (empty($this->entryPhotos)) {
            return;
        }

        $savedPaths = [];

        try {
            DB::transaction(function () use ($entry, &$savedPaths): void {
                foreach ($this->entryPhotos as $index => $photo) {
                    $path = $photo->store(
                        'children/journal/'.$entry->id,
                        'local'
                    );

                    if (! $path) {
                        throw new \RuntimeException(
                            'Не удалось сохранить фотографию события.'
                        );
                    }

                    $savedPaths[] = $path;

                    $entry->photos()->create([
                        'path' => $path,
                        'created_by' => Auth::id(),
                        'sort_order' => $index,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if (! empty($savedPaths)) {
                Storage::disk('local')->delete($savedPaths);
            }

            throw $exception;
        }

        $this->entryPhotos = [];
    }
}
