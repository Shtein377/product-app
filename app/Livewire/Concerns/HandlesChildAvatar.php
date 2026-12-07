<?php

namespace App\Livewire\Concerns;

use App\Models\Child;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

trait HandlesChildAvatar
{
    use WithFileUploads;

    public ?TemporaryUploadedFile $avatar = null;

    public bool $removeAvatar = false;

    /**
     * Правила проверки загружаемой фотографии.
     */
    protected function avatarRules(): array
    {
        return [
            'avatar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
        ];
    }

    /**
     * Сохраняет новую фотографию или удаляет текущую.
     */
    protected function saveChildAvatar(Child $child): void
    {
        if (! $this->avatar && ! $this->removeAvatar) {
            return;
        }

        $oldPath = $child->avatar_path;

        if ($this->avatar) {
            $newPath = $this->avatar->store(
                'children/avatars/' . $child->id,
                'local'
            );

            if (! $newPath) {
                throw ValidationException::withMessages([
                    'avatar' => 'Не удалось сохранить фотографию. Попробуйте ещё раз.',
                ]);
            }

            try {
                $child->update([
                    'avatar_path' => $newPath,
                ]);
            } catch (Throwable $exception) {
                Storage::disk('local')->delete($newPath);

                throw $exception;
            }

            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        } elseif ($this->removeAvatar) {
            $child->update([
                'avatar_path' => null,
            ]);

            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        $this->avatar = null;
        $this->removeAvatar = false;
    }
}
