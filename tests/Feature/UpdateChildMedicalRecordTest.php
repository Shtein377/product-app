<?php

namespace Tests\Feature;

use App\Actions\Children\UpdateChildMedicalRecord;
use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UpdateChildMedicalRecordTest extends TestCase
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

    private function createRecord(
        Child $child,
        User $creator
    ): ChildMedicalRecord {
        return $child->medicalRecords()->create([
            'created_by' => $creator->id,
            'type' => 'disease',
            'title' => 'Старая запись',
            'occurred_at' => now()->subDay()->toDateString(),
            'diagnosis' => 'Старый диагноз',
        ]);
    }

    public function test_owner_can_update_medical_record(): void
    {
        [$owner, $child] = $this->createChild();

        $record = $this->createRecord($child, $owner);

        $updated = app(UpdateChildMedicalRecord::class)->execute(
            $child,
            $record,
            $owner,
            [
                'type' => 'examination',
                'title' => 'Обследование',
                'occurred_at' => now()->toDateString(),
                'diagnosis' => 'Результаты обследования',
                'specialist' => 'Педиатр',
                'institution' => 'Детская поликлиника',
                'notes' => 'Повторный осмотр не требуется.',
            ]
        );

        $this->assertSame('Обследование', $updated->title);
        $this->assertSame('examination', $updated->type);
        $this->assertSame(
            now()->toDateString(),
            $updated->occurred_at->toDateString()
        );

        $this->assertDatabaseHas('child_medical_records', [
            'id' => $record->id,
            'title' => 'Обследование',
            'created_by' => $owner->id,
        ]);
    }

    public function test_parent_can_update_medical_record(): void
    {
        [$owner, $child] = $this->createChild();

        $record = $this->createRecord($child, $owner);

        $parent = User::factory()->create();

        $child->users()->attach($parent->id, [
            'role' => 'parent',
        ]);

        $updated = app(UpdateChildMedicalRecord::class)->execute(
            $child,
            $record,
            $parent,
            [
                'type' => 'doctor_visit',
                'title' => 'Приём врача',
                'occurred_at' => now()->toDateString(),
            ]
        );

        $this->assertSame('Приём врача', $updated->title);

        // Автор записи не должен меняться.
        $this->assertSame($owner->id, $updated->created_by);
    }

    public function test_viewer_cannot_update_medical_record(): void
    {
        [$owner, $child] = $this->createChild();

        $record = $this->createRecord($child, $owner);

        $viewer = User::factory()->create();

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $this->expectException(
            \Illuminate\Auth\Access\AuthorizationException::class
        );

        app(UpdateChildMedicalRecord::class)->execute(
            $child,
            $record,
            $viewer,
            [
                'type' => 'other',
                'title' => 'Изменённая запись',
                'occurred_at' => now()->toDateString(),
            ]
        );
    }

    public function test_unrelated_user_cannot_update_medical_record(): void
    {
        [$owner, $child] = $this->createChild();

        $record = $this->createRecord($child, $owner);

        $unrelatedUser = User::factory()->create();

        $this->expectException(
            \Illuminate\Auth\Access\AuthorizationException::class
        );

        app(UpdateChildMedicalRecord::class)->execute(
            $child,
            $record,
            $unrelatedUser,
            [
                'type' => 'other',
                'title' => 'Изменённая запись',
                'occurred_at' => now()->toDateString(),
            ]
        );
    }

    public function test_future_date_is_rejected(): void
    {
        [$owner, $child] = $this->createChild();

        $record = $this->createRecord($child, $owner);

        $this->expectException(ValidationException::class);

        app(UpdateChildMedicalRecord::class)->execute(
            $child,
            $record,
            $owner,
            [
                'type' => 'examination',
                'title' => 'Обследование',
                'occurred_at' => now()->addDay()->toDateString(),
            ]
        );
    }

    public function test_record_from_another_child_cannot_be_updated(): void
    {
        [$owner, $child] = $this->createChild();

        $anotherChild = Child::create([
            'name' => 'Другой ребёнок',
            'birth_date' => '2023-05-10',
            'gender' => 'female',
        ]);

        $anotherChild->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $record = $this->createRecord($anotherChild, $owner);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(UpdateChildMedicalRecord::class)->execute(
            $child,
            $record,
            $owner,
            [
                'type' => 'other',
                'title' => 'Изменённая запись',
                'occurred_at' => now()->toDateString(),
            ]
        );
    }

    public function test_soft_deleted_record_cannot_be_updated(): void
    {
        [$owner, $child] = $this->createChild();

        $record = $this->createRecord($child, $owner);

        $record->delete();

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(UpdateChildMedicalRecord::class)->execute(
            $child,
            $record,
            $owner,
            [
                'type' => 'other',
                'title' => 'Изменённая запись',
                'occurred_at' => now()->toDateString(),
            ]
        );
    }
}
