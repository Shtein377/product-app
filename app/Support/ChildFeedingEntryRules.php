<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class ChildFeedingEntryRules
{
    public const TYPES = [
        'breastfeeding',
        'expressed_milk',
        'formula',
        'complementary_food',
        'meal',
    ];

    public const BREAST_SIDES = [
        'left',
        'right',
        'both',
    ];

    public const QUANTITY_UNITS = [
        'g',
        'ml',
        'pcs',
        'tsp',
        'tbsp',
    ];

    public const MEAL_TYPES = [
        'breakfast',
        'lunch',
        'dinner',
        'snack',
    ];

    public static function rules(array $data): array
    {
        $type = $data['type'] ?? null;

        $isBreastfeeding = $type === 'breastfeeding';

        $isBottleFeeding = in_array($type, [
            'expressed_milk',
            'formula',
        ], true);

        $isComplementaryFood = $type === 'complementary_food';

        $isMeal = $type === 'meal';

        $hasFood = $isComplementaryFood || $isMeal;

        return [
            'type' => [
                'required',
                'string',
                Rule::in(self::TYPES),
            ],

            'fed_at' => [
                'required',
                'date',
            ],

            'duration_minutes' => $isBreastfeeding
                ? ['nullable', 'integer', 'min:1', 'max:1440']
                : ['exclude'],

            'breast_side' => $isBreastfeeding
                ? ['nullable', 'string', Rule::in(self::BREAST_SIDES)]
                : ['exclude'],

            'amount_ml' => $isBottleFeeding
                ? ['required', 'integer', 'min:1', 'max:65535']
                : ['exclude'],

            'food_name' => $hasFood
                ? ['required', 'string', 'max:150']
                : ['exclude'],

            'quantity_value' => $hasFood
                ? ['nullable', 'numeric', 'gt:0', 'max:999999.99']
                : ['exclude'],

            'quantity_unit' => $hasFood
                ? [
                    'nullable',
                    'required_with:quantity_value',
                    Rule::prohibitedIf(
                        ! isset($data['quantity_value']) || $data['quantity_value'] === ''
                    ),
                    'string',
                    Rule::in(self::QUANTITY_UNITS),
                ]
                : ['exclude'],

            'meal_type' => $isMeal
                ? ['required', 'string', Rule::in(self::MEAL_TYPES)]
                : ['exclude'],

            'reaction' => $isComplementaryFood
                ? ['nullable', 'string', 'max:5000']
                : ['exclude'],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }


    public static function prepareForSave(array $data): array
    {
        $type = $data['type'] ?? null;

        // Поля грудного вскармливания
        if ($type !== 'breastfeeding') {
            $data['duration_minutes'] = null;
            $data['breast_side'] = null;
        }

        // Объём бутылочного кормления
        if (! in_array($type, ['expressed_milk', 'formula'], true)) {
            $data['amount_ml'] = null;
        }

        // Прикорм и обычное питание
        if (! in_array($type, ['complementary_food', 'meal'], true)) {
            $data['food_name'] = null;
            $data['quantity_value'] = null;
            $data['quantity_unit'] = null;
        }

        // Тип приёма пищи
        if ($type !== 'meal') {
            $data['meal_type'] = null;
        }

        // Реакция на прикорм
        if ($type !== 'complementary_food') {
            $data['reaction'] = null;
        }

        return $data;
    }
}
