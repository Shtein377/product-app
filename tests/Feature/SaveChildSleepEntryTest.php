<?php

namespace Tests\Feature;

use App\Actions\Children\SaveChildSleepEntry;
use App\Models\Child;
use App\Models\ChildSleepEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SaveChildSleepEntryTest extends TestCase
{
    use RefreshDatabase;

    private function createChild(string $role = 'owner'): array
    {
        $user = User::factory()->create();

        $child = Child::create([
            'name' => 'Тестовый ребёнок',
            'birth_date' => '2024-01-15',
            'gender' => 'male',
        ]);

        $child->users()->attach($user->id, ['role' => $role]);

        return [$user, $child];
    }

    public function test_owner_can_save_sleep_entry(): void
    {
        [$user, $child] = $this->createChild();

        $entry = app(SaveChildSleepEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'day',
                'started_at' => '2026-12-12 13:00',
                'ended_at' => '2026-12-12 14:30',
                'notes' => 'Спал спокойно',
            ],
        );

        $this->assertInstanceOf(ChildSleepEntry::class, $entry);
        $this->assertSame($child->id, $entry->child_id);
        $this->assertSame($user->id, $entry->created_by);
        $this->assertSame('day', $entry->type);
        $this->assertSame('Спал спокойно', $entry->notes);
        $this->assertNotNull($entry->ended_at);
    }

    public function test_parent_can_save_sleep_entry(): void
    {
        [$owner, $child] = $this->createChild();

        $parent = User::factory()->create();

        $child->users()->attach($parent->id, ['role' => 'parent']);

        $entry = app(SaveChildSleepEntry::class)->execute(
            $child,
            $parent,
            [
                'type' => 'night',
                'started_at' => '2026-12-12 21:00',
                'ended_at' => '2026-12-13 07:00',
                'night_wakings' => 2,
            ],
        );

        $this->assertSame($parent->id, $entry->created_by);
        $this->assertSame('night', $entry->type);
        $this->assertSame(2, $entry->night_wakings);
    }

    public function test_viewer_cannot_save_sleep_entry(): void
    {
        [$owner, $child] = $this->createChild();

        $viewer = User::factory()->create();

        $child->users()->attach($viewer->id, ['role' => 'viewer']);

        $this->expectException(HttpException::class);

        app(SaveChildSleepEntry::class)->execute(
            $child,
            $viewer,
            [
                'type' => 'day',
                'started_at' => '2026-12-12 13:00',
                'ended_at' => '2026-12-12 14:00',
            ],
        );
    }

    public function test_unfinished_sleep_can_be_saved(): void
    {
        [$user, $child] = $this->createChild();

        $entry = app(SaveChildSleepEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'night',
                'started_at' => '2026-12-12 21:00',
                'ended_at' => null,
                'night_wakings' => 1,
            ],
        );

        $this->assertNull($entry->ended_at);
        $this->assertSame(1, $entry->night_wakings);
    }

    public function test_sleep_time_is_converted_to_utc(): void
    {
        [$user, $child] = $this->createChild();

        $user->forceFill([
            'timezone' => 'Europe/Berlin',
        ])->save();

        $entry = app(SaveChildSleepEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'day',
                'started_at' => '2026-12-12 13:00',
                'ended_at' => '2026-12-12 14:00',
            ],
        );

        $this->assertSame(
            '2026-12-12 12:00:00',
            $entry->started_at->utc()->format('Y-m-d H:i:s'),
        );

        $this->assertSame(
            '2026-12-12 13:00:00',
            $entry->ended_at->utc()->format('Y-m-d H:i:s'),
        );
    }

    public function test_overlapping_sleep_cannot_be_saved(): void
    {
        [$user, $child] = $this->createChild();

        $child->sleepEntries()->create([
            'created_by' => $user->id,
            'type' => 'day',
            'started_at' => '2026-12-12 13:00:00',
            'ended_at' => '2026-12-12 15:00:00',
        ]);

        $this->expectException(ValidationException::class);

        app(SaveChildSleepEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'night',
                'started_at' => '2026-12-12 14:00',
                'ended_at' => '2026-12-12 16:00',
            ],
        );
    }

    public function test_day_sleep_does_not_save_night_wakings(): void
    {
        [$user, $child] = $this->createChild();

        $entry = app(SaveChildSleepEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'day',
                'started_at' => '2026-12-12 13:00',
                'ended_at' => '2026-12-12 14:00',
                'night_wakings' => 3,
            ],
        );

        $this->assertNull($entry->night_wakings);
    }

    public function test_sleep_cannot_start_in_the_future(): void
    {
        [$user, $child] = $this->createChild();

        $futureStart = now('UTC')
            ->addHour()
            ->format('Y-m-d H:i');

        try {
            app(SaveChildSleepEntry::class)->execute(
                $child,
                $user,
                [
                    'type' => 'day',
                    'started_at' => $futureStart,
                    'ended_at' => null,
                ],
            );

            $this->fail('Ожидалась ошибка для будущего начала сна.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'started_at',
                $exception->errors(),
            );
        }
    }

    public function test_sleep_cannot_end_in_the_future(): void
    {
        [$user, $child] = $this->createChild();

        $startedAt = now('UTC')
            ->subHour()
            ->format('Y-m-d H:i');

        $futureEnd = now('UTC')
            ->addHour()
            ->format('Y-m-d H:i');

        try {
            app(SaveChildSleepEntry::class)->execute(
                $child,
                $user,
                [
                    'type' => 'day',
                    'started_at' => $startedAt,
                    'ended_at' => $futureEnd,
                ],
            );

            $this->fail('Ожидалась ошибка для будущего окончания сна.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'ended_at',
                $exception->errors(),
            );
        }
    }

    public function test_sleep_duration_cannot_exceed_24_hours(): void
    {
        [$user, $child] = $this->createChild();

        try {
            app(SaveChildSleepEntry::class)->execute(
                $child,
                $user,
                [
                    'type' => 'night',
                    'started_at' => '2026-12-10 08:00',
                    'ended_at' => '2026-12-11 09:00',
                ],
            );

            $this->fail('Ожидалась ошибка для продолжительности больше 24 часов.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'ended_at',
                $exception->errors(),
            );
        }
    }

    public function test_sleep_duration_of_exactly_24_hours_is_allowed(): void
    {
        [$user, $child] = $this->createChild();

        $entry = app(SaveChildSleepEntry::class)->execute(
            $child,
            $user,
            [
                'type' => 'night',
                'started_at' => '2026-12-10 08:00',
                'ended_at' => '2026-12-11 08:00',
            ],
        );

        $this->assertSame(1440, $entry->duration_minutes);
    }
}
