<?php

namespace Tests\Feature;

use Livewire\Livewire;
use App\Models\Child;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\GrowthMeasurement;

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

    public function test_soft_deleting_growth_measurement_preserves_record(): void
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

        $measurement->delete();

        // Запись должна остаться в базе.
        $this->assertSoftDeleted('growth_measurements', [
            'id' => $measurement->id,
        ]);

        // Обычный запрос не должен возвращать удалённое измерение.
        $this->assertDatabaseMissing('growth_measurements', [
            'id' => $measurement->id,
            'deleted_at' => null,
        ]);

        // Через withTrashed() запись должна оставаться доступной.
        $this->assertTrue(
            GrowthMeasurement::withTrashed()
                ->whereKey($measurement->id)
                ->exists()
        );
    }
    public function test_growth_measurement_saves_author_id(): void
    {
        $user = User::factory()->create();

        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
        ]);

        $child->users()->attach($user->id, [
            'role' => 'owner',
        ]);

        $this->actingAs($user);

        Livewire::test('pages::children.show', [
            'child' => $child,
        ])
            ->set('measuredAt', now()->toDateString())
            ->set('heightCm', '105.5')
            ->call('saveMeasurement')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('growth_measurements', [
            'child_id' => $child->id,
            'created_by' => $user->id,
            'height_cm' => 105.5,
        ]);

        $measurement = GrowthMeasurement::where('child_id', $child->id)
            ->where('created_by', $user->id)
            ->firstOrFail();

        $this->assertStringStartsWith(
            now()->toDateString(),
            (string) $measurement->getRawOriginal('measured_at')
        );
    }
    public function test_growth_measurement_access_depends_on_child_role(): void
    {
        $owner = User::factory()->create();
        $parent = User::factory()->create();
        $viewer = User::factory()->create();

        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
        ]);

        $child->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $child->users()->attach($parent->id, [
            'role' => 'parent',
        ]);

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $measurement = $child->growthMeasurements()->create([
            'measured_at' => '2026-11-26',
            'height_cm' => 105.5,
            'weight_kg' => 18.25,
        ]);

        // Владелец может всё.
        $this->assertTrue($owner->can('view', $measurement));
        $this->assertTrue($owner->can('update', $measurement));
        $this->assertTrue($owner->can('delete', $measurement));

        // Родитель может просматривать, редактировать и удалять измерения.
        $this->assertTrue($parent->can('view', $measurement));
        $this->assertTrue($parent->can('update', $measurement));
        $this->assertTrue($parent->can('delete', $measurement));

        // Наблюдатель может только просматривать.
        $this->assertTrue($viewer->can('view', $measurement));
        $this->assertFalse($viewer->can('update', $measurement));
        $this->assertFalse($viewer->can('delete', $measurement));

        // Родитель и наблюдатель не могут удалить профиль ребёнка.
        $this->assertFalse($parent->can('delete', $child));
        $this->assertFalse($viewer->can('delete', $child));

        // Добавлять измерения могут владелец и родитель.
        $this->assertTrue($owner->can('create', [GrowthMeasurement::class, $child]));
        $this->assertTrue($parent->can('create', [GrowthMeasurement::class, $child]));
        $this->assertFalse($viewer->can('create', [GrowthMeasurement::class, $child]));
    }
}
