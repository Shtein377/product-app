<?php

use App\Livewire\Concerns\HandlesJournalPhotos;
use App\Models\Child;
use App\Models\ChildJournalEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    use HandlesJournalPhotos;

    public Child $child;

    public string $typeFilter = 'all';

    public bool $showEntryModal = false;

    public bool $showDeleteEntryModal = false;

    public bool $showPhotoViewerModal = false;

    public ?int $viewingEntryId = null;

    public ?int $editingEntryId = null;

    public ?int $deletingEntryId = null;

    /**
     * ID фотографий существующей записи,
     * которые пользователь отметил для удаления.
     */
    public array $entryPhotoIdsToDelete = [];

    public array $entryForm = [
        'type' => 'event',
        'title' => '',
        'content' => '',
        'occurred_at' => '',
    ];

    private const TYPES = [
        'achievement' => 'Достижения',
        'event' => 'События',
        'observation' => 'Наблюдения',
        'note' => 'Заметки',
    ];

    public function mount(Child $child): void
    {
        Gate::authorize('view', $child);

        $this->child = $child;

        $this->resetEntryForm();
    }

    private function resetEntryForm(): void
    {
        $this->entryForm = [
            'type' => 'event',
            'title' => '',
            'content' => '',
            'occurred_at' => now()->toDateString(),
        ];
    }

    public function updatedTypeFilter(): void
    {
        if (
            $this->typeFilter !== 'all'
            && ! array_key_exists($this->typeFilter, self::TYPES)
        ) {
            $this->typeFilter = 'all';
        }
    }

    #[Computed]
    public function entries()
    {
        return $this->child
            ->journalEntries()
            ->with(['user', 'photos'])
            ->when(
                $this->typeFilter !== 'all',
                fn($query) => $query->where('type', $this->typeFilter)
            )
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();
    }

    #[Computed]
    public function entryCounts(): array
    {
        $counts = $this->child
            ->journalEntries()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type')
            ->all();

        return [
            'all' => array_sum($counts),
            'achievement' => $counts['achievement'] ?? 0,
            'event' => $counts['event'] ?? 0,
            'observation' => $counts['observation'] ?? 0,
            'note' => $counts['note'] ?? 0,
        ];
    }

    public function typeLabel(string $type): string
    {
        return self::TYPES[$type] ?? 'Запись';
    }

    #[Computed]
    public function editingEntry(): ?ChildJournalEntry
    {
        if (! $this->editingEntryId) {
            return null;
        }

        return $this->child
            ->journalEntries()
            ->with('photos')
            ->find($this->editingEntryId);
    }

    #[Computed]
    public function photoViewerEntry(): ?ChildJournalEntry
    {
        if (! $this->viewingEntryId) {
            return null;
        }

        return $this->child
            ->journalEntries()
            ->with('photos')
            ->find($this->viewingEntryId);
    }

    public function openPhotoViewer(int $entryId): void
    {
        Gate::authorize('view', $this->child);

        $this->child
            ->journalEntries()
            ->with('photos')
            ->findOrFail($entryId);

        $this->viewingEntryId = $entryId;
        unset($this->photoViewerEntry);

        $this->showPhotoViewerModal = true;
    }

    public function closePhotoViewer(): void
    {
        $this->showPhotoViewerModal = false;
        $this->viewingEntryId = null;

        unset($this->photoViewerEntry);
    }

    public function openEntryModal(): void
    {
        Gate::authorize('update', $this->child);

        $this->resetValidation();

        $this->editingEntryId = null;
        unset($this->editingEntry);
        $this->entryPhotos = [];
        $this->entryPhotoIdsToDelete = [];

        $this->resetEntryForm();

        $this->showEntryModal = true;
    }

    public function editEntry(int $entryId): void
    {
        Gate::authorize('update', $this->child);

        $entry = $this->child
            ->journalEntries()
            ->with('photos')
            ->findOrFail($entryId);

        $this->resetValidation();

        $this->editingEntryId = $entry->id;
        unset($this->editingEntry);
        $this->entryPhotos = [];
        $this->entryPhotoIdsToDelete = [];

        $this->entryForm = [
            'type' => $entry->type,
            'title' => $entry->title,
            'content' => $entry->content ?? '',
            'occurred_at' => $entry->occurred_at->format('Y-m-d'),
        ];

        $this->showEntryModal = true;
    }

    public function toggleEntryPhotoRemoval(int $photoId): void
    {
        Gate::authorize('update', $this->child);

        if (! $this->editingEntryId) {
            return;
        }

        $entry = $this->child
            ->journalEntries()
            ->findOrFail($this->editingEntryId);

        $photoExists = $entry->photos()
            ->whereKey($photoId)
            ->exists();

        if (! $photoExists) {
            return;
        }

        if (in_array($photoId, $this->entryPhotoIdsToDelete)) {
            $this->entryPhotoIdsToDelete = array_values(
                array_diff($this->entryPhotoIdsToDelete, [$photoId])
            );
        } else {
            $this->entryPhotoIdsToDelete[] = $photoId;
        }
    }

    public function closeEntryModal(): void
    {
        $this->showEntryModal = false;

        $this->resetValidation();

        $this->editingEntryId = null;
        unset($this->editingEntry);
        $this->entryPhotos = [];
        $this->entryPhotoIdsToDelete = [];

        $this->resetEntryForm();
    }

    public function saveEntry(?array $data = null): void
    {
        Gate::authorize('update', $this->child);

        if ($data !== null) {
            $this->entryForm = $data;
        }

        $validated = $this->validate([
            'entryForm.type' => [
                'required',
                'string',
                'in:achievement,event,observation,note',
            ],
            'entryForm.title' => [
                'required',
                'string',
                'max:150',
            ],
            'entryForm.content' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'entryForm.occurred_at' => [
                'required',
                'date',
            ],
            'entryPhotos' => [
                'nullable',
                'array',
                'max:10',
            ],
            'entryPhotos.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
        ], [
            'entryForm.type.required' => 'Выберите тип записи.',
            'entryForm.type.in' => 'Выбран неизвестный тип записи.',
            'entryForm.title.required' => 'Укажите название записи.',
            'entryForm.title.max' => 'Название не должно превышать 150 символов.',
            'entryForm.content.max' => 'Описание не должно превышать 5000 символов.',
            'entryForm.occurred_at.required' => 'Укажите дату события.',
            'entryForm.occurred_at.date' => 'Укажите корректную дату.',
            'entryPhotos.max' => 'Можно прикрепить не более 10 фотографий.',
            'entryPhotos.*.image' => 'Файл должен быть изображением.',
            'entryPhotos.*.mimes' => 'Допустимы JPG, JPEG, PNG и WebP.',
            'entryPhotos.*.max' => 'Размер фотографии не должен превышать 10 МБ.',
        ]);

        $pathsToDelete = [];

        DB::transaction(function () use ($validated, &$pathsToDelete): void {
            if ($this->editingEntryId) {
                $entry = $this->child
                    ->journalEntries()
                    ->lockForUpdate()
                    ->findOrFail($this->editingEntryId);
            } else {
                $entry = new ChildJournalEntry();
                $entry->child_id = $this->child->id;
                $entry->created_by = Auth::id();
            }

            $entry->type = $validated['entryForm']['type'];
            $entry->title = trim($validated['entryForm']['title']);
            $entry->content = filled($validated['entryForm']['content'])
                ? trim($validated['entryForm']['content'])
                : null;
            $entry->occurred_at = $validated['entryForm']['occurred_at'];

            $entry->save();

            // Удаляем только фотографии, принадлежащие этой записи.
            if (! empty($this->entryPhotoIdsToDelete)) {
                $photos = $entry->photos()
                    ->whereIn('id', $this->entryPhotoIdsToDelete)
                    ->get();

                if ($photos->count() !== count(array_unique($this->entryPhotoIdsToDelete))) {
                    throw ValidationException::withMessages([
                        'entryPhotoIdsToDelete' => 'Некоторые фотографии уже недоступны.',
                    ]);
                }

                foreach ($photos as $photo) {
                    $pathsToDelete[] = $photo->path;
                    $photo->delete();
                }
            }

            $remainingPhotos = $entry->photos()->count();

            if ($remainingPhotos + count($this->entryPhotos) > 10) {
                throw ValidationException::withMessages([
                    'entryPhotos' => 'В одной записи журнала можно хранить не более 10 фотографий.',
                ]);
            }

            $this->saveJournalPhotos($entry);
        });

        // Файлы удаляем только после успешной транзакции.
        if (! empty($pathsToDelete)) {
            Storage::disk('local')->delete($pathsToDelete);
        }

        unset($this->entries, $this->entryCounts);

        $wasEditing = $this->editingEntryId !== null;

        $this->closeEntryModal();

        session()->flash(
            'success',
            $wasEditing
                ? 'Запись успешно обновлена.'
                : 'Запись успешно добавлена в журнал.'
        );
    }

    public function openDeleteEntryModal(int $entryId): void
    {
        Gate::authorize('update', $this->child);

        $this->child
            ->journalEntries()
            ->findOrFail($entryId);

        $this->deletingEntryId = $entryId;
        $this->showDeleteEntryModal = true;
    }

    public function closeDeleteEntryModal(): void
    {
        $this->showDeleteEntryModal = false;
        $this->deletingEntryId = null;
    }

    public function deleteEntry(): void
    {
        Gate::authorize('update', $this->child);

        if (! $this->deletingEntryId) {
            return;
        }

        $entry = $this->child
            ->journalEntries()
            ->with('photos')
            ->findOrFail($this->deletingEntryId);

        $paths = [];

        DB::transaction(function () use ($entry, &$paths): void {
            foreach ($entry->photos as $photo) {
                $paths[] = $photo->path;
                $photo->delete();
            }

            $entry->delete();
        });

        if (! empty($paths)) {
            Storage::disk('local')->delete($paths);
        }

        $this->closeDeleteEntryModal();

        unset($this->entries, $this->entryCounts);

        session()->flash('success', 'Запись и её фотографии удалены.');
    }
};
?>

