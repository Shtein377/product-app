<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class ChildSleepEntryRules
{
    public const TYPES = [
        'day',
        'night',
    ];

    public static function rules(array $data): array
    {
        $isNight = ($data['type'] ?? null) === 'night';

        return [
            'type' => [
                'required',
                'string',
                Rule::in(self::TYPES),
            ],

            'started_at' => [
                'required',
                'date',
            ],

            'ended_at' => [
                'nullable',
                'date',
                'after:started_at',
            ],

            'night_wakings' => $isNight
                ? ['nullable', 'integer', 'min:0', 'max:255']
                : ['exclude'],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }
}
