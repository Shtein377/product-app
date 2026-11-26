<?php

namespace Tests\Feature;


use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChildAccessTest extends TestCase
{
     use RefreshDatabase;

     public function test_user_cannot_view_another_users_child(): void
     {
          // Создаём владельца профиля.
          $owner = User::factory()->create();

          // Создаём другого пользователя.
          $otherUser = User::factory()->create();

          // Создаём ребёнка.
          $child = Child::create([
               'name' => 'Алексей',
               'birth_date' => '2021-04-13',
               'gender' => 'male',
          ]);

          // Привязываем ребёнка только к владельцу.
          $child->users()->attach($owner->id, [
               'role' => 'owner',
          ]);

          // Пытаемся открыть профиль от имени другого пользователя.
          $this->actingAs($otherUser)
               ->get(route('children.show', $child))
               ->assertForbidden();
     }

     public function test_owner_can_view_own_child(): void
     {
          $owner = User::factory()->create();

          $child = Child::create([
               'name' => 'Алексей',
               'birth_date' => '2021-04-13',
               'gender' => 'male',
          ]);

          $child->users()->attach($owner->id, [
               'role' => 'owner',
          ]);

          $this->actingAs($owner)
               ->get(route('children.show', $child))
               ->assertOk();
     }

     public function test_parent_can_view_and_update_child_but_cannot_delete_it(): void
     {
          $owner = User::factory()->create();
          $parent = User::factory()->create();

          $child = Child::create([
               'name' => 'Алексей',
               'birth_date' => '2021-04-13',
               'gender' => 'male',
          ]);

          $child->users()->attach($owner->id, [
               'role' => 'owner',
          ]);

          $child->users()->attach($parent->id, [
               'role' => 'parent',
          ]);

          $this->actingAs($parent)
               ->get(route('children.show', $child))
               ->assertOk();

          $this->assertTrue(
               $parent->can('update', $child)
          );

          $this->assertFalse(
               $parent->can('delete', $child)
          );
     }

     public function test_viewer_can_view_child_but_cannot_update_or_delete_it(): void
     {
          $owner = User::factory()->create();
          $viewer = User::factory()->create();

          $child = Child::create([
               'name' => 'Алексей',
               'birth_date' => '2021-04-13',
               'gender' => 'male',
          ]);

          $child->users()->attach($owner->id, [
               'role' => 'owner',
          ]);

          $child->users()->attach($viewer->id, [
               'role' => 'viewer',
          ]);

          $this->actingAs($viewer)
               ->get(route('children.show', $child))
               ->assertOk();

          $this->assertFalse(
               $viewer->can('update', $child)
          );

          $this->assertFalse(
               $viewer->can('delete', $child)
          );
     }

     public function test_deleted_child_cannot_be_viewed(): void
     {
          $owner = User::factory()->create();

          $child = Child::create([
               'name' => 'Алексей',
               'birth_date' => '2021-04-13',
               'gender' => 'male',
          ]);

          $child->users()->attach($owner->id, [
               'role' => 'owner',
          ]);

          $child->delete();

          $this->actingAs($owner)
               ->get(route('children.show', $child))
               ->assertNotFound();
     }

     public function test_user_sees_all_accessible_children_but_not_other_users_children(): void
{
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    // Создаём трёх детей пользователя.
    $children = collect(['Алексей', 'Мария', 'Иван'])
        ->map(function (string $name) use ($user) {
            $child = Child::create([
                'name' => $name,
                'birth_date' => '2021-04-13',
                'gender' => 'male',
            ]);

            $child->users()->attach($user->id, [
                'role' => 'owner',
            ]);

            return $child;
        });

    // Создаём чужого ребёнка.
    $otherChild = Child::create([
        'name' => 'Пётр',
        'birth_date' => '2021-04-13',
        'gender' => 'male',
    ]);

    $otherChild->users()->attach($otherUser->id, [
        'role' => 'owner',
    ]);

    // Открываем список от имени пользователя.
    $response = $this->actingAs($user)
        ->get(route('children.index'));

    $response->assertOk();

    // Проверяем, что все три своих ребёнка отображаются.
    foreach ($children as $child) {
        $response->assertSee($child->name);
    }

    // Проверяем, что чужого ребёнка в списке нет.
    $response->assertDontSee($otherChild->name);
}
}
