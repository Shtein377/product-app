<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ChildPhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_upload_child_photos(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $child = $this->createChildWithRole($owner, 'owner');

        $photos = [
            UploadedFile::fake()->image('first.jpg'),
            UploadedFile::fake()->image('second.jpg'),
        ];

        Livewire::actingAs($owner)
            ->test('pages::children.photos', ['child' => $child])
            ->set('photos', $photos)
            ->set('photoDetails.0.title', 'Первый день в садике')
            ->set('photoDetails.0.description', 'Начало нового этапа')
            ->set('photoDetails.0.location', 'Детский сад')
            ->set('photoDetails.0.taken_at', '2026-09-01')
            ->call('uploadPhotos')
            ->assertHasNoErrors()
            ->assertSet('photos', [])
            ->assertSet('photoDetails', []);

        $this->assertDatabaseCount('child_photos', 2);

        $photo = ChildPhoto::where('title', 'Первый день в садике')->firstOrFail();

        $this->assertSame($child->id, $photo->child_id);
        $this->assertSame($owner->id, $photo->created_by);
        $this->assertSame('Начало нового этапа', $photo->description);
        $this->assertSame('Детский сад', $photo->location);
        $this->assertSame('2026-09-01', $photo->taken_at->format('Y-m-d'));

        $this->assertTrue(Storage::disk('local')->exists($photo->path));
    }

    public function test_parent_can_upload_child_photos(): void
    {
        Storage::fake('local');

        $parent = User::factory()->create();
        $child = $this->createChildWithRole($parent, 'parent');

        $photo = UploadedFile::fake()->image('photo.jpg');

        Livewire::actingAs($parent)
            ->test('pages::children.photos', ['child' => $child])
            ->set('photos', [$photo])
            ->call('uploadPhotos')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('child_photos', 1);

        $savedPhoto = ChildPhoto::firstOrFail();

        $this->assertSame($parent->id, $savedPhoto->created_by);
        $this->assertTrue(Storage::disk('local')->exists($savedPhoto->path));
    }

    public function test_viewer_cannot_upload_child_photos(): void
    {
        Storage::fake('local');

        $viewer = User::factory()->create();
        $child = $this->createChildWithRole($viewer, 'viewer');

        Livewire::actingAs($viewer)
            ->test('pages::children.photos', ['child' => $child])
            ->set('photos', [
                UploadedFile::fake()->image('photo.jpg'),
            ])
            ->call('uploadPhotos')
            ->assertForbidden();

        $this->assertDatabaseCount('child_photos', 0);
        $this->assertSame(
            [],
            Storage::disk('local')->allFiles('children/photos')
        );
    }

    public function test_upload_requires_at_least_one_photo(): void
    {
        $owner = User::factory()->create();
        $child = $this->createChildWithRole($owner, 'owner');

        Livewire::actingAs($owner)
            ->test('pages::children.photos', ['child' => $child])
            ->call('uploadPhotos')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('child_photos', 0);
    }

    public function test_upload_rejects_more_than_ten_photos(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $child = $this->createChildWithRole($owner, 'owner');

        $photos = [];

        for ($i = 0; $i < 11; $i++) {
            $photos[] = UploadedFile::fake()->image("photo-{$i}.jpg");
        }

        Livewire::actingAs($owner)
            ->test('pages::children.photos', ['child' => $child])
            ->set('photos', $photos)
            ->call('uploadPhotos')
            ->assertHasErrors(['photos' => 'max']);

        $this->assertDatabaseCount('child_photos', 0);
        $this->assertSame(
            [],
            Storage::disk('local')->allFiles('children/photos')
        );
    }

    private function createChildWithRole(User $user, string $role): Child
    {
        $child = Child::create([
            'name' => 'Тестовый ребёнок',
            'birth_date' => '2024-05-10',
            'gender' => 'male',
        ]);

        $child->users()->attach($user->id, ['role' => $role]);

        return $child;
    }

    public function test_upload_rejects_photo_larger_than_ten_megabytes(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $child = $this->createChildWithRole($owner, 'owner');

        Livewire::actingAs($owner)
            ->test('pages::children.photos', ['child' => $child])
            ->set('photos', [
                UploadedFile::fake()->image('large.jpg')->size(10241),
            ])
            ->call('uploadPhotos')
            ->assertHasErrors(['photos.0' => 'max']);

        $this->assertDatabaseCount('child_photos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('children/photos'));
    }

    public function test_upload_rejects_unsupported_file_format(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $child = $this->createChildWithRole($owner, 'owner');

        Livewire::actingAs($owner)
            ->test('pages::children.photos', ['child' => $child])
            ->set('photos', [
                UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
            ])
            ->call('uploadPhotos')
            ->assertHasErrors(['photos.0']);

        $this->assertDatabaseCount('child_photos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('children/photos'));
    }

    public function test_upload_accepts_photo_of_ten_megabytes(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $child = $this->createChildWithRole($owner, 'owner');

        Livewire::actingAs($owner)
            ->test('pages::children.photos', ['child' => $child])
            ->set('photos', [
                UploadedFile::fake()->image('large.jpg')->size(10240),
            ])
            ->call('uploadPhotos')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('child_photos', 1);

        $photo = ChildPhoto::firstOrFail();

        $this->assertTrue(Storage::disk('local')->exists($photo->path));
    }

    public function test_upload_rejects_photo_details_that_are_too_long(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $child = $this->createChildWithRole($owner, 'owner');

        Livewire::actingAs($owner)
            ->test('pages::children.photos', ['child' => $child])
            ->set('photos', [
                UploadedFile::fake()->image('photo.jpg'),
            ])
            ->set('photoDetails.0.title', str_repeat('А', 101))
            ->set('photoDetails.0.description', str_repeat('Б', 301))
            ->set('photoDetails.0.location', str_repeat('В', 121))
            ->call('uploadPhotos')
            ->assertHasErrors([
                'photoDetails.0.title' => 'max',
                'photoDetails.0.description' => 'max',
                'photoDetails.0.location' => 'max',
            ]);

        $this->assertDatabaseCount('child_photos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('children/photos'));
    }

    public function test_upload_rejects_invalid_photo_date(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $child = $this->createChildWithRole($owner, 'owner');

        Livewire::actingAs($owner)
            ->test('pages::children.photos', ['child' => $child])
            ->set('photos', [
                UploadedFile::fake()->image('photo.jpg'),
            ])
            ->set('photoDetails.0.taken_at', 'неправильная дата')
            ->call('uploadPhotos')
            ->assertHasErrors(['photoDetails.0.taken_at' => 'date']);

        $this->assertDatabaseCount('child_photos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('children/photos'));
    }
}
