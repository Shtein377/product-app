<?php

namespace Tests\Feature;

use App\Models\Child;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrowthMeasurementTest extends TestCase
{
    use RefreshDatabase;

    public function test_child_and_growth_measurement_are_related(): void
    {
        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
        ]);

        $measurement = $child->growthMeasurements()->create([
            'measured_at' => '2026-11-26',
            'height_cm' => 105.5,
            'weight_kg' => 18.25,
            'head_circumference_cm' => 51.0,
        ]);

        // Проверяем связь от ребёнка к измерению.
        $this->assertTrue(
            $child->growthMeasurements->contains($measurement)
        );

        // Проверяем обратную связь от измерения к ребёнку.
        $this->assertTrue(
            $measurement->child->is($child)
        );
    }

    public function test_soft_deleting_child_preserves_growth_measurements(): void
    {
        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
        ]);

        $measurement = $child->growthMeasurements()->create([
            'measured_at' => '2026-11-26',
            'height_cm' => 105.5,
            'weight_kg' => 18.25,
        ]);

        $child->delete();

        // Измерение должно остаться в базе.
        $this->assertDatabaseHas('growth_measurements', [
            'id' => $measurement->id,
            'child_id' => $child->id,
        ]);
    }
}
