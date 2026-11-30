<?php

namespace App\Policies;

use App\Models\GrowthMeasurement;
use App\Models\User;
use App\Models\Child;

class GrowthMeasurementPolicy
{
    /**
     * Просмотр измерения.
     */
    public function view(User $user, GrowthMeasurement $growthMeasurement): bool
    {
        return $user->can('view', $growthMeasurement->child);
    }

    /**
     * Добавление измерения.
     */
    public function create(User $user, Child $child): bool
    {
        return $user->can('update', $child);
    }

    /**
     * Редактирование измерения.
     */
    public function update(User $user, GrowthMeasurement $growthMeasurement): bool
    {
        return $user->can('update', $growthMeasurement->child);
    }

    /**
     * Удаление измерения.
     */
    public function delete(User $user, GrowthMeasurement $growthMeasurement): bool
    {
        return $user->can('delete', $growthMeasurement->child);
    }
}
