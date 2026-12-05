<?php

namespace App\Support;
use App\Models\Child;
class ChildAge
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

     public static function label(Child $child): string
    {
        $birthDate = $child->birth_date->copy()->startOfDay();
        $today = now()->startOfDay();

        $totalMonths =
            (($today->year - $birthDate->year) * 12)
            + ($today->month - $birthDate->month);

        // Проверяем, наступил ли очередной полный месяц.
        if ($birthDate->copy()->addMonthsNoOverflow($totalMonths)->greaterThan($today)) {
            $totalMonths--;
        }

        $totalMonths = max(0, $totalMonths);

        if ($totalMonths === 0) {
            return 'Меньше месяца';
        }

        if ($totalMonths < 12) {
            return $totalMonths . ' ' . self::plural(
                $totalMonths,
                ['месяц', 'месяца', 'месяцев']
            );
        }

        $years = intdiv($totalMonths, 12);
        $months = $totalMonths % 12;

        $label = $years . ' ' . self::plural(
            $years,
            ['год', 'года', 'лет']
        );

        if ($months > 0) {
            $label .= ' ' . $months . ' ' . self::plural(
                $months,
                ['месяц', 'месяца', 'месяцев']
            );
        }

        return $label;
    }

    private static function plural(int $number, array $forms): string
    {
        $number = abs($number) % 100;
        $lastDigit = $number % 10;

        if ($number > 10 && $number < 20) {
            return $forms[2];
        }

        if ($lastDigit > 1 && $lastDigit < 5) {
            return $forms[1];
        }

        if ($lastDigit === 1) {
            return $forms[0];
        }

        return $forms[2];
    }
}
