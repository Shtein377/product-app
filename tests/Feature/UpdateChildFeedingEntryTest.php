<?php

namespace Tests\Feature;

use App\Actions\Children\SaveChildFeedingEntry;
use App\Actions\Children\UpdateChildFeedingEntry;
use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UpdateChildFeedingEntryTest extends TestCase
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

    private function createEntry(Child $child, User $user)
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

    public function test_owner_can_update_feeding_entry(): void
    {
        [$user, $child] = $this->createChildWithRole();
        $entry = $this->createEntry($child, $user);

        $updated = app(UpdateChildFeedingEntry::class)->execute(
            $child,
            $entry,
            $user,
            [
                'type' => 'formula',
                'fed_at' => now()->subHour()->format('Y-m-d H:i'),
                'amount_ml' => 180,
            ],
        );

        $this->assertSame(180, $updated->amount_ml);
        $this->assertSame($child->id, $updated->child_id);
        $this->assertSame($user->id, $updated->created_by);
    }

    public function test_parent_can_update_feeding_entry(): void
    {
        [$user, $child] = $this->createChildWithRole('parent');
        $entry = $this->createEntry($child, $user);

        $updated = app(UpdateChildFeedingEntry::class)->execute(
            $child,
            $entry,
            $user,
            [
                'type' => 'breastfeeding',
                'fed_at' => now()->subHour()->format('Y-m-d H:i'),
                'duration_minutes' => 15,
                'breast_side' => 'left',
            ],
        );

        $this->assertSame('breastfeeding', $updated->type);
        $this->assertSame(15, $updated->duration_minutes);
        $this->assertSame('left', $updated->breast_side);
    }

    public function test_viewer_cannot_update_feeding_entry(): void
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

        app(UpdateChildFeedingEntry::class)->execute(
            $child,
            $entry,
            $viewer,
            [
                'type' => 'formula',
                'fed_at' => now()->subHour()->format('Y-m-d H:i'),
                'amount_ml' => 150,
            ],
        );
    }

    public function test_unrelated_user_cannot_update_feeding_entry(): void
    {
        [$owner, $child] = $this->createChildWithRole();
        $entry = $this->createEntry($child, $owner);

        $unrelatedUser = User::factory()->create();

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\HttpException::class
        );

        app(UpdateChildFeedingEntry::class)->execute(
            $child,
            $entry,
            $unrelatedUser,
            [
                'type' => 'formula',
                'fed_at' => now()->subHour()->format('Y-m-d H:i'),
                'amount_ml' => 150,
            ],
        );
    }

    public function test_entry_from_another_child_cannot_be_updated(): void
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

        app(UpdateChildFeedingEntry::class)->execute(
            $anotherChild,
            $entry,
            $user,
            [
                'type' => 'formula',
                'fed_at' => now()->subHour()->format('Y-m-d H:i'),
                'amount_ml' => 150,
            ],
        );
    }

    public function test_future_feeding_time_is_rejected_when_updating(): void
    {
        [$user, $child] = $this->createChildWithRole();
        $entry = $this->createEntry($child, $user);

        $this->expectException(ValidationException::class);

        app(UpdateChildFeedingEntry::class)->execute(
            $child,
            $entry,
            $user,
            [
                'type' => 'formula',
                'fed_at' => now()->addDay()->format('Y-m-d H:i'),
                'amount_ml' => 150,
            ],
        );
    }

    public function test_irrelevant_fields_are_cleared_when_type_changes(): void
    {
        [$user, $child] = $this->createChildWithRole();

        $entry = app(SaveChildFeedingEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'breastfeeding',
                'fed_at' => now()->subHours(2)->format('Y-m-d H:i'),
                'duration_minutes' => 20,
                'breast_side' => 'both',
            ],
        );

        $updated = app(UpdateChildFeedingEntry::class)->execute(
            $child,
            $entry,
            $user,
            [
                'type' => 'formula',
                'fed_at' => now()->subHour()->format('Y-m-d H:i'),
                'amount_ml' => 150,
                'duration_minutes' => 20,
                'breast_side' => 'both',
            ],
        );

        $this->assertNull($updated->duration_minutes);
        $this->assertNull($updated->breast_side);
        $this->assertSame(150, $updated->amount_ml);
    }
}
