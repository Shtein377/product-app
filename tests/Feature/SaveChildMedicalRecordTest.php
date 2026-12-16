<?php

namespace Tests\Feature;

use App\Actions\Children\SaveChildMedicalRecord;
use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaveChildMedicalRecordTest extends TestCase
{
    use RefreshDatabase;

    private function createChild(): array
    {
        $owner = User::factory()->create();

        $child = Child::create([
            'name' => 'Тестовый ребёнок',
            'birth_date' => '2024-01-15',
            'gender' => 'male',
        ]);

        $child->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        return [$owner, $child];
    }

    public function test_owner_can_save_medical_record(): void
    {
        [$owner, $child] = $this->createChild();

        $record = app(SaveChildMedicalRecord::class)->execute(
            $child,
            $owner,
            [
                'type' => 'disease',
                'title' => 'ОРВИ',
                'occurred_at' => now()->toDateString(),
                'diagnosis' => 'Острая респираторная вирусная инфекция',
                'specialist' => 'Педиатр',
                'institution' => 'Детская поликлиника',
                'notes' => 'Назначено лечение.',
            ]
        );

        $this->assertInstanceOf(ChildMedicalRecord::class, $record);

        $this->assertDatabaseHas('child_medical_records', [
            'id' => $record->id,
            'child_id' => $child->id,
            'created_by' => $owner->id,
            'type' => 'disease',
            'title' => 'ОРВИ',
        ]);

        $this->assertEquals(
            now()->toDateString(),
            $record->occurred_at->toDateString()
        );
    }

    public function test_parent_can_save_medical_record(): void
    {
        [$owner, $child] = $this->createChild();

        $parent = User::factory()->create();

        $child->users()->attach($parent->id, [
            'role' => 'parent',
        ]);

        $record = app(SaveChildMedicalRecord::class)->execute(
            $child,
            $parent,
            [
                'type' => 'doctor_visit',
                'title' => 'Плановый осмотр',
                'occurred_at' => now()->toDateString(),
            ]
        );

        $this->assertDatabaseHas('child_medical_records', [
            'id' => $record->id,
            'created_by' => $parent->id,
        ]);
    }

    public function test_viewer_cannot_save_medical_record(): void
    {
        [$owner, $child] = $this->createChild();

        $viewer = User::factory()->create();

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);

        app(SaveChildMedicalRecord::class)->execute(
            $child,
            $viewer,
            [
                'type' => 'other',
                'title' => 'Запись',
                'occurred_at' => now()->toDateString(),
            ]
        );
    }

    public function test_unrelated_user_cannot_save_medical_record(): void
    {
        [$owner, $child] = $this->createChild();

        $unrelatedUser = User::factory()->create();

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);

        app(SaveChildMedicalRecord::class)->execute(
            $child,
            $unrelatedUser,
            [
                'type' => 'other',
                'title' => 'Запись',
                'occurred_at' => now()->toDateString(),
            ]
        );
    }

    public function test_future_date_is_rejected(): void
    {
        [$owner, $child] = $this->createChild();

        $this->expectException(ValidationException::class);

        app(SaveChildMedicalRecord::class)->execute(
            $child,
            $owner,
            [
                'type' => 'examination',
                'title' => 'Обследование',
                'occurred_at' => now()->addDay()->toDateString(),
            ]
        );
    }

    public function test_invalid_data_is_rejected(): void
    {
        [$owner, $child] = $this->createChild();

        $this->expectException(ValidationException::class);

        app(SaveChildMedicalRecord::class)->execute(
            $child,
            $owner,
            [
                'type' => 'invalid_type',
                'title' => '',
                'occurred_at' => now()->toDateString(),
            ]
        );
    }

    public function test_optional_empty_fields_are_saved_as_null(): void
    {
        [$owner, $child] = $this->createChild();

        $record = app(SaveChildMedicalRecord::class)->execute(
            $child,
            $owner,
            [
                'type' => 'other',
                'title' => 'Дополнительная запись',
                'occurred_at' => now()->toDateString(),
                'diagnosis' => '   ',
                'specialist' => '',
                'institution' => '',
                'notes' => '',
            ]
        );

        $this->assertNull($record->diagnosis);
        $this->assertNull($record->specialist);
        $this->assertNull($record->institution);
        $this->assertNull($record->notes);
    }
}
