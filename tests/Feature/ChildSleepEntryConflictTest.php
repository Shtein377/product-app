<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildSleepEntry;
use App\Models\User;
use App\Support\ChildSleepEntryConflictChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChildSleepEntryConflictTest extends TestCase
{
    use RefreshDatabase;

    private function createChild(): Child
    {
        $user = User::factory()->create();

        $child = Child::create([
            'name' => 'Тестовый ребёнок',
            'birth_date' => '2024-01-15',
            'gender' => 'male',
        ]);

        $child->users()->attach($user->id, ['role' => 'owner']);

        return $child;
    }

    private function createSleep(
        Child $child,
        string $start,
        ?string $end,
        string $type = 'day',
    ): ChildSleepEntry {
        return $child->sleepEntries()->create([
            'type' => $type,
            'started_at' => $start,
            'ended_at' => $end,
        ]);
    }

    public function test_non_overlapping_sleep_is_allowed(): void
    {
        $child = $this->createChild();

        $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            '2026-12-12 14:00:00',
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertFalse($checker->hasConflict(
            $child->id,
            '2026-12-12 15:00:00',
            '2026-12-12 16:00:00',
        ));
    }

    public function test_overlapping_sleep_is_rejected(): void
    {
        $child = $this->createChild();

        $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            '2026-12-12 15:00:00',
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertTrue($checker->hasConflict(
            $child->id,
            '2026-12-12 14:00:00',
            '2026-12-12 16:00:00',
        ));
    }

    public function test_sleep_can_start_when_previous_sleep_ends(): void
    {
        $child = $this->createChild();

        $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            '2026-12-12 14:30:00',
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertFalse($checker->hasConflict(
            $child->id,
            '2026-12-12 14:30:00',
            '2026-12-12 15:00:00',
        ));
    }

    public function test_second_unfinished_sleep_is_rejected(): void
    {
        $child = $this->createChild();

        $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            null,
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertTrue($checker->hasConflict(
            $child->id,
            '2026-12-12 15:00:00',
            null,
        ));
    }

    public function test_unfinished_sleep_is_rejected_when_it_overlaps_finished_sleep(): void
    {
        $child = $this->createChild();

        $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            '2026-12-12 16:00:00',
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertTrue($checker->hasConflict(
            $child->id,
            '2026-12-12 15:00:00',
            null,
        ));
    }

    public function test_unfinished_sleep_is_allowed_after_finished_sleep(): void
    {
        $child = $this->createChild();

        $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            '2026-12-12 14:00:00',
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertFalse($checker->hasConflict(
            $child->id,
            '2026-12-12 15:00:00',
            null,
        ));
    }

    public function test_historical_sleep_is_allowed_before_unfinished_sleep(): void
    {
        $child = $this->createChild();

        $this->createSleep(
            $child,
            '2026-12-12 15:00:00',
            null,
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertFalse($checker->hasConflict(
            $child->id,
            '2026-12-12 13:00:00',
            '2026-12-12 14:00:00',
        ));
    }

    public function test_unfinished_sleep_blocks_new_finished_sleep(): void
    {
        $child = $this->createChild();

        $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            null,
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertTrue($checker->hasConflict(
            $child->id,
            '2026-12-12 15:00:00',
            '2026-12-12 16:00:00',
        ));
    }

    public function test_current_entry_is_ignored_during_edit(): void
    {
        $child = $this->createChild();

        $entry = $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            '2026-12-12 14:00:00',
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertFalse($checker->hasConflict(
            $child->id,
            '2026-12-12 13:30:00',
            '2026-12-12 14:30:00',
            $entry->id,
        ));
    }

    public function test_soft_deleted_entries_do_not_cause_conflicts(): void
    {
        $child = $this->createChild();

        $entry = $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            null,
        );

        $entry->delete();

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertFalse($checker->hasConflict(
            $child->id,
            '2026-12-12 15:00:00',
            null,
        ));
    }

    public function test_different_children_do_not_conflict(): void
    {
        $child = $this->createChild();
        $anotherChild = $this->createChild();

        $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            null,
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertFalse($checker->hasConflict(
            $anotherChild->id,
            '2026-12-12 15:00:00',
            null,
        ));
    }

    public function test_day_and_night_sleep_cannot_overlap(): void
    {
        $child = $this->createChild();

        $this->createSleep(
            $child,
            '2026-12-12 13:00:00',
            '2026-12-12 15:00:00',
            'day',
        );

        $checker = new ChildSleepEntryConflictChecker();

        $this->assertTrue($checker->hasConflict(
            $child->id,
            '2026-12-12 14:00:00',
            '2026-12-12 16:00:00',
            null,
        ));
    }
}
