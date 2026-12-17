<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class ChildVaccinationRules
{
    public const STATUSES = [
        'planned',
        'completed',
    ];

    public static function rules(): array
    {
        return [
            'vaccine_name' => [
                'required',
                'string',
                'max:200',
            ],

            'disease' => [
                'nullable',
                'string',
                'max:200',
            ],

            'status' => [
                'required',
                'string',
                Rule::in(self::STATUSES),
            ],

            'planned_at' => [
                'nullable',
                'date_format:Y-m-d',
                'required_if:status,planned',
            ],

            'vaccinated_at' => [
                'nullable',
                'date_format:Y-m-d',
                'required_if:status,completed',
                'prohibited_if:status,planned',
            ],

            'dose' => [
                'nullable',
                'string',
                'max:100',
            ],

            'batch_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'manufacturer' => [
                'nullable',
                'string',
                'max:200',
            ],

            'institution' => [
                'nullable',
                'string',
                'max:200',
            ],

            'reaction' => [
                'nullable',
                'string',
                'max:5000',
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
            'vaccine_name',
            'disease',
            'dose',
            'batch_number',
            'manufacturer',
            'institution',
            'reaction',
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

