<?php

namespace Tests\Feature;

use App\Actions\Children\UploadChildMedicalRecordAttachments;
use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\ChildMedicalRecordAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UploadChildMedicalRecordAttachmentsTest extends TestCase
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
        User $user,
        int $number = 1
    ): ChildMedicalRecordAttachment {
        return $record->attachments()->create([
            'uploaded_by' => $user->id,
            'original_name' => "file{$number}.pdf",
            'path' => "children/medical-records/{$record->child_id}/{$record->id}/file{$number}.pdf",
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ]);
    }

    public function test_owner_can_upload_medical_record_attachments(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $files = [
            UploadedFile::fake()->create('analysis.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->image('photo.jpg'),
        ];

        $attachments = app(UploadChildMedicalRecordAttachments::class)->execute(
            $child,
            $record,
            $owner,
            $files
        );

        $this->assertCount(2, $attachments);

        $this->assertDatabaseCount('child_medical_record_attachments', 2);

        foreach ($attachments as $attachment) {
            $this->assertTrue(
                Storage::disk('local')->exists($attachment->path)
            );

            $this->assertSame($owner->id, $attachment->uploaded_by);
        }
    }

    public function test_parent_can_upload_attachments(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $parent = User::factory()->create();

        $child->users()->attach($parent->id, [
            'role' => 'parent',
        ]);

        $attachments = app(UploadChildMedicalRecordAttachments::class)->execute(
            $child,
            $record,
            $parent,
            [
                UploadedFile::fake()->create(
                    'document.pdf',
                    100,
                    'application/pdf'
                ),
            ]
        );

        $this->assertCount(1, $attachments);
        $this->assertSame($parent->id, $attachments[0]->uploaded_by);
    }

    public function test_viewer_cannot_upload_attachments(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $viewer = User::factory()->create();

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $this->expectException(
            \Illuminate\Auth\Access\AuthorizationException::class
        );

        app(UploadChildMedicalRecordAttachments::class)->execute(
            $child,
            $record,
            $viewer,
            [
                UploadedFile::fake()->create(
                    'document.pdf',
                    100,
                    'application/pdf'
                ),
            ]
        );
    }

    public function test_unrelated_user_cannot_upload_attachments(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $unrelatedUser = User::factory()->create();

        $this->expectException(
            \Illuminate\Auth\Access\AuthorizationException::class
        );

        app(UploadChildMedicalRecordAttachments::class)->execute(
            $child,
            $record,
            $unrelatedUser,
            [
                UploadedFile::fake()->create(
                    'document.pdf',
                    100,
                    'application/pdf'
                ),
            ]
        );
    }

    public function test_invalid_file_type_is_rejected(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $this->expectException(ValidationException::class);

        app(UploadChildMedicalRecordAttachments::class)->execute(
            $child,
            $record,
            $owner,
            [
                UploadedFile::fake()->create(
                    'document.txt',
                    100,
                    'text/plain'
                ),
            ]
        );
    }

    public function test_file_larger_than_10_mb_is_rejected(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $this->expectException(ValidationException::class);

        app(UploadChildMedicalRecordAttachments::class)->execute(
            $child,
            $record,
            $owner,
            [
                UploadedFile::fake()->create(
                    'large.pdf',
                    10241,
                    'application/pdf'
                ),
            ]
        );
    }

    public function test_cannot_upload_more_than_five_attachments(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        for ($i = 1; $i <= 4; $i++) {
            $this->createAttachment($record, $owner, $i);
        }

        $this->expectException(ValidationException::class);

        app(UploadChildMedicalRecordAttachments::class)->execute(
            $child,
            $record,
            $owner,
            [
                UploadedFile::fake()->create(
                    'first.pdf',
                    100,
                    'application/pdf'
                ),
                UploadedFile::fake()->create(
                    'second.pdf',
                    100,
                    'application/pdf'
                ),
            ]
        );
    }

    public function test_record_from_another_child_cannot_receive_attachments(): void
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

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\HttpException::class
        );

        app(UploadChildMedicalRecordAttachments::class)->execute(
            $child,
            $anotherRecord,
            $owner,
            [
                UploadedFile::fake()->create(
                    'document.pdf',
                    100,
                    'application/pdf'
                ),
            ]
        );
    }

    public function test_empty_file_list_does_not_create_attachments(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachments = app(UploadChildMedicalRecordAttachments::class)->execute(
            $child,
            $record,
            $owner,
            []
        );

        $this->assertSame([], $attachments);

        $this->assertDatabaseCount('child_medical_record_attachments', 0);
    }
}
