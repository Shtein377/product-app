<?php

namespace Tests\Feature;

use App\Actions\Children\UploadChildVaccinationAttachments;
use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class UploadChildVaccinationAttachmentsTest extends TestCase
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
        ]);
    }

    public function test_owner_can_upload_attachments(): void
    {
        Storage::fake('local');

        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $files = [
            UploadedFile::fake()->image('certificate.jpg'),
            UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ];

        $attachments = app(UploadChildVaccinationAttachments::class)->execute(
            $child,
            $vaccination,
            $user,
            $files
        );

        $this->assertCount(2, $attachments);

        $this->assertDatabaseCount('child_vaccination_attachments', 2);

        foreach ($attachments as $attachment) {
            $this->assertTrue(
                Storage::disk('local')->exists($attachment->path),
                "Файл {$attachment->path} не найден в хранилище."
            );

            $this->assertDatabaseHas('child_vaccination_attachments', [
                'id' => $attachment->id,
                'child_vaccination_id' => $vaccination->id,
                'uploaded_by' => $user->id,
            ]);
        }
    }

    public function test_parent_can_upload_attachments(): void
    {
        Storage::fake('local');

        [$user, $child] = $this->createChild('parent');

        $vaccination = $this->createVaccination($child, $user);

        $attachments = app(UploadChildVaccinationAttachments::class)->execute(
            $child,
            $vaccination,
            $user,
            [
                UploadedFile::fake()->image('certificate.jpg'),
            ]
        );

        $this->assertCount(1, $attachments);

        $this->assertDatabaseHas('child_vaccination_attachments', [
            'child_vaccination_id' => $vaccination->id,
            'uploaded_by' => $user->id,
        ]);
    }

    public function test_viewer_cannot_upload_attachments(): void
    {
        Storage::fake('local');

        [$user, $child] = $this->createChild('viewer');

        $vaccination = $this->createVaccination($child, $user);

        $this->expectException(AuthorizationException::class);

        app(UploadChildVaccinationAttachments::class)->execute(
            $child,
            $vaccination,
            $user,
            [
                UploadedFile::fake()->image('certificate.jpg'),
            ]
        );
    }

    public function test_unrelated_user_cannot_upload_attachments(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();

        [$owner, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $owner);

        $this->expectException(AuthorizationException::class);

        app(UploadChildVaccinationAttachments::class)->execute(
            $child,
            $vaccination,
            $user,
            [
                UploadedFile::fake()->image('certificate.jpg'),
            ]
        );
    }

    public function test_invalid_file_type_is_rejected(): void
    {
        Storage::fake('local');

        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $this->expectException(ValidationException::class);

        app(UploadChildVaccinationAttachments::class)->execute(
            $child,
            $vaccination,
            $user,
            [
                UploadedFile::fake()->create(
                    'script.exe',
                    100,
                    'application/x-msdownload'
                ),
            ]
        );
    }

    public function test_file_larger_than_10_mb_is_rejected(): void
    {
        Storage::fake('local');

        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $this->expectException(ValidationException::class);

        app(UploadChildVaccinationAttachments::class)->execute(
            $child,
            $vaccination,
            $user,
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

        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        foreach (range(1, 4) as $number) {
            $vaccination->attachments()->create([
                'uploaded_by' => $user->id,
                'original_name' => "document{$number}.pdf",
                'path' => "children/vaccinations/{$child->id}/{$vaccination->id}/document{$number}.pdf",
                'mime_type' => 'application/pdf',
                'size' => 100,
            ]);
        }

        $this->expectException(ValidationException::class);

        app(UploadChildVaccinationAttachments::class)->execute(
            $child,
            $vaccination,
            $user,
            [
                UploadedFile::fake()->image('photo1.jpg'),
                UploadedFile::fake()->image('photo2.jpg'),
            ]
        );
    }

    public function test_vaccination_from_another_child_returns_404(): void
    {
        Storage::fake('local');

        [$user, $child] = $this->createChild();

        $otherChild = Child::create([
            'name' => 'Другой ребёнок',
            'birth_date' => '2023-05-10',
            'gender' => 'female',
        ]);

        $vaccination = $this->createVaccination($otherChild, $user);

        $this->expectException(HttpException::class);

        app(UploadChildVaccinationAttachments::class)->execute(
            $child,
            $vaccination,
            $user,
            [
                UploadedFile::fake()->image('certificate.jpg'),
            ]
        );
    }

    public function test_trashed_vaccination_returns_404(): void
    {
        Storage::fake('local');

        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $vaccination->delete();

        $this->expectException(HttpException::class);

        app(UploadChildVaccinationAttachments::class)->execute(
            $child,
            $vaccination,
            $user,
            [
                UploadedFile::fake()->image('certificate.jpg'),
            ]
        );
    }

    public function test_empty_file_list_does_not_create_attachments(): void
    {
        Storage::fake('local');

        [$user, $child] = $this->createChild();

        $vaccination = $this->createVaccination($child, $user);

        $attachments = app(UploadChildVaccinationAttachments::class)->execute(
            $child,
            $vaccination,
            $user,
            []
        );

        $this->assertSame([], $attachments);

        $this->assertDatabaseCount('child_vaccination_attachments', 0);
    }
}
