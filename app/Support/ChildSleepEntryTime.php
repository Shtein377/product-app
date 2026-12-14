<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class ChildSleepEntryTime
{
    /**
     * Переводит локальное время пользователя в UTC для сохранения в БД.
     */
    public function toUtc(
        string $localDateTime,
        string $timezone,
    ): CarbonImmutable {
        return CarbonImmutable::parse($localDateTime, $timezone)
            ->utc();
    }

    /**
     * Переводит время из UTC в часовой пояс пользователя для отображения.
     */
    public function toLocal(
        ?CarbonInterface $dateTime,
        string $timezone,
    ): ?CarbonImmutable {
        if ($dateTime === null) {
            return null;
        }

        return CarbonImmutable::instance($dateTime)
            ->setTimezone($timezone);
    }

    /**
     * Возвращает границы локального дня, переведённые в UTC.
     *
     * end — исключительная верхняя граница следующего дня.
     */
    public function localDayRange(
        string $date,
        string $timezone,
    ): array {
        $start = CarbonImmutable::parse($date, $timezone)
            ->startOfDay();

        $end = $start->addDay();

        return [
            'start' => $start->utc(),
            'end' => $end->utc(),
        ];
    }

    /**
     * Возвращает границы локальной недели (с понедельника),
     * переведённые в UTC.
     */
    public function localWeekRange(
        string $date,
        string $timezone,
    ): array {
        $start = CarbonImmutable::parse($date, $timezone)
            ->startOfWeek(CarbonInterface::MONDAY);

        $end = $start->addWeek();

        return [
            'start' => $start->utc(),
            'end' => $end->utc(),
        ];
    }
}
