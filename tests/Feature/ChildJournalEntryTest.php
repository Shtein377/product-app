<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildJournalPhoto;
use App\Models\ChildJournalEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ChildJournalEntryTest extends TestCase
{
    use RefreshDatabase;

    private function createChildWithRole(string $role): array
    {
        $user = User::factory()->create();

        $child = Child::create([
            'name' => 'Тестовый ребёнок',
            'birth_date' => '2024-05-10',
            'gender' => 'male',
        ]);

        $child->users()->attach($user->id, [
            'role' => $role,
        ]);

        return [$user, $child];
    }

    private function createEntry(
        Child $child,
        User $user,
        string $type,
        string $title,
        string $date = '2026-12-01',
    ): ChildJournalEntry {
        return ChildJournalEntry::create([
            'child_id' => $child->id,
            'type' => $type,
            'title' => $title,
            'content' => 'Описание тестовой записи.',
            'occurred_at' => $date,
            'created_by' => $user->id,
        ]);
    }

    public function test_owner_can_view_child_journal(): void
    {
        [$user, $child] = $this->createChildWithRole('owner');

        $this->createEntry($child, $user, 'achievement', 'Первое достижение');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->assertSee('События и наблюдения')
            ->assertSee('Первое достижение');
    }

    public function test_parent_can_view_child_journal(): void
    {
        [$user, $child] = $this->createChildWithRole('parent');

        $this->createEntry($child, $user, 'event', 'Семейная прогулка');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->assertSee('События и наблюдения')
            ->assertSee('Семейная прогулка');
    }

    public function test_viewer_can_view_child_journal(): void
    {
        [$user, $child] = $this->createChildWithRole('viewer');

        $this->createEntry($child, $user, 'observation', 'Новое наблюдение');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->assertSee('События и наблюдения')
            ->assertSee('Новое наблюдение');
    }

    public function test_unrelated_user_cannot_view_child_journal(): void
    {
        [, $child] = $this->createChildWithRole('owner');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('children.journal', $child))
            ->assertForbidden();
    }

    public function test_journal_displays_all_four_entry_types(): void
    {
        [$user, $child] = $this->createChildWithRole('owner');

        $this->createEntry($child, $user, 'achievement', 'Достижение');
        $this->createEntry($child, $user, 'event', 'Событие');
        $this->createEntry($child, $user, 'observation', 'Наблюдение');
        $this->createEntry($child, $user, 'note', 'Заметка');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->assertSee('Достижение')
            ->assertSee('Событие')
            ->assertSee('Наблюдение')
            ->assertSee('Заметка');
    }

    public function test_journal_can_be_filtered_by_entry_type(): void
    {
        [$user, $child] = $this->createChildWithRole('owner');

        $this->createEntry($child, $user, 'achievement', 'Первое достижение');
        $this->createEntry($child, $user, 'event', 'Важное событие');
        $this->createEntry($child, $user, 'note', 'Личная заметка');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->set('typeFilter', 'achievement')
            ->assertSee('Первое достижение')
            ->assertDontSee('Важное событие')
            ->assertDontSee('Личная заметка');
    }

    public function test_invalid_type_filter_is_reset_to_all(): void
    {
        [$user, $child] = $this->createChildWithRole('owner');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->set('typeFilter', 'invalid')
            ->assertSet('typeFilter', 'all');
    }

    public function test_journal_entries_are_displayed_newest_first(): void
    {
        [$user, $child] = $this->createChildWithRole('owner');

        $this->createEntry($child, $user, 'event', 'Старое событие', '2026-01-10');
        $this->createEntry($child, $user, 'event', 'Новое событие', '2026-12-01');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->assertSeeInOrder(['Новое событие', 'Старое событие']);
    }

    public function test_soft_deleted_entries_are_not_displayed(): void
    {
        [$user, $child] = $this->createChildWithRole('owner');

        $entry = $this->createEntry($child, $user, 'note', 'Удалённая заметка');
        $entry->delete();

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->assertDontSee('Удалённая заметка');
    }

    public function test_owner_can_create_journal_entry(): void
    {
        [$user, $child] = $this->createChildWithRole('owner');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->call('saveEntry', [
                'type' => 'achievement',
                'title' => 'Научился читать',
                'content' => 'Сам прочитал первую книгу.',
                'occurred_at' => '2026-12-01',
            ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('child_journal_entries', [
            'child_id' => $child->id,
            'type' => 'achievement',
            'title' => 'Научился читать',
            'created_by' => $user->id,
        ]);
    }

    public function test_parent_can_create_journal_entry(): void
    {
        [$user, $child] = $this->createChildWithRole('parent');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->call('saveEntry', [
                'type' => 'event',
                'title' => 'Поездка',
                'content' => '',
                'occurred_at' => '2026-12-01',
            ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('child_journal_entries', [
            'child_id' => $child->id,
            'title' => 'Поездка',
            'created_by' => $user->id,
        ]);
    }

    public function test_viewer_cannot_create_journal_entry(): void
    {
        [$user, $child] = $this->createChildWithRole('viewer');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->call('saveEntry', [
                'type' => 'note',
                'title' => 'Попытка создания',
                'content' => '',
                'occurred_at' => '2026-12-01',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('child_journal_entries', [
            'child_id' => $child->id,
            'title' => 'Попытка создания',
        ]);
    }

    public function test_journal_entry_requires_valid_type_and_title(): void
    {
        [$user, $child] = $this->createChildWithRole('owner');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->call('saveEntry', [
                'type' => 'invalid',
                'title' => '',
                'content' => '',
                'occurred_at' => '2026-12-01',
            ])
            ->assertHasErrors([
                'entryForm.type',
                'entryForm.title',
            ]);

        $this->assertDatabaseCount('child_journal_entries', 0);
    }

    public function test_journal_entry_can_be_created_without_photos(): void
    {
        [$user, $child] = $this->createChildWithRole('owner');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->call('saveEntry', [
                'type' => 'note',
                'title' => 'Важная заметка',
                'content' => 'Текст заметки.',
                'occurred_at' => '2026-12-01',
            ])
            ->assertHasNoErrors();

        $entry = ChildJournalEntry::firstOrFail();

        $this->assertSame('Важная заметка', $entry->title);
        $this->assertSame(0, $entry->photos()->count());
    }

    public function test_journal_entry_can_be_created_with_photos(): void
    {
        Storage::fake('local');

        [$user, $child] = $this->createChildWithRole('owner');

        Livewire::actingAs($user)
            ->test('pages::children.journal', ['child' => $child])
            ->set('entryPhotos', [
                UploadedFile::fake()->image('memory.jpg'),
            ])
            ->call('saveEntry', [
                'type' => 'event',
                'title' => 'Праздник',
                'content' => 'Первый школьный праздник.',
                'occurred_at' => '2026-12-01',
            ])
            ->assertHasNoErrors();

        $entry = ChildJournalEntry::firstOrFail();

        $this->assertDatabaseHas('child_journal_photos', [
            'child_journal_entry_id' => $entry->id,
            'created_by' => $user->id,
        ]);

        $photo = ChildJournalPhoto::where(
            'child_journal_entry_id',
            $entry->id
        )->firstOrFail();

        $this->assertTrue(
            Storage::disk('local')->exists($photo->path),
            'Файл фотографии должен существовать в хранилище.'
        );

        // Фотография журнала не должна попадать в фотоисторию.
        $this->assertDatabaseCount('child_photos', 0);
    }
}
