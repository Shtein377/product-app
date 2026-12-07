<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ChildAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_upload_child_avatar_when_creating_child(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();

        $this->actingAs($owner);

        Livewire::test('pages::children.create')
            ->set('name', 'Алексей')
            ->set('birth_date', '2021-04-13')
            ->set('gender', 'male')
            ->set('avatar', UploadedFile::fake()->image('avatar.jpg'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('children.index'));

        $child = Child::where('name', 'Алексей')->firstOrFail();

        $this->assertDatabaseHas('children', [
            'id' => $child->id,
            'avatar_path' => $child->avatar_path,
        ]);

        $this->assertNotNull($child->avatar_path);

        $this->assertTrue(
            Storage::disk('local')->exists($child->avatar_path)
        );
    }


    public function test_parent_can_replace_child_avatar_when_editing_child(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $parent = User::factory()->create();

        $oldPath = 'children/avatars/1/old-avatar.jpg';

        Storage::disk('local')->put($oldPath, 'old avatar');

        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
            'avatar_path' => $oldPath,
        ]);

        $child->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $child->users()->attach($parent->id, [
            'role' => 'parent',
        ]);

        $this->actingAs($parent);

        Livewire::test('pages::children.edit', ['child' => $child])
            ->set('avatar', UploadedFile::fake()->image('new-avatar.jpg'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('children.show', $child));

        $updatedChild = $child->fresh();

        $this->assertNotNull($updatedChild->avatar_path);
        $this->assertNotSame($oldPath, $updatedChild->avatar_path);

        $this->assertTrue(
            Storage::disk('local')->exists($updatedChild->avatar_path)
        );

        $this->assertFalse(
            Storage::disk('local')->exists($oldPath)
        );
    }


    public function test_viewer_cannot_replace_child_avatar(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $viewer = User::factory()->create();

        $oldPath = 'children/avatars/1/avatar.jpg';

        Storage::disk('local')->put($oldPath, 'old avatar');

        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
            'avatar_path' => $oldPath,
        ]);

        $child->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $this->actingAs($viewer);

        Livewire::test('pages::children.edit', ['child' => $child])
            ->assertForbidden();

        $this->assertSame(
            $oldPath,
            $child->fresh()->avatar_path
        );

        $this->assertTrue(
            Storage::disk('local')->exists($oldPath)
        );
    }

    public function test_viewer_can_view_child_avatar(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $viewer = User::factory()->create();

        $avatarPath = 'children/avatars/1/avatar.jpg';

        Storage::disk('local')->put($avatarPath, 'avatar content');

        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
            'avatar_path' => $avatarPath,
        ]);

        $child->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $child->users()->attach($viewer->id, [
            'role' => 'viewer',
        ]);

        $this->actingAs($viewer)
            ->get(route('children.avatar', $child))
            ->assertOk();
    }

    public function test_other_user_cannot_view_child_avatar(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $avatarPath = 'children/avatars/1/avatar.jpg';

        Storage::disk('local')->put($avatarPath, 'avatar content');

        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
            'avatar_path' => $avatarPath,
        ]);

        $child->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $this->actingAs($otherUser)
            ->get(route('children.avatar', $child))
            ->assertForbidden();
    }


    public function test_parent_can_remove_child_avatar(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $parent = User::factory()->create();

        $avatarPath = 'children/avatars/1/avatar.jpg';

        Storage::disk('local')->put($avatarPath, 'avatar content');

        $child = Child::create([
            'name' => 'Алексей',
            'birth_date' => '2021-04-13',
            'gender' => 'male',
            'avatar_path' => $avatarPath,
        ]);

        $child->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $child->users()->attach($parent->id, [
            'role' => 'parent',
        ]);

        $this->actingAs($parent);

        Livewire::test('pages::children.edit', ['child' => $child])
            ->set('removeAvatar', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('children.show', $child));

        $this->assertNull($child->fresh()->avatar_path);

        $this->assertFalse(
            Storage::disk('local')->exists($avatarPath)
        );
    }



    public function test_child_avatar_rejects_unsupported_file_format(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();

        $this->actingAs($owner);

        Livewire::test('pages::children.create')
            ->set('name', 'Алексей')
            ->set('birth_date', '2021-04-13')
            ->set('gender', 'male')
            ->set('avatar', UploadedFile::fake()->create(
                'document.pdf',
                100,
                'application/pdf'
            ))
            ->call('save')
            ->assertHasErrors(['avatar']);

        $this->assertDatabaseMissing('children', [
            'name' => 'Алексей',
        ]);
    }


    public function test_child_avatar_accepts_file_within_size_limit(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();

        $this->actingAs($owner);

        Livewire::test('pages::children.create')
            ->set('name', 'Алексей')
            ->set('birth_date', '2021-04-13')
            ->set('gender', 'male')
            ->set('avatar', UploadedFile::fake()->image('avatar.jpg')->size(10240))
            ->call('save')
            ->assertHasNoErrors();

        $child = Child::where('name', 'Алексей')->firstOrFail();

        $this->assertNotNull($child->avatar_path);
        $this->assertTrue(
            Storage::disk('local')->exists($child->avatar_path)
        );
    }


    public function test_child_avatar_rejects_file_over_size_limit(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();

        $this->actingAs($owner);

        Livewire::test('pages::children.create')
            ->set('name', 'Алексей')
            ->set('birth_date', '2021-04-13')
            ->set('gender', 'male')
            ->set('avatar', UploadedFile::fake()->image('avatar.jpg')->size(10241))
            ->call('save')
            ->assertHasErrors(['avatar']);

        $this->assertDatabaseMissing('children', [
            'name' => 'Алексей',
        ]);
    }
}
