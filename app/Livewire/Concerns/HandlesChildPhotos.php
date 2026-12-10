<?php

namespace App\Livewire\Concerns;

use App\Models\Child;
use App\Models\ChildJournalEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

trait HandlesChildPhotos
{
    use WithFileUploads;

    /**
     * Фотографии, выбранные для загрузки.
     *
     * @var array<int, TemporaryUploadedFile>
     */
    public array $photos = [];

    /**
     * Дополнительные данные каждой фотографии.
     *
     * @var array<int, array<string, string>>
     */
    public array $photoDetails = [];

    /**
     * Правила проверки фотографий и их описаний.
     */
    protected function photoRules(): array
    {
        return [
            'photos' => [
                'required',
                'array',
                'min:1',
                'max:10',
            ],

            'photos.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],

            'photoDetails' => [
                'nullable',
                'array',
            ],

            'photoDetails.*' => [
                'array',
            ],

            'photoDetails.*.title' => [
                'nullable',
                'string',
                'max:100',
            ],

            'photoDetails.*.description' => [
                'nullable',
                'string',
                'max:300',
            ],

            'photoDetails.*.location' => [
                'nullable',
                'string',
                'max:120',
            ],

            'photoDetails.*.taken_at' => [
                'nullable',
                'date',
            ],
        ];
    }

    /**
     * Очищает ошибки после выбора новых фотографий.
     */
    public function updatedPhotos(): void
    {
        $this->resetValidation();
    }

    /**
     * Удаляет фотографию и её данные из списка выбранных.
     */
    public function removePhoto(int $index): void
    {
        if (! isset($this->photos[$index])) {
            return;
        }

        unset($this->photos[$index], $this->photoDetails[$index]);

        $this->photos = array_values($this->photos);
        $this->photoDetails = array_values($this->photoDetails);

        $this->resetValidation();
    }

    /**
     * Сохраняет фотографии ребёнка.
     *
     * Если передана запись журнала, фотографии привязываются к ней.
     * Если запись не передана, фотографии сохраняются в общей галерее.
     */
    protected function saveChildPhotos(
        Child $child,
        ?ChildJournalEntry $journalEntry = null
    ): void {
        if (
            $journalEntry !== null
            && (
                (int) $journalEntry->child_id !== (int) $child->id
                || $journalEntry->trashed()
            )
        ) {
            throw ValidationException::withMessages([
                'photos' => 'Нельзя добавить фотографии к этой записи журнала.',
            ]);
        }

        Validator::make(
            [
                'photos' => $this->photos,
                'photoDetails' => $this->photoDetails,
            ],
            $this->photoRules(),
            [
                'photos.required' => 'Выберите хотя бы одну фотографию.',
                'photos.min' => 'Выберите хотя бы одну фотографию.',
                'photos.max' => 'За одну загрузку можно добавить не более 10 фотографий.',

                'photos.*.required' => 'Выберите фотографию.',
                'photos.*.image' => 'Файл должен быть изображением.',
                'photos.*.mimes' => 'Поддерживаются форматы JPG, JPEG, PNG и WebP.',
                'photos.*.max' => 'Размер одной фотографии не должен превышать 10 МБ.',

                'photoDetails.*.title.max' => 'Название не должно превышать 100 символов.',
                'photoDetails.*.description.max' => 'Описание не должно превышать 300 символов.',
                'photoDetails.*.location.max' => 'Место не должно превышать 120 символов.',
                'photoDetails.*.taken_at.date' => 'Укажите корректную дату фотографии.',
            ]
        )->validate();

        $savedPaths = [];

        try {
            DB::transaction(function () use (
                $child,
                $journalEntry,
                &$savedPaths
            ): void {
                foreach ($this->photos as $index => $photo) {
                    $path = $photo->store(
                        'children/photos/' . $child->id,
                        'local'
                    );

                    if (! $path) {
                        throw ValidationException::withMessages([
                            'photos' => 'Не удалось сохранить одну из фотографий. Попробуйте ещё раз.',
                        ]);
                    }

                    $savedPaths[] = $path;

                    $details = $this->photoDetails[$index] ?? [];

                    $child->photos()->create([
                        'growth_measurement_id' => null,
                        'journal_entry_id' => $journalEntry?->id,
                        'path' => $path,

                        'title' => filled($details['title'] ?? null)
                            ? trim($details['title'])
                            : null,

                        'description' => filled($details['description'] ?? null)
                            ? trim($details['description'])
                            : null,

                        'location' => filled($details['location'] ?? null)
                            ? trim($details['location'])
                            : null,

                        'taken_at' => filled($details['taken_at'] ?? null)
                            ? $details['taken_at']
                            : null,

                        'created_by' => Auth::id(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if (! empty($savedPaths)) {
                Storage::disk('local')->delete($savedPaths);
            }

            throw $exception;
        }

        $this->photos = [];
        $this->photoDetails = [];
    }
}