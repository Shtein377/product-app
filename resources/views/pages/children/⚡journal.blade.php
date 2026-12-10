<?php

use App\Models\Child;
use App\Livewire\Concerns\HandlesChildPhotos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use HandlesChildPhotos;

    public Child $child;

    public string $typeFilter = 'all';

    public bool $showEntryModal = false;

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

        $this->entryForm['occurred_at'] = now()->toDateString();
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
            ->with(['photos', 'user'])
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

    public function openEntryModal(): void
    {
        Gate::authorize('update', $this->child);

        $this->resetValidation();

        $this->entryForm = [
            'type' => 'event',
            'title' => '',
            'content' => '',
            'occurred_at' => now()->toDateString(),
        ];

        $this->photos = [];
        $this->photoDetails = [];

        $this->showEntryModal = true;
    }

    public function closeEntryModal(): void
    {
        $this->showEntryModal = false;

        $this->resetValidation();

        $this->entryForm = [
            'type' => 'event',
            'title' => '',
            'content' => '',
            'occurred_at' => now()->toDateString(),
        ];

        $this->photos = [];
        $this->photoDetails = [];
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
        ], [
            'entryForm.type.required' => 'Выберите тип записи.',
            'entryForm.type.in' => 'Выбран неизвестный тип записи.',
            'entryForm.title.required' => 'Укажите название записи.',
            'entryForm.title.max' => 'Название не должно превышать 150 символов.',
            'entryForm.content.max' => 'Описание не должно превышать 5000 символов.',
            'entryForm.occurred_at.required' => 'Укажите дату события.',
            'entryForm.occurred_at.date' => 'Укажите корректную дату.',
        ]);

        $hasPhotos = count($this->photos) > 0;

        DB::transaction(function () use ($validated, $hasPhotos): void {
            $entry = $this->child->journalEntries()->create([
                'type' => $validated['entryForm']['type'],
                'title' => trim($validated['entryForm']['title']),
                'content' => filled($validated['entryForm']['content'])
                    ? trim($validated['entryForm']['content'])
                    : null,
                'occurred_at' => $validated['entryForm']['occurred_at'],
                'created_by' => Auth::user()?->getAuthIdentifier(),
            ]);

            if ($hasPhotos) {
                $this->saveChildPhotos($this->child, $entry);
            }
        });

        unset($this->entries, $this->entryCounts);

        $this->closeEntryModal();

        session()->flash('success', 'Запись успешно добавлена в журнал.');
    }
};
?>

