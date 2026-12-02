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

        Livewire::test('pages::children.growth', [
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


    public function test_owner_can_edit_growth_measurement(): void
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

        $measurement = $child->growthMeasurements()->create([
            'measured_at' => '2026-11-26',
            'height_cm' => 105.5,
            'weight_kg' => 18.25,
            'notes' => 'Первоначальное измерение',
        ]);

        $this->actingAs($user);

        Livewire::test('pages::children.growth', [
            'child' => $child,
        ])
            ->call('openEditMeasurement', $measurement->id)
            ->assertSet('showEditModal', true)
            ->assertSet('editingMeasurementId', $measurement->id)
            ->set('editMeasuredAt', '2026-11-30')
            ->set('editHeightCm', '110.5')
            ->set('editWeightKg', '19.50')
            ->set('editMeasurementNotes', 'Измерение обновлено')
            ->call('updateMeasurement')
            ->assertHasNoErrors()
            ->assertSet('showEditModal', false);

        $updatedMeasurement = GrowthMeasurement::findOrFail($measurement->id);

        $this->assertSame(
            '2026-11-30',
            substr((string) $updatedMeasurement->getRawOriginal('measured_at'), 0, 10)
        );

        $this->assertEquals(110.5, $updatedMeasurement->height_cm);

        $this->assertEquals(19.50, $updatedMeasurement->weight_kg);

        $this->assertSame(
            'Измерение обновлено',
            $updatedMeasurement->notes
        );
    }

    public function test_viewer_cannot_edit_growth_measurement(): void
    {
        $viewer = User::factory()->create();

        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
        ]);

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $measurement = $child->growthMeasurements()->create([
            'measured_at' => '2026-11-26',
            'height_cm' => 105.5,
            'weight_kg' => 18.25,
        ]);

        $this->actingAs($viewer);

        Livewire::test('pages::children.growth', [
            'child' => $child,
        ])
            ->call('openEditMeasurement', $measurement->id)
            ->assertForbidden();
    }

    public function test_user_cannot_edit_another_child_measurement(): void
    {
        $user = User::factory()->create();

        // Первый ребёнок — пользователь является владельцем.
        $ownChild = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
        ]);

        $ownChild->users()->attach($user->id, [
            'role' => 'owner',
        ]);

        // Второй ребёнок — пользователь не имеет к нему доступа.
        $otherChild = Child::create([
            'name' => 'Михаил',
            'birth_date' => '2020-08-15',
            'gender' => 'male',
        ]);

        $foreignMeasurement = $otherChild->growthMeasurements()->create([
            'measured_at' => '2026-11-26',
            'height_cm' => 105.5,
            'weight_kg' => 18.25,
        ]);

        $this->actingAs($user);

        Livewire::test('pages::children.growth', [
            'child' => $ownChild,
        ])
            ->call('openEditMeasurement', $foreignMeasurement->id)
            ->assertStatus(404);

        // Чужое измерение не должно измениться.
        $this->assertDatabaseHas('growth_measurements', [
            'id' => $foreignMeasurement->id,
            'child_id' => $otherChild->id,
            'height_cm' => 105.5,
            'weight_kg' => 18.25,
        ]);
    }

    public function test_owner_can_delete_growth_measurement(): void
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

        $measurement = $child->growthMeasurements()->create([
            'measured_at' => '2026-11-26',
            'height_cm' => 105.5,
            'weight_kg' => 18.25,
        ]);

        $this->actingAs($user);

        Livewire::test('pages::children.growth', [
            'child' => $child,
        ])
            ->call('confirmDeleteMeasurement', $measurement->id)
            ->assertSet('showDeleteModal', true)
            ->assertSet('deletingMeasurementId', $measurement->id)
            ->call('deleteMeasurement')
            ->assertSet('showDeleteModal', false)
            ->assertSet('showSuccessModal', true)
            ->assertSet('successTitle', 'Измерение удалено!');

        $this->assertSoftDeleted('growth_measurements', [
            'id' => $measurement->id,
        ]);

        $this->assertTrue(
            GrowthMeasurement::withTrashed()
                ->whereKey($measurement->id)
                ->exists()
        );
    }

    public function test_viewer_cannot_delete_growth_measurement(): void
    {
        $viewer = User::factory()->create();

        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
        ]);

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $measurement = $child->growthMeasurements()->create([
            'measured_at' => '2026-11-26',
            'height_cm' => 105.5,
            'weight_kg' => 18.25,
        ]);

        $this->actingAs($viewer);

        Livewire::test('pages::children.growth', [
            'child' => $child,
        ])
            ->call('confirmDeleteMeasurement', $measurement->id)
            ->assertForbidden();

        $this->assertDatabaseHas('growth_measurements', [
            'id' => $measurement->id,
            'deleted_at' => null,
        ]);
    }

    public function test_height_chart_data_contains_measurements_in_chronological_order(): void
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

        $child->growthMeasurements()->create([
            'measured_at' => '2026-11-26',
            'height_cm' => 105.5,
        ]);

        $child->growthMeasurements()->create([
            'measured_at' => '2026-10-26',
            'height_cm' => 103.0,
        ]);

        // Измерение без роста не должно попасть в график.
        $child->growthMeasurements()->create([
            'measured_at' => '2026-12-01',
            'weight_kg' => 19.5,
        ]);

        $this->actingAs($user);

        Livewire::test('pages::children.growth', [
            'child' => $child,
        ])
            ->assertSet('heightChartData', [
                'labels' => ['26.10.2026', '26.11.2026'],
                'values' => [103.0, 105.5],
            ]);
    }
}
