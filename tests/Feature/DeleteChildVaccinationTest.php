<?php

namespace Tests\Feature;

use App\Actions\Children\DeleteChildVaccination;
use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteChildVaccinationTest extends TestCase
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
        User $user
    ): ChildVaccination {
        return $child->vaccinations()->create([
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
        ]);
    }

    public function test_owner_can_delete_vaccination(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        app(DeleteChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user
        );

        $this->assertSoftDeleted('child_vaccinations', [
            'id' => $vaccination->id,
        ]);

        $this->assertDatabaseHas('child_vaccinations', [
            'id' => $vaccination->id,
            'vaccine_name' => 'АКДС',
        ]);
    }

    public function test_parent_can_delete_vaccination(): void
    {
        [$user, $child] = $this->createChild('parent');

        $vaccination = $this->createVaccination($child, $user);

        app(DeleteChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user
        );

        $this->assertSoftDeleted('child_vaccinations', [
            'id' => $vaccination->id,
        ]);
    }

    public function test_viewer_cannot_delete_vaccination(): void
    {
        [$user, $child] = $this->createChild('viewer');

        $vaccination = $this->createVaccination($child, $user);

        $this->expectException(AuthorizationException::class);

        app(DeleteChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user
        );
    }

    public function test_unrelated_user_cannot_delete_vaccination(): void
    {
        $user = User::factory()->create();

        [$owner, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $owner);

        $this->expectException(AuthorizationException::class);

        app(DeleteChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user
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

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\HttpException::class
        );

        app(DeleteChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user
        );
    }

    public function test_already_deleted_vaccination_returns_404(): void
    {
        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $vaccination->delete();

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\HttpException::class
        );

        app(DeleteChildVaccination::class)->execute(
            $child,
            $vaccination,
            $user
        );
    }
}