<div class="space-y-6">

    {{-- Заголовок --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">
                События и наблюдения
            </flux:heading>

            <flux:text class="mt-1">
                Важные моменты, достижения и воспоминания из жизни ребёнка.
            </flux:text>
        </div>

        @can('update', $child)
        <flux:button variant="primary" wire:click="openEntryModal">
            <flux:icon.plus class="size-4" />
            Добавить запись
        </flux:button>
        @endcan
    </div>

    {{-- Счётчики --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">

        @php
        $filters = [
        'all' => 'Все записи',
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
            @class([ 'app-card flex flex-col gap-1 text-left transition' , 'ring-2 ring-brand-500'=> $typeFilter === $key,
            'hover:bg-app-surface-hover' => $typeFilter !== $key,
            ])
            >
            <span class="text-sm text-app-text-muted">
                {{ $label }}
            </span>

            <span class="text-2xl font-semibold text-app-text">
                {{ $this->entryCounts[$key] }}
            </span>
        </button>
        @endforeach

    </div>

    {{-- Записи --}}
    <div class="space-y-4">

        @forelse ($this->entries as $entry)

        <article class="app-card space-y-4">

            <div class="flex flex-wrap items-start justify-between gap-3">

                <div class="min-w-0">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <flux:badge color="blue">
                            {{ $this->typeLabel($entry->type) }}
                        </flux:badge>

                        <span class="text-sm text-app-text-muted">
                            {{ $entry->occurred_at->format('d.m.Y') }}
                        </span>
                    </div>

                    <flux:heading size="lg">
                        {{ $entry->title }}
                    </flux:heading>
                </div>

            </div>

            @if ($entry->content)
            <p class="whitespace-pre-line text-sm leading-6 text-app-text">
                {{ $entry->content }}
            </p>
            @endif

            @if ($entry->photos->isNotEmpty())
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($entry->photos as $photo)
                <a
                    href="{{ route('children.photos.image', [$child, $photo]) }}"
                    target="_blank"
                    class="block overflow-hidden rounded-xl">
                    <img
                        src="{{ route('children.photos.image', [$child, $photo]) }}"
                        alt="{{ $photo->title ?: $entry->title }}"
                        class="aspect-square w-full object-cover transition hover:scale-105"
                        loading="lazy">
                </a>
                @endforeach
            </div>
            @endif

        </article>

        @empty

        <div class="app-card flex flex-col items-center justify-center px-6 py-12 text-center">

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

        </div>

        @endforelse

    </div>


    <flux:modal wire:model="showEntryModal" class="md:w-[640px]">
        <form wire:submit="saveEntry" class="space-y-5">

            <div>
                <flux:heading size="lg">Новая запись</flux:heading>
                <flux:text class="mt-1">
                    Сохраните важный момент из жизни ребёнка.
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

            {{-- Фотографии --}}
            <div class="space-y-3">
                <div>
                    <flux:heading size="sm">Фотографии</flux:heading>
                    <flux:text class="mt-1">
                        Можно добавить до 10 фотографий. JPG, PNG или WebP, до 10 МБ каждая.
                    </flux:text>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <input
                        id="journal-photos-upload"
                        type="file"
                        wire:model="photos"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only">

                    <label
                        for="journal-photos-upload"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-xl
               border border-brand-200 bg-brand-50 px-4 py-2.5
               text-sm font-medium text-brand-700 shadow-sm
               transition hover:border-brand-300 hover:bg-brand-100
               focus-within:ring-2 focus-within:ring-brand-500">
                        <flux:icon.camera class="size-5" />
                        Выбрать фотографии
                    </label>

                    @if (count($photos))
                    <span class="text-sm text-app-text-muted">
                        Выбрано: {{ count($photos) }}
                    </span>
                    @endif
                </div>

                <div wire:loading wire:target="photos" class="text-sm text-brand-600">
                    Загружаем фотографии...
                </div>

                @error('photos')
                <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                @error('photos.*')
                <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                {{-- Предпросмотр выбранных фотографий --}}
                @if (count($photos))
                <div class="space-y-4">
                    @foreach ($photos as $index => $photo)
                    <div wire:key="journal-photo-{{ $index }}"
                        class="rounded-xl border border-app-border p-3">

                        <div class="flex gap-3">
                            <img
                                src="{{ $photo->temporaryUrl() }}"
                                alt="Предпросмотр фотографии"
                                class="size-20 shrink-0 rounded-lg object-cover">

                            <div class="min-w-0 flex-1 space-y-1">
                                <p class="truncate text-sm font-medium text-app-text">
                                    {{ $photo->getClientOriginalName() }}
                                </p>

                                <p class="text-xs text-app-text-muted">
                                    {{ number_format($photo->getSize() / 1024 / 1024, 1) }} МБ
                                </p>

                                <button
                                    type="button"
                                    wire:click="removePhoto({{ $index }})"
                                    wire:confirm="Убрать эту фотографию из новой записи?"
                                    class="inline-flex items-center gap-1 text-sm font-medium
           text-red-600 transition hover:text-red-700">
                                    <flux:icon.trash class="size-4" />
                                    Удалить
                                </button>
                            </div>
                        </div>

                        <div class="mt-3 space-y-3">
                            <flux:input
                                wire:model="photoDetails.{{ $index }}.title"
                                placeholder="Название фотографии"
                                maxlength="100" />

                            <flux:input
                                wire:model="photoDetails.{{ $index }}.location"
                                placeholder="Место, например: Дом, парк"
                                maxlength="120" />

                            <flux:textarea
                                wire:model="photoDetails.{{ $index }}.description"
                                placeholder="Описание фотографии"
                                rows="2"
                                maxlength="300" />

                            <flux:input
                                type="date"
                                wire:model="photoDetails.{{ $index }}.taken_at" />
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            {{-- Кнопки --}}
            <div class="flex flex-col-reverse justify-end gap-2 sm:flex-row">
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
                    wire:target="saveEntry, photos">
                    <span wire:loading.remove wire:target="saveEntry">
                        Сохранить запись
                    </span>

                    <span wire:loading wire:target="saveEntry">
                        Сохраняем...
                    </span>
                </flux:button>
            </div>

        </form>
    </flux:modal>

</div>