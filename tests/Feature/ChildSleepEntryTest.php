<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildSleepEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChildSleepEntryTest extends TestCase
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

    public function test_owner_can_create_sleep_entry(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'owner');

        $entry = $child->sleepEntries()->create([
            'created_by' => $user->id,
            'type' => 'night',
            'started_at' => '2026-12-11 21:30:00',
            'ended_at' => '2026-12-12 07:00:00',
            'night_wakings' => 2,
            'notes' => 'Спал спокойно',
        ]);

        $this->assertDatabaseHas('child_sleep_entries', [
            'id' => $entry->id,
            'child_id' => $child->id,
            'created_by' => $user->id,
            'type' => 'night',
            'night_wakings' => 2,
        ]);

        $this->assertTrue($entry->child->is($child));
        $this->assertTrue($entry->creator->is($user));
    }

    public function test_parent_can_create_sleep_entry(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'parent');

        $entry = $child->sleepEntries()->create([
            'created_by' => $user->id,
            'type' => 'day',
            'started_at' => '2026-12-12 13:00:00',
            'ended_at' => '2026-12-12 14:30:00',
        ]);

        $this->assertDatabaseHas('child_sleep_entries', [
            'id' => $entry->id,
            'child_id' => $child->id,
            'type' => 'day',
        ]);
    }

    public function test_sleep_entry_can_be_created_without_end_time(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'owner');

        $entry = $child->sleepEntries()->create([
            'created_by' => $user->id,
            'type' => 'night',
            'started_at' => '2026-12-12 21:00:00',
            'ended_at' => null,
        ]);

        $this->assertNull($entry->ended_at);
        $this->assertNull($entry->duration_minutes);

        $this->assertDatabaseHas('child_sleep_entries', [
            'id' => $entry->id,
            'ended_at' => null,
        ]);
    }

    public function test_sleep_duration_is_calculated_correctly(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'owner');

        $entry = $child->sleepEntries()->create([
            'created_by' => $user->id,
            'type' => 'night',
            'started_at' => '2026-12-11 21:30:00',
            'ended_at' => '2026-12-12 07:00:00',
        ]);

        $this->assertSame(570, $entry->duration_minutes);
    }

    public function test_sleep_duration_is_calculated_across_midnight(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'owner');

        $entry = $child->sleepEntries()->create([
            'created_by' => $user->id,
            'type' => 'night',
            'started_at' => '2026-12-11 23:00:00',
            'ended_at' => '2026-12-12 06:00:00',
        ]);

        $this->assertSame(420, $entry->duration_minutes);
    }

    public function test_child_has_sleep_entries_relation(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'owner');

        $child->sleepEntries()->create([
            'created_by' => $user->id,
            'type' => 'day',
            'started_at' => now(),
        ]);

        $this->assertCount(1, $child->sleepEntries);
    }

    public function test_sleep_entry_can_be_soft_deleted(): void
    {
        $user = User::factory()->create();
        $child = $this->createChildWithRole($user, 'owner');

        $entry = $child->sleepEntries()->create([
            'created_by' => $user->id,
            'type' => 'day',
            'started_at' => now(),
        ]);

        $entry->delete();

        $this->assertSoftDeleted('child_sleep_entries', [
            'id' => $entry->id,
        ]);

        $this->assertCount(0, $child->sleepEntries);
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
