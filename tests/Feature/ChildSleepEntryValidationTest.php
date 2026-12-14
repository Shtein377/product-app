<?php

namespace Tests\Feature;

use App\Support\ChildSleepEntryRules;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ChildSleepEntryValidationTest extends TestCase
{
    private function validate(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make(
            $data,
            ChildSleepEntryRules::rules($data)
        );
    }

    public function test_day_sleep_data_is_valid(): void
    {
        $validator = $this->validate([
            'type' => 'day',
            'started_at' => '2026-12-12 13:00:00',
            'ended_at' => '2026-12-12 14:30:00',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_night_sleep_data_is_valid(): void
    {
        $validator = $this->validate([
            'type' => 'night',
            'started_at' => '2026-12-11 21:30:00',
            'ended_at' => '2026-12-12 07:00:00',
            'night_wakings' => 2,
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_sleep_can_be_created_without_end_time(): void
    {
        $validator = $this->validate([
            'type' => 'night',
            'started_at' => '2026-12-12 21:00:00',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_sleep_type_is_required(): void
    {
        $validator = $this->validate([
            'started_at' => '2026-12-12 13:00:00',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('type', $validator->errors()->messages());
    }

    public function test_invalid_sleep_type_is_rejected(): void
    {
        $validator = $this->validate([
            'type' => 'afternoon',
            'started_at' => '2026-12-12 13:00:00',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('type', $validator->errors()->messages());
    }

    public function test_start_time_is_required_and_must_be_a_date(): void
    {
        foreach ([null, 'not-a-date'] as $date) {
            $validator = $this->validate([
                'type' => 'day',
                'started_at' => $date,
            ]);

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('started_at', $validator->errors()->messages());
        }
    }

    public function test_end_time_cannot_be_before_start_time(): void
    {
        $validator = $this->validate([
            'type' => 'night',
            'started_at' => '2026-12-12 21:00:00',
            'ended_at' => '2026-12-12 20:00:00',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('ended_at', $validator->errors()->messages());
    }

    public function test_end_time_cannot_equal_start_time(): void
    {
        $validator = $this->validate([
            'type' => 'day',
            'started_at' => '2026-12-12 13:00:00',
            'ended_at' => '2026-12-12 13:00:00',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('ended_at', $validator->errors()->messages());
    }

    public function test_night_wakings_are_optional_for_night_sleep(): void
    {
        $validator = $this->validate([
            'type' => 'night',
            'started_at' => '2026-12-12 21:00:00',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_night_wakings_must_be_a_non_negative_integer(): void
    {
        foreach ([-1, 1.5, 256] as $value) {
            $validator = $this->validate([
                'type' => 'night',
                'started_at' => '2026-12-12 21:00:00',
                'night_wakings' => $value,
            ]);

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('night_wakings', $validator->errors()->messages());
        }
    }

    public function test_night_wakings_are_excluded_for_day_sleep(): void
    {
        $validator = $this->validate([
            'type' => 'day',
            'started_at' => '2026-12-12 13:00:00',
            'ended_at' => '2026-12-12 14:00:00',
            'night_wakings' => 3,
        ]);

        $this->assertTrue($validator->passes());

        $validated = $validator->validated();

        $this->assertArrayNotHasKey('night_wakings', $validated);
    }

    public function test_notes_cannot_exceed_5000_characters(): void
    {
        $validator = $this->validate([
            'type' => 'day',
            'started_at' => '2026-12-12 13:00:00',
            'notes' => str_repeat('А', 5001),
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('notes', $validator->errors()->messages());
    }

    public function test_valid_notes_are_allowed(): void
    {
        $validator = $this->validate([
            'type' => 'day',
            'started_at' => '2026-12-12 13:00:00',
            'notes' => 'Ребёнок спал спокойно.',
        ]);

        $this->assertTrue($validator->passes());
    }
}