<div class="space-y-4 sm:space-y-6">

    {{-- Заголовок --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <flux:heading size="xl">
                События и наблюдения
            </flux:heading>

            <flux:text class="mt-1">
                Важные моменты, достижения и воспоминания из жизни ребёнка.
            </flux:text>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <flux:button
                size="sm"
                href="{{ route('children.show', $child) }}"
                variant="ghost">
                <flux:icon.arrow-left class="size-4" />
                К профилю
            </flux:button>

            {{-- На мобильном кнопка добавления остаётся рядом с возвратом в профиль. --}}
            @can('update', $child)
            <flux:button
                class="whitespace-nowrap sm:hidden"
                size="sm"
                variant="primary"
                wire:click="openEntryModal">
                Добавить запись
            </flux:button>
            @endcan
        </div>
    </div>

    {{-- Фильтры и действие на одной линии на широком экране --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="-mx-1 flex min-w-0 gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0">
            @php
            $filters = [
            'all' => 'Все',
            'achievement' => 'Достижения',
            'event' => 'События',
            'observation' => 'Наблюдения',
            'note' => 'Заметки',
            ];
            @endphp

            @foreach ($filters as $key => $label)
            <button
                type="button"
                wire:click="$set('typeFilter', '{{ $key }}')"
                @class([ 'inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-2 text-xs font-medium transition sm:text-sm' , 'border-brand-500 bg-brand-50 text-brand-700 ring-1 ring-brand-500'=> $typeFilter === $key,
                'border-app-border bg-app-surface text-app-text-muted hover:bg-app-surface-hover' => $typeFilter !== $key,
                ])>
                <span>{{ $label }}</span>
                <span @class([ 'tabular-nums' , 'text-brand-700'=> $typeFilter === $key,
                    'text-app-text-muted' => $typeFilter !== $key,
                    ])>{{ $this->entryCounts[$key] }}</span>
            </button>
            @endforeach
        </div>

        @can('update', $child)
        <flux:button
            class="hidden shrink-0 whitespace-nowrap sm:inline-flex"
            size="sm"
            variant="primary"
            wire:click="openEntryModal">
            Добавить запись
        </flux:button>
        @endcan
    </div>

    {{-- Записи журнала --}}
    <div class="space-y-3 sm:space-y-4">
        @forelse ($this->entries as $entry)
        <article
            wire:key="journal-entry-{{ $entry->id }}"
            class="app-card space-y-3 p-3 sm:space-y-4 sm:p-5">

            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <div class="mb-1.5 flex flex-wrap items-center gap-2">
                        <flux:badge color="blue">
                            {{ $this->typeLabel($entry->type) }}
                        </flux:badge>

                        <span class="text-xs text-app-text-muted">
                            {{ $entry->occurred_at->format('d.m.Y') }}
                        </span>
                    </div>

                    <h3 class="text-base font-semibold leading-snug text-app-text sm:text-lg">
                        {{ $entry->title }}
                    </h3>
                </div>

                @can('update', $child)
                <div class="flex shrink-0 items-center gap-0.5">
                    <flux:button
                        size="sm"
                        variant="ghost"
                        wire:click="editEntry({{ $entry->id }})">
                        <flux:icon.pencil class="size-4" />
                        <span class="hidden sm:inline">Изменить</span>
                    </flux:button>

                    <flux:button
                        size="sm"
                        variant="ghost"
                        color="danger"
                        wire:click="openDeleteEntryModal({{ $entry->id }})">
                        <flux:icon.trash class="size-4" />
                    </flux:button>
                </div>
                @endcan
            </div>

            @if ($entry->content)
            <p class="whitespace-pre-line text-sm leading-6 text-app-text">
                {{ $entry->content }}
            </p>
            @endif

            {{-- Компактный предпросмотр фотографий --}}
            @if ($entry->photos->isNotEmpty())
            <div class="grid grid-cols-4 gap-1.5 sm:gap-2">
                @foreach ($entry->photos->take(4) as $photo)
                <button
                    type="button"
                    wire:key="journal-photo-{{ $photo->id }}"
                    wire:click="openPhotoViewer({{ $entry->id }})"
                    class="group relative block aspect-square overflow-hidden rounded-lg bg-app-surface"
                    aria-label="Открыть все фотографии записи">
                    <img
                        src="{{ route('children.journal.photos.image', [$child, $entry, $photo]) }}"
                        alt="Фотография события"
                        loading="lazy"
                        class="size-full object-cover transition duration-300 group-hover:scale-105">

                    @if ($loop->last && $entry->photos->count() > 4)
                    <span class="absolute inset-0 flex items-center justify-center bg-black/55 text-lg font-semibold text-white">
                        +{{ $entry->photos->count() - 3 }}
                    </span>
                    @endif
                </button>
                @endforeach
            </div>
            @endif

            @if ($entry->user)
            <div class="border-t border-app-border pt-2">
                <span class="text-xs text-app-text-muted">
                    Добавил(а): {{ $entry->user->name }}
                </span>
            </div>
            @endif

        </article>
        @empty
        <div class="app-card flex flex-col items-center justify-center px-5 py-8 text-center sm:px-6 sm:py-12">
            <div class="mb-4 flex size-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                <flux:icon.book-open class="size-8" />
            </div>

            <flux:heading size="lg">
                {{ $typeFilter === 'all' ? 'Пока нет записей' : 'В этой категории пока пусто' }}
            </flux:heading>

            <flux:text class="mt-2 max-w-md">
                Здесь будут появляться важные события, достижения,
                наблюдения и памятные моменты из жизни ребёнка.
            </flux:text>

            @can('update', $child)
            <flux:button
                class="mt-5"
                variant="primary"
                wire:click="openEntryModal">
                <flux:icon.plus class="size-4" />
                Добавить первую запись
            </flux:button>
            @endcan
        </div>
        @endforelse
    </div>

    {{-- Модальное окно создания и редактирования --}}
    <flux:modal wire:model="showEntryModal" class="md:w-[680px]">
        @php
        $editingEntry = $this->editingEntry;
        $existingPhotos = $editingEntry?->photos ?? collect();
        $photosMarkedForDeletion = count($entryPhotoIdsToDelete);
        $remainingPhotoCount = $existingPhotos->count() - $photosMarkedForDeletion;
        @endphp

        <form wire:submit="saveEntry" class="space-y-5">

            <div>
                <flux:heading size="lg">
                    {{ $editingEntryId ? 'Редактирование записи' : 'Новая запись' }}
                </flux:heading>

                <flux:text class="mt-1">
                    {{ $editingEntryId
                        ? 'Измените описание, дату или фотографии этого события.'
                        : 'Сохраните важный момент из жизни ребёнка.' }}
                </flux:text>
            </div>

            {{-- Тип записи --}}
            <flux:field>
                <flux:label>Тип записи</flux:label>

                <flux:select wire:model="entryForm.type">
                    <flux:select.option value="achievement">Достижение</flux:select.option>
                    <flux:select.option value="event">Событие</flux:select.option>
                    <flux:select.option value="observation">Наблюдение</flux:select.option>
                    <flux:select.option value="note">Заметка</flux:select.option>
                </flux:select>

                <flux:error name="entryForm.type" />
            </flux:field>

            {{-- Название --}}
            <flux:field>
                <flux:label>Название</flux:label>

                <flux:input
                    wire:model="entryForm.title"
                    placeholder="Например, сделал первые шаги"
                    maxlength="150" />

                <flux:error name="entryForm.title" />
            </flux:field>

            {{-- Дата --}}
            <flux:field>
                <flux:label>Дата события</flux:label>

                <flux:input
                    type="date"
                    wire:model="entryForm.occurred_at" />

                <flux:error name="entryForm.occurred_at" />
            </flux:field>

            {{-- Описание --}}
            <flux:field>
                <flux:label>Описание</flux:label>

                <flux:textarea
                    wire:model="entryForm.content"
                    rows="4"
                    placeholder="Расскажите подробнее об этом событии..." />

                <flux:error name="entryForm.content" />
            </flux:field>

            {{-- Уже сохранённые фотографии --}}
            @if ($existingPhotos->isNotEmpty())
            <div class="space-y-3">
                <div>
                    <flux:heading size="sm">
                        Фотографии записи
                    </flux:heading>

                    <flux:text class="mt-1 text-xs">
                        Нажмите на фотографию, чтобы отметить её для удаления.
                    </flux:text>
                </div>

                <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                    @foreach ($existingPhotos as $photo)
                    @php
                    $markedForDeletion = in_array(
                    $photo->id,
                    $entryPhotoIdsToDelete
                    );
                    @endphp

                    <button
                        type="button"
                        wire:key="edit-journal-photo-{{ $photo->id }}"
                        wire:click="toggleEntryPhotoRemoval({{ $photo->id }})"
                        @class([ 'group relative aspect-square overflow-hidden rounded-xl border-2 transition' , 'border-red-500 opacity-50'=> $markedForDeletion,
                        'border-transparent hover:border-brand-500' => ! $markedForDeletion,
                        ])>

                        <img
                            src="{{ route('children.journal.photos.image', [$child, $editingEntry, $photo]) }}"
                            alt="Фотография записи"
                            class="size-full object-cover">

                        <span class="absolute inset-x-0 bottom-0 bg-black/65 px-2 py-1.5 text-center text-xs font-medium text-white">
                            {{ $markedForDeletion ? 'Будет удалена' : 'Нажмите для удаления' }}
                        </span>
                    </button>
                    @endforeach
                </div>

                @error('entryPhotoIdsToDelete')
                <flux:text color="red" size="sm">{{ $message }}</flux:text>
                @enderror
            </div>
            @endif

            {{-- Новые фотографии --}}
            <div class="space-y-3">
                <div>
                    <flux:heading size="sm">
                        <flux:icon.camera class="mr-1 inline size-4" />
                        Фотографии
                    </flux:heading>

                    <flux:text class="mt-1 text-xs">
                        Добавьте фотографии этого события. Они будут храниться отдельно от фотоистории ребёнка.
                    </flux:text>
                </div>

                <div x-data="{ isDragging: false }">
                    <label
                        x-on:dragenter.prevent="isDragging = true"
                        x-on:dragover.prevent="isDragging = true"
                        x-on:dragleave.prevent="if (!$el.contains($event.relatedTarget)) isDragging = false"
                        x-on:drop.prevent="
            isDragging = false;

            if ($event.dataTransfer.files.length) {
                const transfer = new DataTransfer();

                Array.from($refs.entryPhotoInput.files).forEach(file => {
                    transfer.items.add(file);
                });

                Array.from($event.dataTransfer.files)
                    .filter(file => file.type.startsWith('image/'))
                    .forEach(file => {
                        transfer.items.add(file);
                    });

                $refs.entryPhotoInput.files = transfer.files;

                $refs.entryPhotoInput.dispatchEvent(
                    new Event('change', { bubbles: true })
                );
            }
        "
                        :class="{
            'border-brand-500 bg-brand-50 ring-2 ring-brand-200': isDragging
        }"
                        class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-app-border px-5 py-7 text-center transition hover:border-brand-500 hover:bg-app-surface-hover">

                        <flux:icon.cloud-arrow-up class="mb-2 size-8 text-app-text-muted" />

                        <span class="text-sm font-medium text-app-text">
                            Перетащите фотографии сюда или нажмите, чтобы выбрать
                        </span>

                        <span class="mt-1 text-xs text-app-text-muted">
                            JPG, PNG или WebP. До 10 МБ на файл.
                        </span>

                        <input
                            x-ref="entryPhotoInput"
                            type="file"
                            wire:model="entryPhotos"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            class="sr-only">
                    </label>
                </div>

                <div
                    wire:loading
                    wire:target="entryPhotos"
                    class="text-sm text-app-text-muted">
                    Загружаем фотографии...
                </div>

                @error('entryPhotos')
                <flux:text color="red" size="sm">{{ $message }}</flux:text>
                @enderror

                @error('entryPhotos.*')
                <flux:text color="red" size="sm">{{ $message }}</flux:text>
                @enderror

                @if (count($entryPhotos))
                <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                    @foreach ($entryPhotos as $index => $photo)
                    <div
                        wire:key="new-journal-photo-{{ $index }}"
                        class="relative aspect-square overflow-hidden rounded-xl bg-app-surface">

                        <img
                            src="{{ $photo->temporaryUrl() }}"
                            alt="Новая фотография"
                            class="size-full object-cover">

                        <button
                            type="button"
                            wire:click="removeNewEntryPhoto({{ $index }})"
                            class="absolute right-2 top-2 flex size-8 items-center justify-center rounded-full bg-black/70 text-white transition hover:bg-red-600"
                            aria-label="Убрать фотографию">
                            <flux:icon.x-mark class="size-4" />
                        </button>
                    </div>
                    @endforeach
                </div>
                @endif

                <flux:text class="text-xs">
                    Можно прикрепить не более 10 фотографий к одной записи.
                    Сейчас выбрано: {{ $remainingPhotoCount + count($entryPhotos) }} из 10.
                </flux:text>
            </div>

            {{-- Кнопки --}}
            <div class="flex flex-col-reverse justify-end gap-2 border-t border-app-border pt-4 sm:flex-row">
                <flux:button
                    type="button"
                    variant="ghost"
                    wire:click="closeEntryModal">
                    Отмена
                </flux:button>

                <flux:button
                    type="submit"
                    variant="primary"
                    wire:loading.attr="disabled"
                    wire:target="saveEntry,entryPhotos">

                    <span wire:loading.remove wire:target="saveEntry">
                        {{ $editingEntryId ? 'Сохранить изменения' : 'Сохранить запись' }}
                    </span>

                    <span wire:loading wire:target="saveEntry">
                        Сохраняем...
                    </span>
                </flux:button>
            </div>

        </form>
    </flux:modal>

    {{-- Отдельный просмотр всех фотографий записи --}}
    <flux:modal wire:model="showPhotoViewerModal" class="md:w-[760px]">
        @if ($this->photoViewerEntry)
        <div class="space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <flux:heading size="lg">
                        {{ $this->photoViewerEntry->title }}
                    </flux:heading>
                    <flux:text class="mt-1 text-xs">
                        Фотографий: {{ $this->photoViewerEntry->photos->count() }}
                    </flux:text>
                </div>

            </div>

            <div class="max-h-[70vh] overflow-y-auto overscroll-contain pr-1">
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach ($this->photoViewerEntry->photos as $photo)
                    <a
                        wire:key="viewer-journal-photo-{{ $photo->id }}"
                        href="{{ route('children.journal.photos.image', [$child, $this->photoViewerEntry, $photo]) }}"
                        target="_blank"
                        class="block aspect-square overflow-hidden rounded-lg bg-app-surface">
                        <img
                            src="{{ route('children.journal.photos.image', [$child, $this->photoViewerEntry, $photo]) }}"
                            alt="Фотография записи"
                            loading="lazy"
                            class="size-full object-cover transition hover:scale-105">
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </flux:modal>

    {{-- Подтверждение удаления записи --}}
    <flux:modal wire:model="showDeleteEntryModal" class="md:w-[420px]">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">
                    Удалить запись?
                </flux:heading>

                <flux:text class="mt-2">
                    Запись и прикреплённые к ней фотографии будут удалены.
                    Фотоистория ребёнка останется без изменений.
                </flux:text>
            </div>

            <div class="flex flex-col-reverse justify-end gap-2 sm:flex-row">
                <flux:button
                    variant="ghost"
                    wire:click="closeDeleteEntryModal">
                    Отмена
                </flux:button>

                <flux:button
                    variant="danger"
                    wire:click="deleteEntry"
                    wire:loading.attr="disabled"
                    wire:target="deleteEntry">

                    <span wire:loading.remove wire:target="deleteEntry">
                        Удалить запись
                    </span>

                    <span wire:loading wire:target="deleteEntry">
                        Удаляем...
                    </span>
                </flux:button>
            </div>
        </div>
    </flux:modal>

</div>