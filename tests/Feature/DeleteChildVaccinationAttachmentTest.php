<?php

namespace Tests\Feature;

use App\Actions\Children\DeleteChildVaccinationAttachment;
use App\Models\Child;
use App\Models\ChildVaccination;
use App\Models\ChildVaccinationAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DeleteChildVaccinationAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_owner_can_delete_vaccination_attachment(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        [$vaccination, $attachment, $path] = $this->createAttachment($child, $user);

        app(DeleteChildVaccinationAttachment::class)->execute(
            $child,
            $vaccination,
            $attachment,
            $user
        );

        $this->assertDatabaseMissing('child_vaccination_attachments', [
            'id' => $attachment->id,
        ]);

        $this->assertFalse(Storage::disk('local')->exists($path));
    }

    public function test_parent_can_delete_vaccination_attachment(): void
    {
        [$user, $child] = $this->createChildWithUser('parent');

        [$vaccination, $attachment] = $this->createAttachment($child, $user);

        app(DeleteChildVaccinationAttachment::class)->execute(
            $child,
            $vaccination,
            $attachment,
            $user
        );

        $this->assertDatabaseMissing('child_vaccination_attachments', [
            'id' => $attachment->id,
        ]);
    }

    public function test_viewer_cannot_delete_vaccination_attachment(): void
    {
        [$user, $child] = $this->createChildWithUser('viewer');

        [$vaccination, $attachment, $path] = $this->createAttachment($child, $user);

        try {
            app(DeleteChildVaccinationAttachment::class)->execute(
                $child,
                $vaccination,
                $attachment,
                $user
            );

            $this->fail('Viewer не должен иметь возможность удалять вложения.');
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('child_vaccination_attachments', [
                'id' => $attachment->id,
            ]);

            $this->assertTrue(Storage::disk('local')->exists($path));
        }
    }

    public function test_unrelated_user_cannot_delete_vaccination_attachment(): void
    {
        [$owner, $child] = $this->createChildWithUser('owner');

        $unrelatedUser = User::factory()->create();

        [$vaccination, $attachment, $path] = $this->createAttachment($child, $owner);

        try {
            app(DeleteChildVaccinationAttachment::class)->execute(
                $child,
                $vaccination,
                $attachment,
                $unrelatedUser
            );

            $this->fail('Посторонний пользователь не должен удалять вложения.');
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('child_vaccination_attachments', [
                'id' => $attachment->id,
            ]);

            $this->assertTrue(Storage::disk('local')->exists($path));
        }
    }

    public function test_cannot_delete_attachment_from_another_vaccination(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        $vaccination = $this->createVaccination($child, $user);
        $anotherVaccination = $this->createVaccination($child, $user);

        [$attachment, $path] = $this->createAttachmentForVaccination(
            $anotherVaccination,
            $user
        );

        try {
            app(DeleteChildVaccinationAttachment::class)->execute(
                $child,
                $vaccination,
                $attachment,
                $user
            );

            $this->fail('Нельзя удалять вложение другой прививки.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());

            $this->assertDatabaseHas('child_vaccination_attachments', [
                'id' => $attachment->id,
            ]);

            $this->assertTrue(Storage::disk('local')->exists($path));
        }
    }

    public function test_cannot_delete_attachment_from_trashed_vaccination(): void
    {
        [$user, $child] = $this->createChildWithUser('owner');

        $vaccination = $this->createVaccination($child, $user);

        [$attachment, $path] = $this->createAttachmentForVaccination(
            $vaccination,
            $user
        );

        $vaccination->delete();

        try {
            app(DeleteChildVaccinationAttachment::class)->execute(
                $child,
                $vaccination,
                $attachment,
                $user
            );

            $this->fail('Нельзя удалять вложение удалённой прививки.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());

            $this->assertDatabaseHas('child_vaccination_attachments', [
                'id' => $attachment->id,
            ]);

            $this->assertTrue(Storage::disk('local')->exists($path));
        }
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
