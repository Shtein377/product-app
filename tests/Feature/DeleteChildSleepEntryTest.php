<?php

namespace Tests\Feature;

use App\Actions\Children\DeleteChildSleepEntry;
use App\Models\Child;
use App\Models\ChildSleepEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DeleteChildSleepEntryTest extends TestCase
{
    use RefreshDatabase;

    private function createChildWithUser(string $role = 'owner'): array
    {
        $user = User::factory()->create();

        $child = Child::create([
            'name' => 'Тестовый ребёнок',
            'birth_date' => '2024-01-15',
            'gender' => 'male',
        ]);

        $child->users()->attach($user->id, [
            'role' => $role,
        ]);

        return [$child, $user];
    }

    private function createSleepEntry(
        Child $child,
        User $user,
    ): ChildSleepEntry {
        return $child->sleepEntries()->create([
            'created_by' => $user->id,
            'type' => 'day',
            'started_at' => '2026-12-12 08:00:00',
            'ended_at' => '2026-12-12 09:00:00',
            'night_wakings' => null,
            'notes' => 'Тестовая запись',
        ]);
    }

    public function test_owner_can_delete_sleep_entry(): void
    {
        [$child, $user] = $this->createChildWithUser('owner');

        $entry = $this->createSleepEntry($child, $user);

        app(DeleteChildSleepEntry::class)->execute(
            $child,
            $entry,
            $user,
        );

        $this->assertSoftDeleted('child_sleep_entries', [
            'id' => $entry->id,
        ]);
    }

    public function test_parent_can_delete_sleep_entry(): void
    {
        [$child, $user] = $this->createChildWithUser('parent');

        $entry = $this->createSleepEntry($child, $user);

        app(DeleteChildSleepEntry::class)->execute(
            $child,
            $entry,
            $user,
        );

        $this->assertSoftDeleted('child_sleep_entries', [
            'id' => $entry->id,
        ]);
    }

    public function test_viewer_cannot_delete_sleep_entry(): void
    {
        [$child, $user] = $this->createChildWithUser('viewer');

        $entry = $this->createSleepEntry($child, $user);

        try {
            app(DeleteChildSleepEntry::class)->execute(
                $child,
                $entry,
                $user,
            );

            $this->fail('Ожидался отказ в доступе.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseHas('child_sleep_entries', [
            'id' => $entry->id,
            'deleted_at' => null,
        ]);
    }

    public function test_cannot_delete_entry_belonging_to_another_child(): void
    {
        [$child, $user] = $this->createChildWithUser('owner');

        $anotherChild = Child::create([
            'name' => 'Другой ребёнок',
            'birth_date' => '2023-05-10',
            'gender' => 'female',
        ]);

        $entry = $this->createSleepEntry($anotherChild, $user);

        try {
            app(DeleteChildSleepEntry::class)->execute(
                $child,
                $entry,
                $user,
            );

            $this->fail('Ожидался отказ с кодом 404.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }

        $this->assertDatabaseHas('child_sleep_entries', [
            'id' => $entry->id,
            'deleted_at' => null,
        ]);
    }
}
