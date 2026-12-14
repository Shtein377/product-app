<?php

namespace Tests\Feature;

use App\Support\ChildFeedingEntryRules;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ChildFeedingEntryValidationTest extends TestCase
{
    private function validate(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make(
            $data,
            ChildFeedingEntryRules::rules($data)
        );
    }

    public function test_breastfeeding_does_not_require_duration_or_breast_side(): void
    {
        $validator = $this->validate([
            'type' => 'breastfeeding',
            'fed_at' => '2026-12-12 08:30:00',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_breastfeeding_rejects_invalid_optional_values(): void
    {
        $validator = $this->validate([
            'type' => 'breastfeeding',
            'fed_at' => '2026-12-12 08:30:00',
            'duration_minutes' => -5,
            'breast_side' => 'middle',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('duration_minutes', $validator->errors()->messages());
        $this->assertArrayHasKey('breast_side', $validator->errors()->messages());
    }

    public function test_valid_breastfeeding_data_passes(): void
    {
        $validator = $this->validate([
            'type' => 'breastfeeding',
            'fed_at' => '2026-12-12 08:30:00',
            'duration_minutes' => 15,
            'breast_side' => 'left',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_breastfeeding_rejects_invalid_duration_and_side(): void
    {
        $validator = $this->validate([
            'type' => 'breastfeeding',
            'fed_at' => '2026-12-12 08:30:00',
            'duration_minutes' => 0,
            'breast_side' => 'middle',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('duration_minutes', $validator->errors()->messages());
        $this->assertArrayHasKey('breast_side', $validator->errors()->messages());
    }

    public function test_bottle_feeding_requires_positive_amount(): void
    {
        foreach (['expressed_milk', 'formula'] as $type) {
            $validator = $this->validate([
                'type' => $type,
                'fed_at' => '2026-12-12 09:00:00',
            ]);

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('amount_ml', $validator->errors()->messages());
        }
    }

    public function test_valid_bottle_feeding_data_passes(): void
    {
        foreach (['expressed_milk', 'formula'] as $type) {
            $validator = $this->validate([
                'type' => $type,
                'fed_at' => '2026-12-12 09:00:00',
                'amount_ml' => 120,
            ]);

            $this->assertTrue($validator->passes());
        }
    }

    public function test_bottle_feeding_rejects_zero_or_negative_amount(): void
    {
        foreach ([0, -10] as $amount) {
            $validator = $this->validate([
                'type' => 'formula',
                'fed_at' => '2026-12-12 09:00:00',
                'amount_ml' => $amount,
            ]);

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('amount_ml', $validator->errors()->messages());
        }
    }

    public function test_complementary_food_requires_food_name(): void
    {
        $validator = $this->validate([
            'type' => 'complementary_food',
            'fed_at' => '2026-12-12 12:00:00',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('food_name', $validator->errors()->messages());
    }

    public function test_valid_complementary_food_data_passes_without_quantity(): void
    {
        $validator = $this->validate([
            'type' => 'complementary_food',
            'fed_at' => '2026-12-12 12:00:00',
            'food_name' => 'Кабачковое пюре',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_complementary_food_accepts_quantity_and_reaction(): void
    {
        $validator = $this->validate([
            'type' => 'complementary_food',
            'fed_at' => '2026-12-12 12:00:00',
            'food_name' => 'Кабачковое пюре',
            'quantity_value' => 50,
            'quantity_unit' => 'g',
            'reaction' => 'Новых реакций не заметили',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_quantity_unit_is_required_when_quantity_is_specified(): void
    {
        $validator = $this->validate([
            'type' => 'complementary_food',
            'fed_at' => '2026-12-12 12:00:00',
            'food_name' => 'Кабачковое пюре',
            'quantity_value' => 50,
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('quantity_unit', $validator->errors()->messages());
    }

    public function test_quantity_must_be_positive(): void
    {
        foreach ([0, -5] as $quantity) {
            $validator = $this->validate([
                'type' => 'complementary_food',
                'fed_at' => '2026-12-12 12:00:00',
                'food_name' => 'Кабачковое пюре',
                'quantity_value' => $quantity,
                'quantity_unit' => 'g',
            ]);

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('quantity_value', $validator->errors()->messages());
        }
    }

    public function test_meal_requires_food_name_and_meal_type(): void
    {
        $validator = $this->validate([
            'type' => 'meal',
            'fed_at' => '2026-12-12 13:00:00',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('food_name', $validator->errors()->messages());
        $this->assertArrayHasKey('meal_type', $validator->errors()->messages());
    }

    public function test_valid_meal_data_passes(): void
    {
        $validator = $this->validate([
            'type' => 'meal',
            'fed_at' => '2026-12-12 13:00:00',
            'food_name' => 'Овощной суп',
            'meal_type' => 'lunch',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_invalid_type_is_rejected(): void
    {
        $validator = $this->validate([
            'type' => 'unknown',
            'fed_at' => '2026-12-12 08:00:00',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('type', $validator->errors()->messages());
    }

    public function test_fed_at_is_required_and_must_be_a_date(): void
    {
        foreach ([null, 'not-a-date'] as $date) {
            $validator = $this->validate([
                'type' => 'formula',
                'fed_at' => $date,
                'amount_ml' => 120,
            ]);

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('fed_at', $validator->errors()->messages());
        }
    }

    public function test_fields_from_other_feeding_types_are_excluded(): void
    {
        $validator = $this->validate([
            'type' => 'formula',
            'fed_at' => '2026-12-12 09:00:00',
            'amount_ml' => 120,
            'duration_minutes' => 15,
            'breast_side' => 'left',
            'food_name' => 'Каша',
            'meal_type' => 'breakfast',
            'reaction' => 'Наблюдение',
        ]);

        $this->assertTrue($validator->passes());

        $validated = $validator->validated();

        $this->assertArrayHasKey('amount_ml', $validated);
        $this->assertArrayNotHasKey('duration_minutes', $validated);
        $this->assertArrayNotHasKey('breast_side', $validated);
        $this->assertArrayNotHasKey('food_name', $validated);
        $this->assertArrayNotHasKey('meal_type', $validated);
        $this->assertArrayNotHasKey('reaction', $validated);
    }


    public function test_quantity_unit_is_rejected_without_quantity(): void
    {
        $validator = $this->validate([
            'type' => 'complementary_food',
            'fed_at' => '2026-12-12 12:00:00',
            'food_name' => 'Кабачковое пюре',
            'quantity_unit' => 'g',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('quantity_unit', $validator->errors()->messages());
    }

    public function test_food_name_cannot_exceed_150_characters(): void
    {
        $validator = $this->validate([
            'type' => 'meal',
            'fed_at' => '2026-12-12 13:00:00',
            'food_name' => str_repeat('А', 151),
            'meal_type' => 'lunch',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('food_name', $validator->errors()->messages());
    }

    public function test_reaction_cannot_exceed_5000_characters(): void
    {
        $validator = $this->validate([
            'type' => 'complementary_food',
            'fed_at' => '2026-12-12 12:00:00',
            'food_name' => 'Кабачковое пюре',
            'reaction' => str_repeat('А', 5001),
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('reaction', $validator->errors()->messages());
    }

    public function test_notes_cannot_exceed_5000_characters(): void
    {
        $validator = $this->validate([
            'type' => 'formula',
            'fed_at' => '2026-12-12 09:00:00',
            'amount_ml' => 120,
            'notes' => str_repeat('А', 5001),
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('notes', $validator->errors()->messages());
    }

    public function test_breastfeeding_duration_cannot_exceed_1440_minutes(): void
    {
        $validator = $this->validate([
            'type' => 'breastfeeding',
            'fed_at' => '2026-12-12 08:30:00',
            'duration_minutes' => 1441,
            'breast_side' => 'left',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('duration_minutes', $validator->errors()->messages());
    }

    public function test_bottle_amount_cannot_exceed_unsigned_small_integer_limit(): void
    {
        $validator = $this->validate([
            'type' => 'formula',
            'fed_at' => '2026-12-12 09:00:00',
            'amount_ml' => 65536,
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('amount_ml', $validator->errors()->messages());
    }


    public function test_prepare_for_save_clears_fields_from_previous_type(): void
    {
        $data = [
            'type' => 'breastfeeding',
            'fed_at' => '2026-12-12 08:30:00',
            'duration_minutes' => 15,
            'breast_side' => 'left',
            'amount_ml' => 150,
            'food_name' => 'Каша',
            'quantity_value' => 50,
            'quantity_unit' => 'g',
            'meal_type' => 'breakfast',
            'reaction' => 'Наблюдение',
            'notes' => 'Хорошо поел',
        ];

        $prepared = ChildFeedingEntryRules::prepareForSave($data);

        $this->assertSame(15, $prepared['duration_minutes']);
        $this->assertSame('left', $prepared['breast_side']);

        $this->assertNull($prepared['amount_ml']);
        $this->assertNull($prepared['food_name']);
        $this->assertNull($prepared['quantity_value']);
        $this->assertNull($prepared['quantity_unit']);
        $this->assertNull($prepared['meal_type']);
        $this->assertNull($prepared['reaction']);

        $this->assertSame('Хорошо поел', $prepared['notes']);
    }

    public function test_prepare_for_save_preserves_only_fields_for_formula(): void
    {
        $data = [
            'type' => 'formula',
            'fed_at' => '2026-12-12 09:00:00',
            'duration_minutes' => 15,
            'breast_side' => 'left',
            'amount_ml' => 150,
            'food_name' => 'Каша',
            'quantity_value' => 50,
            'quantity_unit' => 'g',
            'meal_type' => 'breakfast',
            'reaction' => 'Наблюдение',
            'notes' => 'Съел всё',
        ];

        $prepared = ChildFeedingEntryRules::prepareForSave($data);

        $this->assertSame(150, $prepared['amount_ml']);
        $this->assertNull($prepared['duration_minutes']);
        $this->assertNull($prepared['breast_side']);
        $this->assertNull($prepared['food_name']);
        $this->assertNull($prepared['quantity_value']);
        $this->assertNull($prepared['quantity_unit']);
        $this->assertNull($prepared['meal_type']);
        $this->assertNull($prepared['reaction']);
        $this->assertSame('Съел всё', $prepared['notes']);
    }
}
