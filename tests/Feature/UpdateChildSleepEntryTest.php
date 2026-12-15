<?php

namespace Tests\Feature;

use App\Actions\Children\UpdateChildSleepEntry;
use App\Models\Child;
use App\Models\ChildSleepEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class UpdateChildSleepEntryTest extends TestCase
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
        array $attributes = [],
    ): ChildSleepEntry {
        return $child->sleepEntries()->create(array_merge([
            'created_by' => $user->id,
            'type' => 'day',
            'started_at' => '2026-12-12 08:00:00',
            'ended_at' => '2026-12-12 09:00:00',
            'night_wakings' => null,
            'notes' => 'Старая запись',
        ], $attributes));
    }

    public function test_owner_can_update_sleep_entry(): void
    {
        [$child, $user] = $this->createChildWithUser('owner');

        $entry = $this->createSleepEntry($child, $user);

        $updated = app(UpdateChildSleepEntry::class)->execute(
            $child,
            $entry,
            $user,
            [
                'type' => 'night',
                'started_at' => '2026-12-12 10:00',
                'ended_at' => '2026-12-12 18:00',
                'night_wakings' => 2,
                'notes' => 'Ночной сон',
            ],
        );

        $this->assertSame('night', $updated->type);
        $this->assertSame('Ночной сон', $updated->notes);
        $this->assertSame(2, $updated->night_wakings);
        $this->assertSame(
            '2026-12-12 10:00:00',
            $updated->started_at->format('Y-m-d H:i:s'),
        );
        $this->assertSame(
            '2026-12-12 18:00:00',
            $updated->ended_at->format('Y-m-d H:i:s'),
        );
    }

    public function test_parent_can_update_sleep_entry(): void
    {
        [$child, $user] = $this->createChildWithUser('parent');

        $entry = $this->createSleepEntry($child, $user);

        $updated = app(UpdateChildSleepEntry::class)->execute(
            $child,
            $entry,
            $user,
            [
                'type' => 'day',
                'started_at' => '2026-12-12 10:00',
                'ended_at' => '2026-12-12 11:00',
                'notes' => 'Дневной сон',
            ],
        );

        $this->assertSame('Дневной сон', $updated->notes);
    }

    public function test_viewer_cannot_update_sleep_entry(): void
    {
        [$child, $user] = $this->createChildWithUser('viewer');

        $entry = $this->createSleepEntry($child, $user);

        try {
            app(UpdateChildSleepEntry::class)->execute(
                $child,
                $entry,
                $user,
                [
                    'type' => 'day',
                    'started_at' => '2026-12-12 10:00',
                    'ended_at' => '2026-12-12 11:00',
                ],
            );

            $this->fail('Ожидался отказ в доступе.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_cannot_update_entry_belonging_to_another_child(): void
    {
        [$child, $user] = $this->createChildWithUser('owner');

        $anotherChild = Child::create([
            'name' => 'Другой ребёнок',
            'birth_date' => '2023-05-10',
            'gender' => 'female',
        ]);

        $entry = $this->createSleepEntry($anotherChild, $user);

        try {
            app(UpdateChildSleepEntry::class)->execute(
                $child,
                $entry,
                $user,
                [
                    'type' => 'day',
                    'started_at' => '2026-12-12 10:00',
                    'ended_at' => '2026-12-12 11:00',
                ],
            );

            $this->fail('Ожидался отказ с кодом 404.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }
    }

    public function test_update_converts_local_time_to_utc(): void
    {
        [$child, $user] = $this->createChildWithUser('owner');

        $user->timezone = 'Europe/Berlin';
        $user->save();

        $entry = $this->createSleepEntry($child, $user);

        $updated = app(UpdateChildSleepEntry::class)->execute(
            $child,
            $entry,
            $user,
            [
                'type' => 'day',
                'started_at' => '2026-12-12T13:00',
                'ended_at' => '2026-12-12T14:00',
            ],
        );

        $this->assertSame(
            '2026-12-12 12:00:00',
            $updated->started_at->format('Y-m-d H:i:s'),
        );

        $this->assertSame(
            '2026-12-12 13:00:00',
            $updated->ended_at->format('Y-m-d H:i:s'),
        );
    }

    public function test_update_rejects_overlapping_sleep_entry(): void
    {
        [$child, $user] = $this->createChildWithUser('owner');

        $entry = $this->createSleepEntry($child, $user);

        $this->createSleepEntry($child, $user, [
            'started_at' => '2026-12-12 10:00:00',
            'ended_at' => '2026-12-12 11:00:00',
        ]);

        $this->expectException(ValidationException::class);

        app(UpdateChildSleepEntry::class)->execute(
            $child,
            $entry,
            $user,
            [
                'type' => 'day',
                'started_at' => '2026-12-12 10:30',
                'ended_at' => '2026-12-12 11:30',
            ],
        );
    }

    public function test_current_entry_does_not_conflict_with_itself(): void
    {
        [$child, $user] = $this->createChildWithUser('owner');

        $entry = $this->createSleepEntry($child, $user);

        $updated = app(UpdateChildSleepEntry::class)->execute(
            $child,
            $entry,
            $user,
            [
                'type' => 'day',
                'started_at' => '2026-12-12 08:00',
                'ended_at' => '2026-12-12 09:00',
                'notes' => 'Обновлённая запись',
            ],
        );

        $this->assertSame('Обновлённая запись', $updated->notes);
        $this->assertSame($entry->id, $updated->id);
    }

    public function test_updated_sleep_cannot_start_in_the_future(): void
    {
        [$child, $user] = $this->createChildWithUser();

        $entry = $this->createSleepEntry($child, $user);

        $futureStart = now('UTC')
            ->addHour()
            ->format('Y-m-d H:i');

        try {
            app(UpdateChildSleepEntry::class)->execute(
                $child,
                $entry,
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

    public function test_updated_sleep_cannot_end_in_the_future(): void
    {
        [$child, $user] = $this->createChildWithUser();

        $entry = $this->createSleepEntry($child, $user);

        $startedAt = now('UTC')
            ->subHour()
            ->format('Y-m-d H:i');

        $futureEnd = now('UTC')
            ->addHour()
            ->format('Y-m-d H:i');

        try {
            app(UpdateChildSleepEntry::class)->execute(
                $child,
                $entry,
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

    public function test_updated_sleep_duration_cannot_exceed_24_hours(): void
    {
        [$child, $user] = $this->createChildWithUser();

        $entry = $this->createSleepEntry($child, $user);

        try {
            app(UpdateChildSleepEntry::class)->execute(
                $child,
                $entry,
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

    public function test_updated_sleep_duration_of_exactly_24_hours_is_allowed(): void
    {
        [$child, $user] = $this->createChildWithUser();

        $entry = $this->createSleepEntry($child, $user);

        $updated = app(UpdateChildSleepEntry::class)->execute(
            $child,
            $entry,
            $user,
            [
                'type' => 'night',
                'started_at' => '2026-12-10 08:00',
                'ended_at' => '2026-12-11 08:00',
            ],
        );

        $this->assertSame(1440, $updated->duration_minutes);
    }
}
