<?php

namespace Tests\Feature;

use App\Actions\Children\SaveChildFeedingEntry;
use App\Models\Child;
use App\Models\ChildFeedingEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaveChildFeedingEntryTest extends TestCase
{
    use RefreshDatabase;

    private function createChildWithRole(string $role = 'owner'): array
    {
        $user = User::factory()->create();

        $child = Child::create([
            'name' => 'Тестовый ребёнок',
            'birth_date' => '2025-01-01',
            'gender' => 'male',
        ]);

        $child->users()->attach($user->id, [
            'role' => $role,
        ]);

        return [$user, $child];
    }

    public function test_owner_can_save_breastfeeding_entry(): void
    {
        [$user, $child] = $this->createChildWithRole();

        $entry = app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'breastfeeding',
                'fed_at' => '2026-12-16 08:30',
                'duration_minutes' => 20,
                'breast_side' => 'both',
            ],
        );

        $this->assertDatabaseHas('child_feeding_entries', [
            'id' => $entry->id,
            'child_id' => $child->id,
            'created_by' => $user->id,
            'type' => 'breastfeeding',
            'duration_minutes' => 20,
            'breast_side' => 'both',
        ]);
    }

    public function test_parent_can_save_feeding_entry(): void
    {
        [$user, $child] = $this->createChildWithRole('parent');

        $entry = app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'formula',
                'fed_at' => '2026-12-16 09:00',
                'amount_ml' => 120,
            ],
        );

        $this->assertDatabaseHas('child_feeding_entries', [
            'id' => $entry->id,
            'child_id' => $child->id,
            'type' => 'formula',
            'amount_ml' => 120,
        ]);
    }

    public function test_viewer_cannot_save_feeding_entry(): void
    {
        [$user, $child] = $this->createChildWithRole('viewer');

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'formula',
                'fed_at' => '2026-12-16 09:00',
                'amount_ml' => 120,
            ],
        );
    }

    public function test_unrelated_user_cannot_save_feeding_entry(): void
    {
        $user = User::factory()->create();

        $child = Child::create([
            'name' => 'Тестовый ребёнок',
            'birth_date' => '2025-01-01',
            'gender' => 'male',
        ]);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'formula',
                'fed_at' => '2026-12-16 09:00',
                'amount_ml' => 120,
            ],
        );
    }

    public function test_future_feeding_time_is_rejected(): void
    {
        [$user, $child] = $this->createChildWithRole();

        $this->expectException(ValidationException::class);

        app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'breastfeeding',
                'fed_at' => now()->addDay()->format('Y-m-d H:i'),
            ],
        );
    }

    public function test_formula_entry_does_not_store_irrelevant_fields(): void
    {
        [$user, $child] = $this->createChildWithRole();

        $entry = app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'formula',
                'fed_at' => '2026-12-16 09:00',
                'amount_ml' => 150,
                'duration_minutes' => 20,
                'breast_side' => 'left',
                'food_name' => 'Каша',
                'quantity_value' => 100,
                'quantity_unit' => 'g',
                'meal_type' => 'breakfast',
                'reaction' => 'Хорошо',
                'notes' => 'Заметка',
            ],
        );

        $this->assertNull($entry->duration_minutes);
        $this->assertNull($entry->breast_side);
        $this->assertNull($entry->food_name);
        $this->assertNull($entry->quantity_value);
        $this->assertNull($entry->quantity_unit);
        $this->assertNull($entry->meal_type);
        $this->assertNull($entry->reaction);
        $this->assertSame('Заметка', $entry->notes);
    }

    public function test_complementary_food_entry_can_be_saved(): void
    {
        [$user, $child] = $this->createChildWithRole();

        $entry = app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'complementary_food',
                'fed_at' => now()->subHours(2)->format('Y-m-d H:i'),
                'food_name' => 'Овощное пюре',
                'quantity_value' => 80,
                'quantity_unit' => 'g',
                'reaction' => 'Ребёнку понравилось',
            ],
        );

        $this->assertDatabaseHas('child_feeding_entries', [
            'id' => $entry->id,
            'type' => 'complementary_food',
            'food_name' => 'Овощное пюре',
            'quantity_value' => 80,
            'quantity_unit' => 'g',
        ]);
    }

    public function test_meal_entry_can_be_saved(): void
    {
        [$user, $child] = $this->createChildWithRole();

        $entry = app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'meal',
                'fed_at' => now()->subHours(3)->format('Y-m-d H:i'),
                'food_name' => 'Овсяная каша',
                'quantity_value' => 150,
                'quantity_unit' => 'g',
                'meal_type' => 'breakfast',
            ],
        );

        $this->assertDatabaseHas('child_feeding_entries', [
            'id' => $entry->id,
            'type' => 'meal',
            'food_name' => 'Овсяная каша',
            'meal_type' => 'breakfast',
        ]);
    }

    public function test_invalid_data_is_rejected(): void
    {
        [$user, $child] = $this->createChildWithRole();

        $this->expectException(ValidationException::class);

        app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'formula',
                'fed_at' => '2026-12-16 09:00',
            ],
        );
    }
}
