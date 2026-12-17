<?php

namespace Tests\Feature;

use App\Actions\Children\DownloadChildVaccinationAttachment;
use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\ChildVaccinationAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DownloadChildVaccinationAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_owner_can_download_vaccination_attachment(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        [$vaccination, $attachment, $path] = $this->createAttachment($child, $user);

        $response = app(DownloadChildVaccinationAttachment::class)->execute(
            $child,
            $vaccination,
            $attachment,
            $user
        );

        $this->assertSame(
            $path,
            $attachment->path
        );

        $this->assertSame(
            'test.pdf',
            $response->getFile()->getFilename()
        );
    }

    public function test_parent_can_download_vaccination_attachment(): void
    {
        [$user, $child] = $this->createChildWithUser('parent');

        [$vaccination, $attachment] = $this->createAttachment($child, $user);

        $response = app(DownloadChildVaccinationAttachment::class)->execute(
            $child,
            $vaccination,
            $attachment,
            $user
        );

        $this->assertSame(
            'test.pdf',
            $response->getFile()->getFilename()
        );
    }

    public function test_viewer_can_download_vaccination_attachment(): void
    {
        [$user, $child] = $this->createChildWithUser('viewer');

        [$vaccination, $attachment] = $this->createAttachment($child, $user);

        $response = app(DownloadChildVaccinationAttachment::class)->execute(
            $child,
            $vaccination,
            $attachment,
            $user
        );

        $this->assertSame(
            'test.pdf',
            $response->getFile()->getFilename()
        );
    }

    public function test_unrelated_user_cannot_download_vaccination_attachment(): void
    {
        [$owner, $child] = $this->createChildWithUser('owner');

        $unrelatedUser = User::factory()->create();

        [$vaccination, $attachment] = $this->createAttachment($child, $owner);

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);

        app(DownloadChildVaccinationAttachment::class)->execute(
            $child,
            $vaccination,
            $attachment,
            $unrelatedUser
        );
    }

    public function test_cannot_download_attachment_from_another_vaccination(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        $vaccination = $this->createVaccination($child, $user);
        $anotherVaccination = $this->createVaccination($child, $user);

        [$attachment] = $this->createAttachmentForVaccination(
            $anotherVaccination,
            $user
        );

        try {
            app(DownloadChildVaccinationAttachment::class)->execute(
                $child,
                $vaccination,
                $attachment,
                $user
            );

            $this->fail('Нельзя скачивать вложение другой прививки.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }
    }

    public function test_cannot_download_attachment_from_trashed_vaccination(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        $vaccination = $this->createVaccination($child, $user);

        [$attachment] = $this->createAttachmentForVaccination(
            $vaccination,
            $user
        );

        $vaccination->delete();

        try {
            app(DownloadChildVaccinationAttachment::class)->execute(
                $child,
                $vaccination,
                $attachment,
                $user
            );

            $this->fail('Нельзя скачивать вложение удалённой прививки.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }
    }

    public function test_missing_file_returns_404(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        [$vaccination, $attachment] = $this->createAttachment($child, $user);

        Storage::disk('local')->delete($attachment->path);

        $this->expectException(HttpException::class);

        app(DownloadChildVaccinationAttachment::class)->execute(
            $child,
            $vaccination,
            $attachment,
            $user
        );
    }

    private function createChildWithUser(string $role): array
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
            'vaccine_name' => 'Тестовая вакцина',
            'status' => 'planned',
            'planned_at' => now()->toDateString(),
        ]);
    }

    private function createAttachment(
        Child $child,
        User $user
    ): array {
        $vaccination = $this->createVaccination($child, $user);

        [$attachment, $path] = $this->createAttachmentForVaccination(
            $vaccination,
            $user
        );

        return [$vaccination, $attachment, $path];
    }

    private function createAttachmentForVaccination(
        ChildVaccination $vaccination,
        User $user
    ): array {
        $path = "children/vaccinations/{$vaccination->child_id}/{$vaccination->id}/test.pdf";

        Storage::disk('local')->put($path, 'test file');

        $attachment = $vaccination->attachments()->create([
            'uploaded_by' => $user->id,
            'original_name' => 'test.pdf',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size' => 10,
        ]);

        return [$attachment, $path];
    }
}

