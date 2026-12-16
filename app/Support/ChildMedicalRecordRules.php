<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class ChildMedicalRecordRules
{
    public const TYPES = [
        'disease',
        'doctor_visit',
        'examination',
        'other',
    ];

    public static function rules(): array
    {
        return [
            'type' => [
                'required',
                'string',
                Rule::in(self::TYPES),
            ],

            'title' => [
                'required',
                'string',
                'max:150',
            ],

            'occurred_at' => [
                'required',
                'date_format:Y-m-d',
            ],

            'diagnosis' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'specialist' => [
                'nullable',
                'string',
                'max:150',
            ],

            'institution' => [
                'nullable',
                'string',
                'max:200',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    public static function prepareForSave(array $data): array
    {
        $fields = [
            'title',
            'diagnosis',
            'specialist',
            'institution',
            'notes',
        ];

        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $data[$field] = trim($data[$field]);

                if ($data[$field] === '') {
                    $data[$field] = null;
                }
            }
        }

        return $data;
    }
}
