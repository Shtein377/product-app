<?php

namespace Tests\Feature;

use App\Support\ChildFeedingEntryRules;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ChildFeedingEntryRulesTest extends TestCase
{
    private function isValid(array $data): bool
    {
        return Validator::make(
            $data,
            ChildFeedingEntryRules::rules($data),
        )->passes();
    }

    public function test_breastfeeding_entry_is_valid(): void
    {
        $this->assertTrue($this->isValid([
            'type' => 'breastfeeding',
            'fed_at' => '2026-12-16 08:30:00',
            'duration_minutes' => 20,
            'breast_side' => 'both',
        ]));
    }

    public function test_breastfeeding_can_be_saved_without_optional_fields(): void
    {
        $this->assertTrue($this->isValid([
            'type' => 'breastfeeding',
            'fed_at' => '2026-12-16 08:30:00',
        ]));
    }

    public function test_expressed_milk_entry_is_valid(): void
    {
        $this->assertTrue($this->isValid([
            'type' => 'expressed_milk',
            'fed_at' => '2026-12-16 09:00:00',
            'amount_ml' => 120,
        ]));
    }

    public function test_formula_entry_is_valid(): void
    {
        $this->assertTrue($this->isValid([
            'type' => 'formula',
            'fed_at' => '2026-12-16 09:00:00',
            'amount_ml' => 150,
        ]));
    }

    public function test_bottle_feeding_requires_amount(): void
    {
        $this->assertFalse($this->isValid([
            'type' => 'formula',
            'fed_at' => '2026-12-16 09:00:00',
        ]));
    }

    public function test_complementary_food_entry_is_valid(): void
    {
        $this->assertTrue($this->isValid([
            'type' => 'complementary_food',
            'fed_at' => '2026-12-16 12:00:00',
            'food_name' => 'Овощное пюре',
            'quantity_value' => 80,
            'quantity_unit' => 'g',
            'reaction' => 'Ребёнку понравилось.',
        ]));
    }

    public function test_complementary_food_can_be_saved_without_optional_fields(): void
    {
        $this->assertTrue($this->isValid([
            'type' => 'complementary_food',
            'fed_at' => '2026-12-16 12:00:00',
            'food_name' => 'Яблочное пюре',
        ]));
    }

    public function test_meal_entry_is_valid(): void
    {
        $this->assertTrue($this->isValid([
            'type' => 'meal',
            'fed_at' => '2026-12-16 13:00:00',
            'food_name' => 'Овсяная каша',
            'quantity_value' => 150,
            'quantity_unit' => 'g',
            'meal_type' => 'breakfast',
        ]));
    }

    public function test_meal_requires_meal_type(): void
    {
        $this->assertFalse($this->isValid([
            'type' => 'meal',
            'fed_at' => '2026-12-16 13:00:00',
            'food_name' => 'Овсяная каша',
        ]));
    }

    public function test_food_entry_requires_food_name(): void
    {
        $this->assertFalse($this->isValid([
            'type' => 'complementary_food',
            'fed_at' => '2026-12-16 12:00:00',
        ]));
    }

    public function test_quantity_requires_unit(): void
    {
        $this->assertFalse($this->isValid([
            'type' => 'meal',
            'fed_at' => '2026-12-16 13:00:00',
            'food_name' => 'Каша',
            'quantity_value' => 100,
            'meal_type' => 'breakfast',
        ]));
    }

    public function test_unit_cannot_be_specified_without_quantity(): void
    {
        $this->assertFalse($this->isValid([
            'type' => 'meal',
            'fed_at' => '2026-12-16 13:00:00',
            'food_name' => 'Каша',
            'quantity_unit' => 'g',
            'meal_type' => 'breakfast',
        ]));
    }

    public function test_invalid_type_is_rejected(): void
    {
        $this->assertFalse($this->isValid([
            'type' => 'unknown',
            'fed_at' => '2026-12-16 08:30:00',
        ]));
    }

    public function test_invalid_breast_side_is_rejected(): void
    {
        $this->assertFalse($this->isValid([
            'type' => 'breastfeeding',
            'fed_at' => '2026-12-16 08:30:00',
            'breast_side' => 'middle',
        ]));
    }

    public function test_invalid_quantity_unit_is_rejected(): void
    {
        $this->assertFalse($this->isValid([
            'type' => 'meal',
            'fed_at' => '2026-12-16 13:00:00',
            'food_name' => 'Каша',
            'quantity_value' => 100,
            'quantity_unit' => 'kg',
            'meal_type' => 'breakfast',
        ]));
    }

    public function test_invalid_meal_type_is_rejected(): void
    {
        $this->assertFalse($this->isValid([
            'type' => 'meal',
            'fed_at' => '2026-12-16 13:00:00',
            'food_name' => 'Каша',
            'meal_type' => 'supper',
        ]));
    }

    public function test_prepare_for_save_clears_irrelevant_fields(): void
    {
        $data = ChildFeedingEntryRules::prepareForSave([
            'type' => 'formula',
            'duration_minutes' => 20,
            'breast_side' => 'left',
            'amount_ml' => 150,
            'food_name' => 'Каша',
            'quantity_value' => 100,
            'quantity_unit' => 'g',
            'meal_type' => 'breakfast',
            'reaction' => 'Хорошо',
            'notes' => 'Заметка',
        ]);

        $this->assertSame(150, $data['amount_ml']);
        $this->assertNull($data['duration_minutes']);
        $this->assertNull($data['breast_side']);
        $this->assertNull($data['food_name']);
        $this->assertNull($data['quantity_value']);
        $this->assertNull($data['quantity_unit']);
        $this->assertNull($data['meal_type']);
        $this->assertNull($data['reaction']);
        $this->assertSame('Заметка', $data['notes']);
    }

    public function test_prepare_for_save_preserves_breastfeeding_fields(): void
    {
        $data = ChildFeedingEntryRules::prepareForSave([
            'type' => 'breastfeeding',
            'duration_minutes' => 15,
            'breast_side' => 'right',
            'amount_ml' => 100,
        ]);

        $this->assertSame(15, $data['duration_minutes']);
        $this->assertSame('right', $data['breast_side']);
        $this->assertNull($data['amount_ml']);
    }
}
