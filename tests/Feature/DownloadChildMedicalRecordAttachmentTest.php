<?php

namespace Tests\Feature;

use App\Actions\Children\DownloadChildMedicalRecordAttachment;
use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Models\ChildMedicalRecordAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;

class DownloadChildMedicalRecordAttachmentTest extends TestCase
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

    public function test_owner_can_download_attachment(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachment = $this->createAttachment($record, $owner);

        $response = app(DownloadChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $owner
        );

        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());

        $this->assertStringContainsString(
            'document.pdf',
            $response->headers->get('Content-Disposition')
        );
    }

    public function test_parent_can_download_attachment(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachment = $this->createAttachment($record, $owner);

        $parent = User::factory()->create();

        $child->users()->attach($parent->id, [
            'role' => 'parent',
        ]);

        $response = app(DownloadChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $parent
        );

        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_viewer_can_download_attachment(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachment = $this->createAttachment($record, $owner);

        $viewer = User::factory()->create();

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $response = app(DownloadChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $viewer
        );

        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_unrelated_user_cannot_download_attachment(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachment = $this->createAttachment($record, $owner);

        $unrelatedUser = User::factory()->create();

        $this->expectException(AuthorizationException::class);

        app(DownloadChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $unrelatedUser
        );
    }

    public function test_attachment_from_another_record_cannot_be_downloaded(): void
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

        $this->expectException(HttpException::class);

        app(DownloadChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $owner
        );
    }

    public function test_attachment_from_deleted_record_cannot_be_downloaded(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachment = $this->createAttachment($record, $owner);

        $record->delete();

        $this->expectException(HttpException::class);

        app(DownloadChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $owner
        );
    }

    public function test_missing_file_cannot_be_downloaded(): void
    {
        Storage::fake('local');

        [$owner, $child, $record] = $this->createChild();

        $attachment = $record->attachments()->create([
            'uploaded_by' => $owner->id,
            'original_name' => 'document.pdf',
            'path' => "children/medical-records/{$child->id}/{$record->id}/missing.pdf",
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ]);

        $this->expectException(HttpException::class);

        app(DownloadChildMedicalRecordAttachment::class)->execute(
            $child,
            $record,
            $attachment,
            $owner
        );
    }
}
