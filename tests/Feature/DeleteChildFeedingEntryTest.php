<?php

namespace Tests\Feature;

use App\Actions\Children\DeleteChildFeedingEntry;
use App\Actions\Children\SaveChildFeedingEntry;
use App\Models\Child;
use App\Models\ChildFeedingEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteChildFeedingEntryTest extends TestCase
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

    private function createEntry(Child $child, User $user): ChildFeedingEntry
    {
        return app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'formula',
                'fed_at' => now()->subHours(2)->format('Y-m-d H:i'),
                'amount_ml' => 120,
            ],
        );
    }

    public function test_owner_can_delete_feeding_entry(): void
    {
        [$user, $child] = $this->createChildWithRole();
        $entry = $this->createEntry($child, $user);

        app(DeleteChildFeedingEntry::class)->execute(
            $child,
            $entry,
            $user,
        );

        $this->assertSoftDeleted('child_feeding_entries', [
            'id' => $entry->id,
        ]);
    }

    public function test_parent_can_delete_feeding_entry(): void
    {
        [$user, $child] = $this->createChildWithRole('parent');
        $entry = $this->createEntry($child, $user);

        app(DeleteChildFeedingEntry::class)->execute(
            $child,
            $entry,
            $user,
        );

        $this->assertSoftDeleted('child_feeding_entries', [
            'id' => $entry->id,
        ]);
    }

    public function test_viewer_cannot_delete_feeding_entry(): void
    {
        [$owner, $child] = $this->createChildWithRole();
        $entry = $this->createEntry($child, $owner);

        $viewer = User::factory()->create();

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\HttpException::class
        );

        app(DeleteChildFeedingEntry::class)->execute(
            $child,
            $entry,
            $viewer,
        );
    }

    public function test_unrelated_user_cannot_delete_feeding_entry(): void
    {
        [$owner, $child] = $this->createChildWithRole();
        $entry = $this->createEntry($child, $owner);

        $unrelatedUser = User::factory()->create();

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\HttpException::class
        );

        app(DeleteChildFeedingEntry::class)->execute(
            $child,
            $entry,
            $unrelatedUser,
        );
    }

    public function test_entry_from_another_child_cannot_be_deleted(): void
    {
        [$user, $child] = $this->createChildWithRole();
        $entry = $this->createEntry($child, $user);

        $anotherChild = Child::create([
            'name' => 'Другой ребёнок',
            'birth_date' => '2024-01-01',
            'gender' => 'female',
        ]);

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\HttpException::class
        );

        app(DeleteChildFeedingEntry::class)->execute(
            $anotherChild,
            $entry,
            $user,
        );
    }
}
