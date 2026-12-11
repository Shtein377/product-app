<?php

use App\Models\Child;
use App\Livewire\Concerns\HandlesChildPhotos;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use HandlesChildPhotos;
    use WithPagination;

    public Child $child;

    public ?int $editingPhotoId = null;

    public bool $showEditModal = false;

    public ?int $deletingPhotoId = null;

    public bool $showDeleteModal = false;

    public ?int $viewingPhotoId = null;

    public bool $showPhotoViewer = false;

    public array $editPhotoDetails = [
        'title' => '',
        'description' => '',
        'location' => '',
        'taken_at' => '',
    ];

    public function mount(Child $child): void
    {
        Gate::authorize('view', $child);

        $this->child = $child;
    }

    /**
     * Фотографии ребёнка в хронологическом порядке.
     */
    #[Computed]
    public function childPhotos()
    {
        return $this->child->photos()
            ->orderByRaw('COALESCE(taken_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Фотографии для постраничного отображения в галерее.
     */
    #[Computed]
    public function paginatedChildPhotos()
    {
        return $this->child->photos()
            ->orderByRaw('COALESCE(taken_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(12);
    }
    /**
     * Подготавливает данные фотографий для полноэкранного просмотрщика.
     */
    #[Computed]
    public function photoViewerItems(): array
    {
        return $this->childPhotos
            ->map(fn($photo) => [
                'id' => $photo->id,

                'src' => route('children.photos.image', [
                    $this->child,
                    $photo,
                ]),

                'title' => $photo->title ?? '',
                'description' => $photo->description ?? '',
                'location' => $photo->location ?? '',

                'date' => ($photo->taken_at ?? $photo->created_at)
                    ?->format('d.m.Y') ?? '',

                'alt' => $photo->title ?: 'Фотография ' . $this->child->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Открывает фотографию для просмотра.
     */
    public function viewPhoto(int $photoId): void
    {
        Gate::authorize('view', $this->child);

        $photo = $this->child->photos()->findOrFail($photoId);

        $this->viewingPhotoId = $photo->id;
        $this->showPhotoViewer = true;
    }

    public function previousPhoto(): void
    {
        $this->navigatePhoto(-1);
    }

    public function nextPhoto(): void
    {
        $this->navigatePhoto(1);
    }

    private function navigatePhoto(int $direction): void
    {
        Gate::authorize('view', $this->child);

        $photos = $this->childPhotos;
        $ids = $photos->pluck('id')->values();

        if ($ids->isEmpty()) {
            return;
        }

        $currentIndex = $ids->search($this->viewingPhotoId);

        if ($currentIndex === false) {
            return;
        }

        $newIndex = ($currentIndex + $direction + $ids->count()) % $ids->count();

        $this->viewingPhotoId = $ids[$newIndex];
    }

    public function closePhotoViewer(): void
    {
        $this->showPhotoViewer = false;
        $this->viewingPhotoId = null;
    }
    /**
     * Загружает выбранные фотографии.
     */
    public function uploadPhotos(): void
    {
        Gate::authorize('update', $this->child);

        if (count($this->photos) === 0) {
            $this->resetValidation();

            return;
        }

        $this->saveChildPhotos($this->child);

        $this->resetPage();

        session()->flash(
            'success',
            'Фотографии успешно добавлены в фотоисторию.'
        );
    }

    /**
     * Открывает форму редактирования фотографии.
     */
    public function editPhoto(int $photoId): void
    {
        Gate::authorize('update', $this->child);

        $photo = $this->child->photos()->findOrFail($photoId);

        $this->editingPhotoId = $photo->id;

        $this->editPhotoDetails = [
            'title' => $photo->title ?? '',
            'description' => $photo->description ?? '',
            'location' => $photo->location ?? '',
            'taken_at' => $photo->taken_at?->format('Y-m-d') ?? '',
        ];

        $this->resetValidation();

        $this->showEditModal = true;
    }

    /**
     * Сохраняет изменения фотографии.
     */
    public function updatePhoto(): void
    {
        Gate::authorize('update', $this->child);

        abort_if(! $this->editingPhotoId, 404);

        $photo = $this->child->photos()->findOrFail($this->editingPhotoId);

        $validated = $this->validate([
            'editPhotoDetails.title' => ['nullable', 'string', 'max:100'],
            'editPhotoDetails.description' => ['nullable', 'string', 'max:300'],
            'editPhotoDetails.location' => ['nullable', 'string', 'max:120'],
            'editPhotoDetails.taken_at' => ['nullable', 'date'],
        ], [
            'editPhotoDetails.title.max' => 'Название не должно превышать 100 символов.',
            'editPhotoDetails.description.max' => 'Описание не должно превышать 300 символов.',
            'editPhotoDetails.location.max' => 'Место не должно превышать 120 символов.',
            'editPhotoDetails.taken_at.date' => 'Укажите корректную дату.',
        ]);

        $details = $validated['editPhotoDetails'];

        $photo->update([
            'title' => filled($details['title']) ? trim($details['title']) : null,
            'description' => filled($details['description']) ? trim($details['description']) : null,
            'location' => filled($details['location']) ? trim($details['location']) : null,
            'taken_at' => filled($details['taken_at']) ? $details['taken_at'] : null,
        ]);

        unset($this->childPhotos);

        $this->resetPage();

        $this->closeEditModal();

        session()->flash('success', 'Информация о фотографии обновлена.');
    }

    /**
     * Закрывает форму редактирования.
     */
    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingPhotoId = null;

        $this->resetValidation();

        $this->editPhotoDetails = [
            'title' => '',
            'description' => '',
            'location' => '',
            'taken_at' => '',
        ];
    }

    /**
     * Открывает подтверждение удаления фотографии.
     */
    public function confirmDeletePhoto(int $photoId): void
    {
        Gate::authorize('update', $this->child);

        $photo = $this->child->photos()->findOrFail($photoId);

        $this->deletingPhotoId = $photo->id;

        $this->showDeleteModal = true;
    }

    /**
     * Удаляет фотографию из галереи.
     */
    public function deletePhoto(): void
    {
        Gate::authorize('update', $this->child);

        abort_if(! $this->deletingPhotoId, 404);

        $photo = $this->child->photos()->findOrFail($this->deletingPhotoId);

        $photo->delete();

        unset($this->childPhotos);

        $this->resetPage();

        $this->closeDeleteModal();

        session()->flash('success', 'Фотография удалена из фотоистории.');
    }

    /**
     * Закрывает подтверждение удаления.
     */
    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;

        $this->deletingPhotoId = null;
    }
};
?>

<div class="mx-auto w-full max-w-6xl space-y-8 p-4 sm:p-6">

    {{-- Уведомление об успешной загрузке --}}
    @if (session()->has('success'))
    <div
        x-data="{ show: true }"
        x-show="show"
        x-transition
        x-init="setTimeout(() => show = false, 4000)"
        role="status"
        class="fixed right-4 top-20 z-50 flex w-[calc(100%-2rem)] max-w-sm items-start gap-3 rounded-2xl border border-growth-200 bg-white p-4 shadow-lg">

        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-growth-50 text-growth-700">
            <flux:icon.check-circle class="size-6" />
        </div>

        <div class="min-w-0 flex-1">
            <p class="font-semibold text-app-text">
                Успешно сохранено
            </p>

            <p class="mt-1 text-sm text-app-text-muted">
                {{ session('success') }}
            </p>
        </div>

        <button
            type="button"
            @click="show = false"
            class="text-app-text-muted transition hover:text-app-text"
            aria-label="Закрыть уведомление">
            <flux:icon.x-mark class="size-5" />
        </button>
    </div>
    @endif

    {{-- Заголовок --}}
    <section class="space-y-4">

        <flux:button
            href="{{ route('children.show', $child) }}"
            wire:navigate
            variant="ghost"
            icon="arrow-left">
            К профилю ребёнка
        </flux:button>

        <div class="flex items-center gap-3">

            <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-violet-50 text-violet-700">
                <flux:icon.camera class="size-6" />
            </div>

            <div class="min-w-0">
                <flux:heading size="xl">
                    Фотоистория {{ $child->name }}
                </flux:heading>

                <flux:text>
                    Фотографии, памятные моменты и история взросления.
                </flux:text>
            </div>

        </div>

    </section>

    {{-- Загрузка фотографий --}}
    @can('update', $child)
    <section class="app-card space-y-5">

        <div class="space-y-1">
            <flux:heading size="lg">
                Добавить фотографии
            </flux:heading>

            <flux:text>
                Выберите до 10 фотографий за одну загрузку.
                Поддерживаются JPG, PNG и WebP. Размер одного файла — до 10 МБ.
            </flux:text>
        </div>

        <form wire:submit="uploadPhotos" class="space-y-4">

            <div
                x-data="{ uploading: false, progress: 0, isDragging: false }"
                x-on:livewire-upload-start="uploading = true; progress = 0"
                x-on:livewire-upload-progress="progress = $event.detail.progress"
                x-on:livewire-upload-finish="progress = 100; setTimeout(() => uploading = false, 500)"
                x-on:livewire-upload-error="uploading = false"
                class="space-y-3">

                <label
                    for="child-photos"
                    x-on:dragenter.prevent="if (!uploading) isDragging = true"
                    x-on:dragover.prevent="if (!uploading) isDragging = true"
                    x-on:dragleave.prevent="if (!$el.contains($event.relatedTarget)) isDragging = false"
                    x-on:drop.prevent="
                        isDragging = false;
                        if (!uploading && $event.dataTransfer.files.length) {
                            $refs.photoInput.files = $event.dataTransfer.files;
                            $refs.photoInput.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    "
                    :class="{
                        'pointer-events-none opacity-60': uploading,
                        'border-violet-500 bg-violet-100 ring-4 ring-violet-100': isDragging
                    }"
                    class="flex min-h-36 cursor-pointer flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed border-violet-200 bg-violet-50/50 p-6 text-center transition hover:border-violet-400 hover:bg-violet-50">

                    <div class="flex size-12 items-center justify-center rounded-2xl bg-white text-violet-700 shadow-sm">
                        <flux:icon.cloud-arrow-up class="size-6" />
                    </div>

                    <div class="space-y-1">
                        <p class="font-medium text-app-text">
                            Перетащите фотографии сюда или нажмите, чтобы выбрать
                        </p>

                        <p class="text-sm text-app-text-muted">
                            Можно добавить до 10 фотографий за один раз
                        </p>
                    </div>

                    <input
                        x-ref="photoInput"
                        id="child-photos"
                        type="file"
                        wire:model="photos"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only">

                </label>

                {{-- Прогресс загрузки --}}
                <div x-show="uploading" x-cloak class="space-y-2">

                    <div class="flex items-center justify-between text-sm">
                        <span class="font-medium text-app-text">
                            Загружаем фотографии...
                        </span>

                        <span class="tabular-nums text-app-text-muted" x-text="progress + '%'"></span>
                    </div>

                    <div class="h-2 overflow-hidden rounded-full bg-violet-100">
                        <div
                            class="h-full rounded-full bg-violet-500 transition-all duration-200"
                            :style="'width: ' + progress + '%'">
                        </div>
                    </div>

                </div>

            </div>

            @error('photos')
            <p class="text-sm text-red-600">
                {{ $message }}
            </p>
            @enderror


            {{-- Выбранные фотографии --}}
            @if (count($photos))
            <div class="space-y-4">

                <p class="text-sm font-medium text-app-text">
                    Выбрано фотографий: {{ count($photos) }}
                </p>

                <div class="grid grid-cols-1 items-start gap-5 sm:grid-cols-2 lg:grid-cols-3">

                    @foreach ($photos as $index => $photo)
                    <div
                        wire:key="selected-photo-{{ $index }}"
                        class="overflow-hidden rounded-2xl border border-app-border bg-white p-3 shadow-sm">

                        <div class="relative aspect-[4/3] overflow-hidden rounded-xl bg-app-surface-muted">

                            @if ($photo->isPreviewable())
                            <img
                                src="{{ $photo->temporaryUrl() }}"
                                alt="Предварительный просмотр фотографии"
                                class="size-full object-cover">
                            @else
                            <div class="flex size-full items-center justify-center text-app-text-muted">
                                <flux:icon.camera class="size-8" />
                            </div>
                            @endif

                            <button
                                type="button"
                                wire:click="removePhoto({{ $index }})"
                                wire:loading.attr="disabled"
                                wire:target="removePhoto"
                                class="absolute right-2 top-2 flex size-8 items-center justify-center rounded-full bg-white/95 text-app-text shadow-md transition hover:bg-red-50 hover:text-red-600"
                                aria-label="Убрать фотографию">

                                <flux:icon.x-mark class="size-4" />

                            </button>

                        </div>

                        <p class="mt-2 truncate text-xs text-app-text-muted">
                            {{ $photo->getClientOriginalName() }}
                        </p>

                        <details class="mt-3 rounded-xl bg-violet-50/60 p-3">
                            <summary class="cursor-pointer text-sm font-medium text-violet-700">
                                Добавить описание и место
                            </summary>

                            <div class="mt-4 space-y-3">

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-app-text">
                                        Название
                                    </label>

                                    <input
                                        type="text"
                                        wire:model="photoDetails.{{ $index }}.title"
                                        maxlength="100"
                                        placeholder="Например, Первый день в садике"
                                        class="w-full rounded-xl border border-app-border bg-white px-3 py-2 text-sm text-app-text outline-none transition focus:border-violet-400 focus:ring-2 focus:ring-violet-100">

                                    @error('photoDetails.' . $index . '.title')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror

                                    <p class="mt-1 text-right text-xs text-app-text-muted">
                                        До 100 символов
                                    </p>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-app-text">
                                        Воспоминание
                                    </label>

                                    <textarea
                                        wire:model="photoDetails.{{ $index }}.description"
                                        maxlength="300"
                                        rows="3"
                                        placeholder="Что интересного произошло?"
                                        class="w-full resize-y rounded-xl border border-app-border bg-white px-3 py-2 text-sm text-app-text outline-none transition focus:border-violet-400 focus:ring-2 focus:ring-violet-100"></textarea>

                                    @error('photoDetails.' . $index . '.description')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror

                                    <p class="mt-1 text-right text-xs text-app-text-muted">
                                        До 300 символов
                                    </p>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-app-text">
                                        Место
                                    </label>

                                    <input
                                        type="text"
                                        wire:model="photoDetails.{{ $index }}.location"
                                        maxlength="120"
                                        placeholder="Например, Парк Коломенское"
                                        class="w-full rounded-xl border border-app-border bg-white px-3 py-2 text-sm text-app-text outline-none transition focus:border-violet-400 focus:ring-2 focus:ring-violet-100">

                                    @error('photoDetails.' . $index . '.location')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-app-text">
                                        Дата фотографии
                                    </label>

                                    <input
                                        type="date"
                                        wire:model="photoDetails.{{ $index }}.taken_at"
                                        class="w-full rounded-xl border border-app-border bg-white px-3 py-2 text-sm text-app-text outline-none transition focus:border-violet-400 focus:ring-2 focus:ring-violet-100">

                                    @error('photoDetails.' . $index . '.taken_at')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                            </div>
                        </details>

                        @error('photos.' . $index)
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                    </div>
                    @endforeach

                </div>

            </div>
            @endif

            <div wire:loading wire:target="photos" class="text-sm text-app-text-muted">
                Подготавливаем фотографии...
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if (count($photos))
                <flux:button
                    type="submit"
                    variant="primary"
                    icon="arrow-up-tray"
                    wire:loading.attr="disabled"
                    wire:target="uploadPhotos">

                    <span wire:loading.remove wire:target="uploadPhotos">
                        Сохранить фотографии
                    </span>

                    <span wire:loading wire:target="uploadPhotos">
                        Сохраняем...
                    </span>

                </flux:button>
                @endif

            </div>

        </form>

    </section>
    @endcan

    {{-- Галерея --}}
    <section class="space-y-5">

        <div class="flex flex-wrap items-center justify-between gap-3">

            <div class="space-y-1">
                <flux:heading size="lg">
                    Фотографии
                </flux:heading>

                <flux:text>
                    Памятные моменты взросления {{ $child->name }}.
                </flux:text>
            </div>

            <span class="rounded-full bg-violet-50 px-3 py-1 text-sm font-medium text-violet-700">
                {{ $this->childPhotos->count() }}
                {{ trans_choice('фотография|фотографии|фотографий', $this->childPhotos->count()) }}
            </span>

        </div>

        @if ($this->childPhotos->isNotEmpty())

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">

            @foreach ($this->paginatedChildPhotos as $photo)
            <article
                wire:key="child-photo-{{ $photo->id }}"
                class="flex h-[440px] flex-col overflow-hidden rounded-2xl border border-app-border bg-app-surface shadow-card transition hover:-translate-y-1 hover:shadow-card-hover">

                {{-- Фотография с возможностью увеличения --}}
                <button
                    type="button"
                    wire:click="viewPhoto({{ $photo->id }})"
                    aria-label="Открыть фотографию"
                    class="group relative min-h-0 flex-1 cursor-zoom-in overflow-hidden bg-app-surface-muted">

                    <img
                        src="{{ route('children.photos.image', [$child, $photo]) }}"
                        alt="{{ $photo->title ?: 'Фотография ' . $child->name }}"
                        loading="lazy"
                        class="size-full object-cover transition duration-300 group-hover:scale-105">

                    <span class="absolute inset-0 flex items-center justify-center bg-black/0 text-white opacity-0 transition group-hover:bg-black/20 group-hover:opacity-100">
                        <span class="flex size-11 items-center justify-center rounded-full bg-black/40 backdrop-blur-sm">
                            <flux:icon.arrows-pointing-out class="size-5" />
                        </span>
                    </span>

                </button>

                {{-- Информация о фотографии --}}
                <div class="shrink-0 space-y-3 p-4">

                    @if ($photo->title)
                    <p class="line-clamp-2 text-sm font-semibold leading-5 text-app-text">
                        {{ $photo->title }}
                    </p>
                    @endif

                    @if ($photo->description)
                    <p class="line-clamp-3 text-sm leading-5 text-app-text-muted">
                        {{ $photo->description }}
                    </p>
                    @endif

                    {{-- Дата и место --}}
                    <div class="space-y-2 text-xs text-app-text-muted">

                        <span class="flex items-center gap-1.5">
                            <flux:icon.calendar class="size-3.5 shrink-0" />
                            {{ ($photo->taken_at ?? $photo->created_at)->format('d.m.Y') }}
                        </span>

                        @if ($photo->location)
                        <span class="flex items-start gap-1.5">
                            <flux:icon.map-pin class="mt-0.5 size-3.5 shrink-0" />
                            <span class="line-clamp-2">
                                {{ $photo->location }}
                            </span>
                        </span>
                        @endif

                    </div>

                    {{-- Кнопки управления --}}
                    @can('update', $child)
                    <div class="flex gap-2 border-t border-app-border pt-2">

                        <flux:button
                            type="button"
                            wire:click="editPhoto({{ $photo->id }})"
                            variant="ghost"
                            size="sm"
                            icon="pencil"
                            class="flex-1">
                            Редактировать
                        </flux:button>

                        <flux:button
                            type="button"
                            wire:click="confirmDeletePhoto({{ $photo->id }})"
                            variant="ghost"
                            size="sm"
                            icon="trash"
                            class="flex-1 text-red-600 hover:text-red-700">
                            Удалить
                        </flux:button>

                    </div>
                    @endcan

                </div>

            </article>
            @endforeach
            {{-- Пагинация фотографий --}}
            @if ($this->paginatedChildPhotos->hasPages())
            <div class="mt-6">
                {{ $this->paginatedChildPhotos->links() }}
            </div>
            @endif
        </div>

        @else

        <div class="app-card flex flex-col items-center justify-center gap-4 py-12 text-center">

            <div class="flex size-16 items-center justify-center rounded-3xl bg-violet-50 text-violet-700">
                <flux:icon.camera class="size-8" />
            </div>

            <div class="max-w-md space-y-2">
                <flux:heading size="lg">
                    Здесь пока нет фотографий
                </flux:heading>

                <flux:text>
                    Добавьте первые фотографии {{ $child->name }}.
                    Здесь будет собираться история взросления и памятных моментов.
                </flux:text>
            </div>

        </div>

        @endif

    </section>
    <flux:modal wire:model="showEditModal" class="md:w-[500px]">
        <form wire:submit="updatePhoto" class="space-y-5">

            <div class="space-y-2">
                <flux:heading size="lg">
                    Редактирование фотографии
                </flux:heading>

                <flux:text>
                    Измените информацию о фотографии. Само изображение останется без изменений.
                </flux:text>
            </div>

            <div class="space-y-1">
                <flux:label for="edit-photo-title">
                    Название
                </flux:label>

                <input
                    id="edit-photo-title"
                    type="text"
                    wire:model="editPhotoDetails.title"
                    maxlength="100"
                    placeholder="Например, Первый день в садике"
                    class="w-full rounded-lg border border-app-border bg-app-surface px-3 py-2 text-sm text-app-text focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">

                @error('editPhotoDetails.title')
                <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1">
                <flux:label for="edit-photo-description">
                    Описание
                </flux:label>

                <textarea
                    id="edit-photo-description"
                    wire:model="editPhotoDetails.description"
                    maxlength="300"
                    rows="3"
                    placeholder="Расскажите об этом моменте..."
                    class="w-full rounded-lg border border-app-border bg-app-surface px-3 py-2 text-sm text-app-text focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"></textarea>

                @error('editPhotoDetails.description')
                <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1">
                <flux:label for="edit-photo-location">
                    Место
                </flux:label>

                <input
                    id="edit-photo-location"
                    type="text"
                    wire:model="editPhotoDetails.location"
                    maxlength="120"
                    placeholder="Например, Сочи"
                    class="w-full rounded-lg border border-app-border bg-app-surface px-3 py-2 text-sm text-app-text focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">

                @error('editPhotoDetails.location')
                <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1">
                <flux:label for="edit-photo-date">
                    Дата съёмки
                </flux:label>

                <input
                    id="edit-photo-date"
                    type="date"
                    wire:model="editPhotoDetails.taken_at"
                    class="w-full rounded-lg border border-app-border bg-app-surface px-3 py-2 text-sm text-app-text focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">

                @error('editPhotoDetails.taken_at')
                <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <flux:button
                    type="button"
                    variant="ghost"
                    wire:click="closeEditModal"
                    wire:loading.attr="disabled"
                    wire:target="updatePhoto">
                    Отмена
                </flux:button>

                <flux:button
                    type="submit"
                    variant="primary"
                    wire:loading.attr="disabled"
                    wire:target="updatePhoto">

                    <span wire:loading.remove wire:target="updatePhoto">
                        Сохранить
                    </span>

                    <span wire:loading wire:target="updatePhoto">
                        Сохранение...
                    </span>

                </flux:button>
            </div>

        </form>
    </flux:modal>

    {{-- Подтверждение удаления фотографии --}}
    <flux:modal wire:model="showDeleteModal" class="md:w-[420px]">

        <div class="space-y-5">

            <div class="flex items-start gap-3">

                <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                    <flux:icon.trash class="size-6" />
                </div>

                <div class="space-y-2">
                    <flux:heading size="lg">
                        Удалить фотографию?
                    </flux:heading>

                    <flux:text>
                        Фотография исчезнет из фотоистории ребёнка.
                        Её можно будет восстановить в будущем, если мы добавим такую возможность.
                    </flux:text>
                </div>

            </div>

            <div class="flex justify-end gap-2 pt-2">

                <flux:button
                    type="button"
                    variant="ghost"
                    wire:click="closeDeleteModal"
                    wire:loading.attr="disabled"
                    wire:target="deletePhoto">
                    Отмена
                </flux:button>

                <flux:button
                    type="button"
                    variant="danger"
                    wire:click="deletePhoto"
                    wire:loading.attr="disabled"
                    wire:target="deletePhoto">

                    <span wire:loading.remove wire:target="deletePhoto">
                        Удалить фотографию
                    </span>

                    <span wire:loading wire:target="deletePhoto">
                        Удаляем...
                    </span>

                </flux:button>

            </div>

        </div>

    </flux:modal>

    {{-- Просмотр фотографии --}}
    <flux:modal
        wire:model="showPhotoViewer"
        class="!w-[95vw] !max-w-6xl">

        @if ($viewingPhotoId && $photo = $this->childPhotos->firstWhere('id', $viewingPhotoId))

        <div class="w-full min-w-0 space-y-4">

            {{-- Заголовок и счётчик --}}
            <div class="flex items-center justify-between gap-3 pr-8">
                <flux:heading size="lg">
                    Просмотр фотографии
                </flux:heading>

                <span class="shrink-0 text-sm text-zinc-500">
                    {{ $this->childPhotos->search(fn ($item) => $item->id === $viewingPhotoId) + 1 }}
                    из
                    {{ $this->childPhotos->count() }}
                </span>
            </div>

            {{-- Фиксированная область фотографии --}}
            <div class="relative flex h-[70vh] min-h-[320px] max-h-[720px] items-center justify-center overflow-hidden rounded-xl bg-black">

                <img
                    wire:key="viewer-photo-{{ $photo->id }}"
                    src="{{ route('children.photos.image', [$child, $photo]) }}"
                    alt="{{ $photo->title ?: 'Фотография ' . $child->name }}"
                    class="h-full w-full object-contain photo-viewer-enter">

                {{-- Предыдущая фотография --}}
                @if ($this->childPhotos->count() > 1)
                <button
                    type="button"
                    wire:click="previousPhoto"
                    aria-label="Предыдущая фотография"
                    class="absolute left-3 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 text-white shadow-lg backdrop-blur-sm transition hover:bg-black/75">
                    <flux:icon.chevron-left class="size-6" />
                </button>

                {{-- Следующая фотография --}}
                <button
                    type="button"
                    wire:click="nextPhoto"
                    aria-label="Следующая фотография"
                    class="absolute right-3 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 text-white shadow-lg backdrop-blur-sm transition hover:bg-black/75">
                    <flux:icon.chevron-right class="size-6" />
                </button>
                @endif

                {{-- Информация о фотографии --}}
                @if ($photo->title || $photo->description || $photo->location || $photo->taken_at)
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/90 via-black/60 to-transparent p-5 pt-16 text-white">

                    @if ($photo->title)
                    <div class="text-lg font-semibold">
                        {{ $photo->title }}
                    </div>
                    @endif

                    @if ($photo->description)
                    <div class="mt-1 max-w-2xl text-sm text-white/90">
                        {{ $photo->description }}
                    </div>
                    @endif

                    <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-white/80">

                        @if ($photo->location)
                        <span class="inline-flex items-center gap-1.5">
                            <flux:icon.map-pin class="size-4" />
                            {{ $photo->location }}
                        </span>
                        @endif

                        @if ($photo->taken_at || $photo->created_at)
                        <span class="inline-flex items-center gap-1.5">
                            <flux:icon.calendar class="size-4" />
                            {{ ($photo->taken_at ?? $photo->created_at)->format('d.m.Y') }}
                        </span>
                        @endif

                    </div>
                </div>
                @endif

            </div>

            {{-- Лента миниатюр --}}
            @if ($this->childPhotos->count() > 1)
            <div
                class="flex gap-2 overflow-x-auto px-1 pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                @wheel.prevent="$el.scrollLeft += $event.deltaY">

                @foreach ($this->childPhotos as $thumbnail)
                <button
                    type="button"
                    wire:key="viewer-thumbnail-{{ $thumbnail->id }}"
                    wire:click="viewPhoto({{ $thumbnail->id }})"
                    aria-label="Показать фотографию {{ $loop->iteration }}"
                    @class([ 'relative h-16 w-20 shrink-0 overflow-hidden rounded-lg border-2 transition' , 'border-violet-500 ring-2 ring-violet-200'=> $thumbnail->id === $viewingPhotoId,
                    'border-transparent opacity-60 hover:opacity-100' => $thumbnail->id !== $viewingPhotoId,
                    ])>
                    <img
                        src="{{ route('children.photos.image', [$child, $thumbnail]) }}"
                        alt="{{ $thumbnail->title ?: 'Миниатюра фотографии' }}"
                        loading="lazy"
                        class="size-full object-cover">
                </button>
                @endforeach

            </div>
            @endif

        </div>

        @endif

    </flux:modal>
</div>