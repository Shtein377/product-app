<?php

namespace Tests\Feature;

use App\Actions\Children\DeleteChildMedicalRecordAttachment;
use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\ChildMedicalRecordAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteChildMedicalRecordAttachmentTest extends TestCase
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

        $record = $child->medicalRecords()->create([
            'created_by' => $owner->id,
            'type' => 'disease',
            'title' => 'ОРВИ',
            'occurred_at' => now()->subDay()->toDateString(),
        ]);

        return [$owner, $child, $record];
    }

    private function createAttachment(
        ChildMedicalRecord $record,
        User $user
    ): ChildMedicalRecordAttachment {
        $path = "children/medical-records/{$record->child_id}/{$record->id}/document.pdf";

        Storage::disk('local')->put($path, 'test file content');

        return $record->attachments()->create([
            'uploaded_by' => $user->id,
            'original_name' => 'document.pdf',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ]);
    }

    public function test_owner_can_delete_attachment(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachment = $this->createAttachment($record, $owner);

        $this->assertTrue(
            Storage::disk('local')->exists($attachment->path)
        );

        app(DeleteChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $owner
        );

        $this->assertDatabaseMissing('child_medical_record_attachments', [
            'id' => $attachment->id,
        ]);

        $this->assertFalse(
            Storage::disk('local')->exists($attachment->path)
        );

        // Медицинская запись должна остаться.
        $this->assertDatabaseHas('child_medical_records', [
            'id' => $record->id,
            'deleted_at' => null,
        ]);
    }

    public function test_parent_can_delete_attachment(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachment = $this->createAttachment($record, $owner);

        $parent = User::factory()->create();

        $child->users()->attach($parent->id, [
            'role' => 'parent',
        ]);

        app(DeleteChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $parent
        );

        $this->assertDatabaseMissing('child_medical_record_attachments', [
            'id' => $attachment->id,
        ]);
    }

    public function test_viewer_cannot_delete_attachment(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachment = $this->createAttachment($record, $owner);

        $viewer = User::factory()->create();

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $this->expectException(
            \Illuminate\Auth\Access\AuthorizationException::class
        );

        app(DeleteChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $viewer
        );
    }

    public function test_unrelated_user_cannot_delete_attachment(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachment = $this->createAttachment($record, $owner);

        $unrelatedUser = User::factory()->create();

        $this->expectException(
            \Illuminate\Auth\Access\AuthorizationException::class
        );

        app(DeleteChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $unrelatedUser
        );
    }

    public function test_attachment_from_another_record_cannot_be_deleted(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $anotherRecord = $child->medicalRecords()->create([
            'created_by' => $owner->id,
            'type' => 'other',
            'title' => 'Другая запись',
            'occurred_at' => now()->subDay()->toDateString(),
        ]);

        $attachment = $this->createAttachment($anotherRecord, $owner);

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\HttpException::class
        );

        app(DeleteChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $owner
        );
    }

    public function test_attachment_from_another_child_cannot_be_deleted(): void
    {
        Storage::fake('local');

        [$owner, $child] = $this->createChild();

        $anotherChild = Child::create([
            'name' => 'Другой ребёнок',
            'birth_date' => '2023-05-10',
            'gender' => 'female',
        ]);

        $anotherChild->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $anotherRecord = $anotherChild->medicalRecords()->create([
            'created_by' => $owner->id,
            'type' => 'other',
            'title' => 'Другая запись',
            'occurred_at' => now()->subDay()->toDateString(),
        ]);

        $attachment = $this->createAttachment($anotherRecord, $owner);

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\HttpException::class
        );

        app(DeleteChildMedicalRecordAttachment::class)->execute(
            $child,
            $anotherRecord,
            $attachment,
            $owner
        );
    }
}
