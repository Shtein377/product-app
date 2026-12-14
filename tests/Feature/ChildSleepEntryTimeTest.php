<?php

namespace Tests\Feature;

use App\Support\ChildSleepEntryTime;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class ChildSleepEntryTimeTest extends TestCase
{
    private ChildSleepEntryTime $time;

    protected function setUp(): void
    {
        parent::setUp();

        $this->time = new ChildSleepEntryTime();
    }

    public function test_local_time_is_converted_to_utc(): void
    {
        $result = $this->time->toUtc(
            '2026-12-14 08:30:00',
            'Europe/Moscow',
        );

        $this->assertSame(
            '2026-12-14 05:30:00',
            $result->format('Y-m-d H:i:s'),
        );

        $this->assertSame('UTC', $result->timezoneName);
    }

    public function test_utc_time_is_converted_to_user_timezone(): void
    {
        $utc = CarbonImmutable::parse(
            '2026-12-14 05:30:00',
            'UTC',
        );

        $result = $this->time->toLocal(
            $utc,
            'Europe/Moscow',
        );

        $this->assertSame(
            '2026-12-14 08:30:00',
            $result->format('Y-m-d H:i:s'),
        );
    }

    public function test_null_datetime_returns_null(): void
    {
        $this->assertNull(
            $this->time->toLocal(null, 'Europe/Moscow'),
        );
    }

    public function test_local_day_range_is_converted_to_utc(): void
    {
        $range = $this->time->localDayRange(
            '2026-12-14',
            'Asia/Yekaterinburg',
        );

        $this->assertSame(
            '2026-12-13 19:00:00',
            $range['start']->format('Y-m-d H:i:s'),
        );

        $this->assertSame(
            '2026-12-14 19:00:00',
            $range['end']->format('Y-m-d H:i:s'),
        );
    }

    public function test_local_week_starts_on_monday(): void
    {
        $range = $this->time->localWeekRange(
            '2026-12-16',
            'Europe/Moscow',
        );

        $this->assertSame(
            '2026-12-13 21:00:00',
            $range['start']->format('Y-m-d H:i:s'),
        );

        $this->assertSame(
            '2026-12-20 21:00:00',
            $range['end']->format('Y-m-d H:i:s'),
        );
    }

    public function test_day_range_accounts_for_daylight_saving_time(): void
    {
        $range = $this->time->localDayRange(
            '2026-03-29',
            'Europe/Berlin',
        );

        $duration = $range['start']->diffInHours($range['end']);

        $this->assertEquals(23, $duration);
    }
}
