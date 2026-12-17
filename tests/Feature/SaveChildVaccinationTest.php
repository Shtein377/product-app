<?php

namespace Tests\Feature;

use App\Actions\Children\SaveChildVaccination;
use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaveChildVaccinationTest extends TestCase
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

    public function test_owner_can_save_planned_vaccination(): void
    {
        [$user, $child] = $this->createChild('owner');

        $vaccination = app(SaveChildVaccination::class)->execute(
            $child,
            $user,
            $this->validData()
        );

        $this->assertInstanceOf(ChildVaccination::class, $vaccination);

        $this->assertDatabaseHas('child_vaccinations', [
            'id' => $vaccination->id,
            'child_id' => $child->id,
            'created_by' => $user->id,
            'vaccine_name' => 'АКДС',
            'status' => 'planned',
        ]);

        $this->assertEquals(
            now()->addDays(7)->toDateString(),
            $vaccination->planned_at->toDateString()
        );
    }

    public function test_parent_can_save_vaccination(): void
    {
        [$user, $child] = $this->createChild('parent');

        $vaccination = app(SaveChildVaccination::class)->execute(
            $child,
            $user,
            $this->validData()
        );

        $this->assertDatabaseHas('child_vaccinations', [
            'id' => $vaccination->id,
            'child_id' => $child->id,
            'created_by' => $user->id,
        ]);
    }

    public function test_viewer_cannot_save_vaccination(): void
    {
        [$user, $child] = $this->createChild('viewer');

        $this->expectException(AuthorizationException::class);

        app(SaveChildVaccination::class)->execute(
            $child,
            $user,
            $this->validData()
        );
    }

    public function test_unrelated_user_cannot_save_vaccination(): void
    {
        $user = User::factory()->create();

        [$owner, $child] = $this->createChild();

        $this->expectException(AuthorizationException::class);

        app(SaveChildVaccination::class)->execute(
            $child,
            $user,
            $this->validData()
        );
    }

    public function test_owner_can_save_completed_vaccination(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = app(SaveChildVaccination::class)->execute(
            $child,
            $user,
            $this->validData([
                'status' => 'completed',
                'planned_at' => now()->subDays(5)->toDateString(),
                'vaccinated_at' => now()->subDays(2)->toDateString(),
            ])
        );

        $this->assertDatabaseHas('child_vaccinations', [
            'id' => $vaccination->id,
            'child_id' => $child->id,
            'created_by' => $user->id,
            'status' => 'completed',
        ]);

        $this->assertEquals(
            now()->subDays(2)->toDateString(),
            $vaccination->vaccinated_at->toDateString()
        );
    }

    public function test_future_actual_vaccination_date_is_rejected(): void
    {
        [$user, $child] = $this->createChild();

        $this->expectException(ValidationException::class);

        app(SaveChildVaccination::class)->execute(
            $child,
            $user,
            $this->validData([
                'status' => 'completed',
                'planned_at' => null,
                'vaccinated_at' => now()->addDay()->toDateString(),
            ])
        );
    }

    public function test_past_planned_vaccination_date_is_allowed(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = app(SaveChildVaccination::class)->execute(
            $child,
            $user,
            $this->validData([
                'planned_at' => now()->subDays(10)->toDateString(),
            ])
        );

        $this->assertDatabaseHas('child_vaccinations', [
            'id' => $vaccination->id,
            'status' => 'planned',
        ]);
    }

    public function test_invalid_data_is_rejected(): void
    {
        [$user, $child] = $this->createChild();

        $this->expectException(ValidationException::class);

        app(SaveChildVaccination::class)->execute(
            $child,
            $user,
            $this->validData([
                'vaccine_name' => '',
            ])
        );
    }

    public function test_empty_optional_fields_are_saved_as_null(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = app(SaveChildVaccination::class)->execute(
            $child,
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
