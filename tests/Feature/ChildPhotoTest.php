<?php

namespace Tests\Feature;

use Livewire\Livewire;
use App\Models\Child;
use App\Models\ChildPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChildPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_child_photo_page(): void
    {
        $owner = User::factory()->create();
        $child = $this->createChildWithRole($owner, 'owner');

        $this->actingAs($owner)
            ->get(route('children.photos', $child))
            ->assertOk();
    }

    public function test_parent_can_view_child_photo_page(): void
    {
        $parent = User::factory()->create();
        $child = $this->createChildWithRole($parent, 'parent');

        $this->actingAs($parent)
            ->get(route('children.photos', $child))
            ->assertOk();
    }

    public function test_viewer_can_view_child_photo_page(): void
    {
        $viewer = User::factory()->create();
        $child = $this->createChildWithRole($viewer, 'viewer');

        $this->actingAs($viewer)
            ->get(route('children.photos', $child))
            ->assertOk();
    }

    public function test_unrelated_user_cannot_view_child_photo_page(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $child = $this->createChildWithRole($owner, 'owner');

        $this->actingAs($otherUser)
            ->get(route('children.photos', $child))
            ->assertForbidden();
    }

    public function test_viewer_can_view_child_photo_file(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $viewer = User::factory()->create();

        $child = $this->createChildWithRole($owner, 'owner');

        $path = 'children/photos/' . $child->id . '/photo.jpg';

        Storage::disk('local')->put($path, 'photo content');

        $photo = ChildPhoto::create([
            'child_id' => $child->id,
            'path' => $path,
            'created_by' => $owner->id,
        ]);

        $this->actingAs($viewer);

        // Viewer должен иметь доступ к ребёнку.
        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $this->get(route('children.photos.image', [
            $child,
            $photo,
        ]))->assertOk();
    }

    public function test_unrelated_user_cannot_view_child_photo_file(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $child = $this->createChildWithRole($owner, 'owner');

        $path = 'children/photos/' . $child->id . '/photo.jpg';

        Storage::disk('local')->put($path, 'photo content');

        $photo = ChildPhoto::create([
            'child_id' => $child->id,
            'path' => $path,
            'created_by' => $owner->id,
        ]);

        $this->actingAs($otherUser)
            ->get(route('children.photos.image', [
                $child,
                $photo,
            ]))
            ->assertForbidden();
    }
    public function test_owner_can_delete_child_photo(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $child = $this->createChildWithRole($owner, 'owner');

        $path = 'children/photos/' . $child->id . '/photo.jpg';

        Storage::disk('local')->put($path, 'photo content');

        $photo = ChildPhoto::create([
            'child_id' => $child->id,
            'path' => $path,
            'created_by' => $owner->id,
        ]);

        Livewire::actingAs($owner)
            ->test('pages::children.photos', ['child' => $child])
            ->set('deletingPhotoId', $photo->id)
            ->call('deletePhoto');

        $this->assertSoftDeleted('child_photos', [
            'id' => $photo->id,
        ]);

        $this->assertTrue(
            Storage::disk('local')->exists($path)
        );
    }

    public function test_parent_can_delete_child_photo(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $parent = User::factory()->create();

        $child = $this->createChildWithRole($owner, 'owner');

        $child->users()->attach($parent->id, [
            'role' => 'parent',
        ]);

        $path = 'children/photos/' . $child->id . '/photo.jpg';

        Storage::disk('local')->put($path, 'photo content');

        $photo = ChildPhoto::create([
            'child_id' => $child->id,
            'path' => $path,
            'created_by' => $owner->id,
        ]);

        Livewire::actingAs($parent)
            ->test('pages::children.photos', ['child' => $child])
            ->set('deletingPhotoId', $photo->id)
            ->call('deletePhoto');

        $this->assertSoftDeleted('child_photos', [
            'id' => $photo->id,
        ]);

        $this->assertTrue(
            Storage::disk('local')->exists($path)
        );
    }

    public function test_viewer_cannot_delete_child_photo(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $viewer = User::factory()->create();

        $child = $this->createChildWithRole($owner, 'owner');

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $path = 'children/photos/' . $child->id . '/photo.jpg';

        Storage::disk('local')->put($path, 'photo content');

        $photo = ChildPhoto::create([
            'child_id' => $child->id,
            'path' => $path,
            'created_by' => $owner->id,
        ]);

        Livewire::actingAs($viewer)
            ->test('pages::children.photos', ['child' => $child])
            ->set('deletingPhotoId', $photo->id)
            ->call('deletePhoto')
            ->assertForbidden();

        $this->assertDatabaseHas('child_photos', [
            'id' => $photo->id,
            'deleted_at' => null,
        ]);

        $this->assertTrue(
            Storage::disk('local')->exists($path)
        );
    }

    public function test_user_cannot_delete_photo_of_another_child(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();

        $child = $this->createChildWithRole($owner, 'owner');

        $otherOwner = User::factory()->create();
        $otherChild = $this->createChildWithRole($otherOwner, 'owner');

        $path = 'children/photos/' . $otherChild->id . '/photo.jpg';

        Storage::disk('local')->put($path, 'photo content');

        $photo = ChildPhoto::create([
            'child_id' => $otherChild->id,
            'path' => $path,
            'created_by' => $otherOwner->id,
        ]);

        Livewire::actingAs($owner)
            ->test('pages::children.photos', ['child' => $child])
            ->set('deletingPhotoId', $photo->id)
            ->call('deletePhoto')
            ->assertStatus(404);

        $this->assertDatabaseHas('child_photos', [
            'id' => $photo->id,
            'deleted_at' => null,
        ]);

        $this->assertTrue(
            Storage::disk('local')->exists($path)
        );
    }
    private function createChildWithRole(
        User $user,
        string $role
    ): Child {
        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
        ]);

        $child->users()->attach($user->id, [
            'role' => $role,
        ]);

        return $child;
    }
}
