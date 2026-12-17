<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\ChildVaccinationAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChildVaccinationAttachmentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_owner_can_open_pdf_attachment(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        [$vaccination, $attachment, $path] = $this->createAttachment(
            $child,
            $user,
            'application/pdf',
            'certificate.pdf'
        );

        $response = $this->actingAs($user)->get(
            $this->attachmentUrl($child, $vaccination, $attachment)
        );

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Content-Disposition');

        $this->assertStringContainsString(
            'inline',
            $response->headers->get('Content-Disposition')
        );

        $this->assertTrue(Storage::disk('local')->exists($path));
    }

    public function test_parent_can_open_image_attachment(): void
    {
        [$user, $child] = $this->createChildWithUser('parent');

        [$vaccination, $attachment] = $this->createAttachment(
            $child,
            $user,
            'image/jpeg',
            'photo.jpg'
        );

        $response = $this->actingAs($user)->get(
            $this->attachmentUrl($child, $vaccination, $attachment)
        );

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/jpeg');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_viewer_can_open_attachment(): void
    {
        [$user, $child] = $this->createChildWithUser('viewer');

        [$vaccination, $attachment] = $this->createAttachment(
            $child,
            $user
        );

        $response = $this->actingAs($user)->get(
            $this->attachmentUrl($child, $vaccination, $attachment)
        );

        $response->assertOk();
    }

    public function test_guest_cannot_open_attachment(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        [$vaccination, $attachment] = $this->createAttachment(
            $child,
            $user
        );

        $response = $this->get(
            $this->attachmentUrl($child, $vaccination, $attachment)
        );

        $response->assertRedirect(route('login'));
    }

    public function test_unrelated_user_cannot_open_attachment(): void
    {
        [$owner, $child] = $this->createChildWithUser('owner');

        $unrelatedUser = User::factory()->create();

        [$vaccination, $attachment] = $this->createAttachment(
            $child,
            $owner
        );

        $response = $this->actingAs($unrelatedUser)->get(
            $this->attachmentUrl($child, $vaccination, $attachment)
        );

        $response->assertForbidden();
    }

    public function test_cannot_open_attachment_from_another_vaccination(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        $vaccination = $this->createVaccination($child, $user);
        $anotherVaccination = $this->createVaccination($child, $user);

        [$attachment] = $this->createAttachmentForVaccination(
            $anotherVaccination,
            $user
        );

        $response = $this->actingAs($user)->get(
            $this->attachmentUrl($child, $vaccination, $attachment)
        );

        $response->assertNotFound();
    }

    public function test_cannot_open_attachment_from_trashed_vaccination(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        $vaccination = $this->createVaccination($child, $user);

        [$attachment] = $this->createAttachmentForVaccination(
            $vaccination,
            $user
        );

        $vaccination->delete();

        $response = $this->actingAs($user)->get(
            $this->attachmentUrl($child, $vaccination, $attachment)
        );

        $response->assertNotFound();
    }

    public function test_unsupported_mime_type_returns_404(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        [$vaccination, $attachment] = $this->createAttachment(
            $child,
            $user,
            'text/plain',
            'document.txt'
        );

        $response = $this->actingAs($user)->get(
            $this->attachmentUrl($child, $vaccination, $attachment)
        );

        $response->assertNotFound();
    }

    public function test_missing_file_returns_404(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        [$vaccination, $attachment] = $this->createAttachment(
            $child,
            $user
        );

        Storage::disk('local')->delete($attachment->path);

        $response = $this->actingAs($user)->get(
            $this->attachmentUrl($child, $vaccination, $attachment)
        );

        $response->assertNotFound();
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
        User $user,
        string $mimeType = 'application/pdf',
        string $filename = 'test.pdf'
    ): array {
        $vaccination = $this->createVaccination($child, $user);

        [$attachment, $path] = $this->createAttachmentForVaccination(
            $vaccination,
            $user,
            $mimeType,
            $filename
        );

        return [$vaccination, $attachment, $path];
    }

    private function createAttachmentForVaccination(
        ChildVaccination $vaccination,
        User $user,
        string $mimeType = 'application/pdf',
        string $filename = 'test.pdf'
    ): array {
        $path = "children/vaccinations/{$vaccination->child_id}/{$vaccination->id}/{$filename}";

        Storage::disk('local')->put($path, 'test file');

        $attachment = $vaccination->attachments()->create([
            'uploaded_by' => $user->id,
            'original_name' => $filename,
            'path' => $path,
            'mime_type' => $mimeType,
            'size' => 9,
        ]);

        return [$attachment, $path];
    }

    private function attachmentUrl(
        Child $child,
        ChildVaccination $vaccination,
        ChildVaccinationAttachment $attachment
    ): string {
        return route('children.health.vaccinations.attachments.show', [
            'child' => $child,
            'vaccination' => $vaccination,
            'attachment' => $attachment,
        ]);
    }
}
