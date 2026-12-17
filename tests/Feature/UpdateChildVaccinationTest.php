<?php

namespace Tests\Feature;

use App\Actions\Children\UpdateChildVaccination;
use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UpdateChildVaccinationTest extends TestCase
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

        $child->users()->attach($user->id, [
            'role' => $role,
        ]);

        return [$user, $child];
    }

    private function createVaccination(
        Child $child,
        User $user,
        array $overrides = []
    ): ChildVaccination {
        return $child->vaccinations()->create(array_merge([
            'created_by' => $user->id,
            'vaccine_name' => 'АКДС',
            'disease' => 'Коклюш, дифтерия, столбняк',
            'status' => 'planned',
            'planned_at' => now()->addDays(7)->toDateString(),
            'vaccinated_at' => null,
            'dose' => '1-я доза',
            'batch_number' => 'ABC123',
            'manufacturer' => 'Производитель',
            'institution' => 'Детская поликлиника',
            'reaction' => null,
            'notes' => null,
        ], $overrides));
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'vaccine_name' => 'АКДС',
            'disease' => 'Коклюш, дифтерия, столбняк',
            'status' => 'planned',
            'planned_at' => now()->addDays(7)->toDateString(),
            'vaccinated_at' => null,
            'dose' => '1-я доза',
            'batch_number' => 'ABC123',
            'manufacturer' => 'Производитель',
            'institution' => 'Детская поликлиника',
            'reaction' => null,
            'notes' => null,
        ], $overrides);
    }

    public function test_owner_can_update_planned_vaccination(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $updated = app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData([
                'vaccine_name' => 'Обновлённая АКДС',
                'planned_at' => now()->addDays(14)->toDateString(),
            ])
        );

        $this->assertSame('Обновлённая АКДС', $updated->vaccine_name);

        $this->assertDatabaseHas('child_vaccinations', [
            'id' => $vaccination->id,
            'vaccine_name' => 'Обновлённая АКДС',
            'status' => 'planned',
        ]);
    }

    public function test_parent_can_update_vaccination(): void
    {
        [$user, $child] = $this->createChild('parent');

        $vaccination = $this->createVaccination($child, $user);

        $updated = app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData([
                'vaccine_name' => 'Обновлённая вакцина',
            ])
        );

        $this->assertSame('Обновлённая вакцина', $updated->vaccine_name);
    }

    public function test_viewer_cannot_update_vaccination(): void
    {
        [$user, $child] = $this->createChild('viewer');

        $vaccination = $this->createVaccination($child, $user);

        $this->expectException(AuthorizationException::class);

        app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData()
        );
    }

    public function test_unrelated_user_cannot_update_vaccination(): void
    {
        $user = User::factory()->create();

        [$owner, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $owner);

        $this->expectException(AuthorizationException::class);

        app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData()
        );
    }

    public function test_vaccination_from_another_child_returns_404(): void
    {
        [$user, $child] = $this->createChild();

        $otherChild = Child::create([
            'name' => 'Другой ребёнок',
            'birth_date' => '2023-05-10',
            'gender' => 'female',
        ]);

        $vaccination = $this->createVaccination($otherChild, $user);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData()
        );
    }

    public function test_trashed_vaccination_returns_404(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $vaccination->delete();

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData()
        );
    }

    public function test_owner_can_mark_planned_vaccination_as_completed(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $updated = app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData([
                'status' => 'completed',
                'planned_at' => now()->subDays(5)->toDateString(),
                'vaccinated_at' => now()->subDays(2)->toDateString(),
            ])
        );

        $this->assertSame('completed', $updated->status);

        $this->assertNotNull($updated->vaccinated_at);
    }

    public function test_owner_can_change_completed_vaccination_to_planned(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user, [
            'status' => 'completed',
            'planned_at' => null,
            'vaccinated_at' => now()->subDays(2)->toDateString(),
        ]);

        $updated = app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData([
                'status' => 'planned',
                'planned_at' => now()->addDays(10)->toDateString(),
                'vaccinated_at' => null,
            ])
        );

        $this->assertSame('planned', $updated->status);

        $this->assertNull($updated->vaccinated_at);
    }

    public function test_future_actual_vaccination_date_is_rejected(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $this->expectException(ValidationException::class);

        app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData([
                'status' => 'completed',
                'planned_at' => null,
                'vaccinated_at' => now()->addDay()->toDateString(),
            ])
        );
    }

    public function test_invalid_data_is_rejected(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $this->expectException(ValidationException::class);

        app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData([
                'vaccine_name' => '',
            ])
        );
    }

    public function test_empty_optional_fields_are_saved_as_null(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        app(UpdateChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user,
            $this->validData([
                'disease' => ' ',
                'dose' => ' ',
                'batch_number' => ' ',
                'manufacturer' => ' ',
                'institution' => ' ',
                'reaction' => ' ',
                'notes' => ' ',
            ])
        );

        $this->assertDatabaseHas('child_vaccinations', [
            'id' => $vaccination->id,
            'disease' => null,
            'dose' => null,
            'batch_number' => null,
            'manufacturer' => null,
            'institution' => null,
            'reaction' => null,
            'notes' => null,
        ]);
    }
}
