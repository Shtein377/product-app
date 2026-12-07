<?php

use App\Models\Child;
use App\Livewire\Concerns\HandlesChildPhotos;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    use HandlesChildPhotos;

    public Child $child;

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

        session()->flash(
            'success',
            'Фотографии успешно добавлены в фотоисторию.'
        );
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

            <label
                for="child-photos"
                class="flex min-h-36 cursor-pointer flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed border-violet-200 bg-violet-50/50 p-6 text-center transition hover:border-violet-400 hover:bg-violet-50">

                <div class="flex size-12 items-center justify-center rounded-2xl bg-white text-violet-700 shadow-sm">
                    <flux:icon.cloud-arrow-up class="size-6" />
                </div>

                <div class="space-y-1">
                    <p class="font-medium text-app-text">
                        Нажмите, чтобы выбрать фотографии
                    </p>

                    <p class="text-sm text-app-text-muted">
                        Можно выбрать несколько файлов одновременно
                    </p>
                </div>

                <input
                    id="child-photos"
                    type="file"
                    wire:model="photos"
                    multiple
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only">
            </label>

            @error('photos')
            <p class="text-sm text-red-600">
                {{ $message }}
            </p>
            @enderror

            {{-- Выбранные фотографии --}}
            {{-- Выбранные фотографии --}}
            @if (count($photos))
            <div class="space-y-4">

                <p class="text-sm font-medium text-app-text">
                    Выбрано фотографий: {{ count($photos) }}
                </p>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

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
                    icon="arrow-up-tray">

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

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">

            @foreach ($this->childPhotos as $photo)
            <article
                wire:key="child-photo-{{ $photo->id }}"
                class="group overflow-hidden rounded-2xl border border-app-border bg-app-surface shadow-card transition hover:-translate-y-1 hover:shadow-card-hover">

                <div class="aspect-square overflow-hidden bg-app-surface-muted">

                    <img
                        src="{{ route('children.photos.image', [$child, $photo]) }}"
                        alt="{{ $photo->title ?: 'Фотография ' . $child->name }}"
                        loading="lazy"
                        class="size-full object-cover transition duration-300 group-hover:scale-105">

                </div>

                <div class="space-y-2 p-3">

                    @if ($photo->title)
                    <p class="line-clamp-2 text-sm font-semibold text-app-text">
                        {{ $photo->title }}
                    </p>
                    @endif

                    @if ($photo->description)
                    <p class="line-clamp-3 text-sm text-app-text-muted">
                        {{ $photo->description }}
                    </p>
                    @endif

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-app-text-muted">

                        <span class="inline-flex items-center gap-1">
                            <flux:icon.calendar class="size-3.5" />
                            {{ ($photo->taken_at ?? $photo->created_at)->format('d.m.Y') }}
                        </span>

                        @if ($photo->location)
                        <span class="inline-flex items-center gap-1">
                            <flux:icon.map-pin class="size-3.5" />
                            {{ $photo->location }}
                        </span>
                        @endif

                    </div>

                </div>

            </article>
            @endforeach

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

</div>