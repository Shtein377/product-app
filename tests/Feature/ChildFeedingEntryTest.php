<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildFeedingEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChildFeedingEntryTest extends TestCase
{
    use RefreshDatabase;

    private function createChildWithRole(User $user, string $role): Child
    {
        $child = Child::create([
            'name' => 'Тестовый ребёнок',
            'birth_date' => '2024-01-15',
            'gender' => 'male',
        ]);

        $child->users()->attach($user->id, [
            'role' => $role,
        ]);

        return $child;
    }

    public function test_owner_can_create_feeding_entry(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'owner');

        $entry = $child->feedingEntries()->create([
            'created_by' => $user->id,
            'type' => 'breastfeeding',
            'fed_at' => '2026-12-12 08:30:00',
            'duration_minutes' => 15,
            'breast_side' => 'left',
            'notes' => 'Спокойное кормление',
        ]);

        $this->assertDatabaseHas('child_feeding_entries', [
            'id' => $entry->id,
            'child_id' => $child->id,
            'created_by' => $user->id,
            'type' => 'breastfeeding',
            'duration_minutes' => 15,
            'breast_side' => 'left',
        ]);

        $this->assertTrue($entry->child->is($child));
        $this->assertTrue($entry->creator->is($user));
    }

    public function test_parent_can_create_feeding_entry(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'parent');

        $entry = $child->feedingEntries()->create([
            'created_by' => $user->id,
            'type' => 'formula',
            'fed_at' => '2026-12-12 09:00:00',
            'amount_ml' => 120,
        ]);

        $this->assertDatabaseHas('child_feeding_entries', [
            'id' => $entry->id,
            'child_id' => $child->id,
            'type' => 'formula',
            'amount_ml' => 120,
        ]);
    }

    public function test_feeding_entry_supports_different_types(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'owner');

        $types = [
            'breastfeeding',
            'expressed_milk',
            'formula',
            'complementary_food',
            'meal',
        ];

        foreach ($types as $type) {
            $child->feedingEntries()->create([
                'created_by' => $user->id,
                'type' => $type,
                'fed_at' => now(),
            ]);
        }

        $this->assertDatabaseCount('child_feeding_entries', 5);
    }

    public function test_child_has_feeding_entries_relation(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'owner');

        $child->feedingEntries()->create([
            'created_by' => $user->id,
            'type' => 'formula',
            'fed_at' => now(),
            'amount_ml' => 150,
        ]);

        $this->assertCount(1, $child->feedingEntries);
    }

    public function test_feeding_entry_can_be_soft_deleted(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'owner');

        $entry = $child->feedingEntries()->create([
            'created_by' => $user->id,
            'type' => 'meal',
            'fed_at' => now(),
            'food_name' => 'Овощное пюре',
        ]);

        $entry->delete();

        $this->assertSoftDeleted('child_feeding_entries', [
            'id' => $entry->id,
        ]);

        $this->assertDatabaseCount('child_feeding_entries', 1);

        $this->assertCount(0, $child->feedingEntries);
    }

    public function test_owner_and_parent_can_update_child_but_viewer_cannot(): void
    {
        foreach (['owner', 'parent', 'viewer'] as $role) {
            $user = User::factory()->create();
            $child = $this->createChildWithRole($user, $role);

            $this->assertTrue($user->can('view', $child));

            $this->assertSame(
                in_array($role, ['owner', 'parent'], true),
                $user->can('update', $child)
            );
        }
    }

    public function test_unrelated_user_cannot_access_child(): void
    {
        $owner = User::factory()->create();
        $unrelatedUser = User::factory()->create();

        $child = $this->createChildWithRole($owner, 'owner');

        $this->assertFalse($unrelatedUser->can('view', $child));
        $this->assertFalse($unrelatedUser->can('update', $child));
    }
}
