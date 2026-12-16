<?php

namespace App\Support;

use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;

class ChildMedicalRecordAttachmentRules
{
    public const MAX_FILES = 5;

    public const MAX_FILE_SIZE_KB = 10240;

    public const ALLOWED_MIMES = [
        'pdf',
        'jpg',
        'jpeg',
        'png',
        'webp',
    ];

    /**
     * Правила проверки одного загружаемого файла.
     */
    public static function fileRules(): array
    {
        return [
            'required',
            File::types(self::ALLOWED_MIMES)
                ->max(self::MAX_FILE_SIZE_KB),
        ];
    }

    /**
     * Проверка общего количества вложений.
     */
    public static function validateTotalCount(
        int $existingCount,
        int $newCount
    ): void {
        if ($existingCount + $newCount > self::MAX_FILES) {
            throw ValidationException::withMessages([
                'attachments' => 'К одной медицинской записи можно прикрепить не более 5 файлов.',
            ]);
        }
    }
}
