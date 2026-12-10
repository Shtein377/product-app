<?php

use App\Models\Child;
use Livewire\Component;

new class extends Component
{
    public Child $child;
    public bool $showDeleteModal = false;

    public function mount(Child $child): void
    {
        $this->authorize('view', $child);

        $this->child = $child;
    }

    public function delete()
    {
        $this->authorize('delete', $this->child);

        $this->child->delete();

        session()->flash('success', 'Профиль ребёнка удалён.');

        return $this->redirectRoute('children.index');
    }
};
?>

<div class="mx-auto w-full max-w-6xl space-y-8 p-4 sm:p-6">

    @if (session()->has('success'))
    <div
        x-data="{ show: true }"
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-init="setTimeout(() => show = false, 4000)"
        role="status"
        aria-live="polite"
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

    {{-- Шапка профиля ребёнка --}}
    <section class="app-card overflow-hidden">

        <div class="flex flex-col gap-6 sm:flex-row sm:items-center">

            {{-- Фотография или временный аватар --}}
            <div class="size-24 shrink-0 overflow-hidden rounded-3xl bg-brand-50 sm:size-32">

                @if ($child->avatar_path)
                <img
                    src="{{ route('children.avatar', $child) }}"
                    alt="Фотография {{ $child->name }}"
                    class="size-full object-cover">
                @else
                <div class="flex size-full items-center justify-center text-brand-600">
                    <span class="text-5xl font-semibold sm:text-6xl">
                        {{ mb_strtoupper(mb_substr($child->name, 0, 1)) }}
                    </span>
                </div>
                @endif

            </div>

            {{-- Основная информация --}}
            <div class="min-w-0 flex-1 space-y-2">

                <div class="flex flex-wrap items-center gap-2">
                    <flux:heading size="xl">
                        {{ $child->name }}
                    </flux:heading>

                    <span class="rounded-full bg-growth-50 px-3 py-1 text-xs font-medium text-growth-700">
                        Профиль ребёнка
                    </span>
                </div>

                <flux:text class="font-medium text-growth-700">
                    {{ \App\Support\ChildAge::label($child) }}
                </flux:text>

                <flux:text>
                    Дата рождения:
                    {{ $child->birth_date->format('d.m.Y') }}
                </flux:text>

                <flux:text>
                    {{ $child->gender === 'male' ? 'Мальчик' : 'Девочка' }}
                </flux:text>

            </div>

            {{-- Действия с профилем --}}
            <div class="flex flex-wrap gap-2 sm:justify-end">

                @can('update', $child)
                <flux:button
                    href="{{ route('children.edit', $child) }}"
                    variant="primary"
                    icon="pencil">
                    Редактировать
                </flux:button>
                @endcan

                @can('delete', $child)
                <flux:button
                    wire:click="$set('showDeleteModal', true)"
                    variant="ghost"
                    icon="trash"
                    class="text-red-600 hover:bg-red-50">
                    Удалить
                </flux:button>
                @endcan

            </div>

        </div>

    </section>


    {{-- Разделы профиля --}}
    <section class="space-y-4">

        <div class="space-y-1">
            <flux:heading size="lg">
                Разделы профиля
            </flux:heading>

            <flux:text>
                Всё самое важное о здоровье, развитии и взрослении ребёнка.
            </flux:text>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

            {{-- Рост и развитие --}}
            <a
                href="{{ route('children.growth', $child) }}"
                wire:navigate
                class="app-card app-card-interactive group flex min-h-44 flex-col gap-4 no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-growth-500 focus-visible:ring-offset-2">

                <div class="flex items-start justify-between">

                    <div class="flex size-12 items-center justify-center rounded-2xl bg-growth-50 text-growth-700">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="size-6"
                            aria-hidden="true">
                            <path d="M3 3v18h18" />
                            <path d="m7 14 4-4 4 3 6-7" />
                        </svg>

                    </div>

                    <span class="rounded-full bg-growth-50 px-2.5 py-1 text-xs font-medium text-growth-700">
                        Доступно
                    </span>

                </div>

                <div class="mt-auto space-y-1">
                    <h3 class="font-semibold text-app-text">
                        Рост и развитие
                    </h3>

                    <p class="text-sm text-app-text-muted">
                        Измерения, показатели и графики развития.
                    </p>

                    <p class="pt-2 text-sm font-medium text-growth-700 transition group-hover:translate-x-1">
                        Открыть раздел →
                    </p>
                </div>

            </a>


            {{-- Фотоистория --}}
            <a
                href="{{ route('children.photos', $child) }}"
                wire:navigate
                class="app-card app-card-interactive group flex min-h-44 flex-col gap-4 no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:ring-offset-2">

                <div class="flex items-start justify-between">

                    <div class="flex size-12 items-center justify-center rounded-2xl bg-violet-50 text-violet-700">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="size-6"
                            aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="3" />
                            <circle cx="8.5" cy="8.5" r="1.5" />
                            <path d="m21 15-5-5L5 21" />
                        </svg>

                    </div>

                    <span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-medium text-violet-700">
                        Доступно
                    </span>

                </div>

                <div class="mt-auto space-y-1">
                    <h3 class="font-semibold text-app-text">
                        Фотоистория
                    </h3>

                    <p class="text-sm text-app-text-muted">
                        Фотографии, памятные моменты и история взросления.
                    </p>

                    <p class="pt-2 text-sm font-medium text-violet-700 transition group-hover:translate-x-1">
                        Открыть раздел →
                    </p>
                </div>

            </a>


            {{-- Здоровье --}}
            <div class="app-card flex min-h-44 flex-col gap-4">

                <div class="flex items-start justify-between">

                    <div class="flex size-12 items-center justify-center rounded-2xl bg-coral-50 text-coral-700">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="size-6"
                            aria-hidden="true">
                            <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z" />
                            <path d="M3 12h5l2-3 3 6 2-3h6" />
                        </svg>

                    </div>

                    <span class="rounded-full bg-app-surface-muted px-2.5 py-1 text-xs font-medium text-app-text-muted">
                        В планах
                    </span>

                </div>

                <div class="mt-auto space-y-1">
                    <h3 class="font-semibold text-app-text">
                        Здоровье
                    </h3>

                    <p class="text-sm text-app-text-muted">
                        Медицинские сведения и важная информация о ребёнке.
                    </p>
                </div>

            </div>


            {{-- Документы --}}
            <div class="app-card flex min-h-44 flex-col gap-4">

                <div class="flex items-start justify-between">

                    <div class="flex size-12 items-center justify-center rounded-2xl bg-sun-50 text-sun-700">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="size-6"
                            aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                            <path d="M14 2v6h6" />
                            <path d="M8 13h8M8 17h8" />
                        </svg>

                    </div>

                    <span class="rounded-full bg-app-surface-muted px-2.5 py-1 text-xs font-medium text-app-text-muted">
                        В планах
                    </span>

                </div>

                <div class="mt-auto space-y-1">
                    <h3 class="font-semibold text-app-text">
                        Документы
                    </h3>

                    <p class="text-sm text-app-text-muted">
                        Хранение важных документов ребёнка.
                    </p>
                </div>

            </div>


            {{-- События и наблюдения --}}
            <a
                href="{{ route('children.journal', $child) }}"
                wire:navigate
                class="app-card app-card-interactive group flex min-h-44 flex-col gap-4 no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">

                <div class="flex items-start justify-between">

                    <div class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="size-6"
                            aria-hidden="true">
                            <rect x="3" y="4" width="18" height="17" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                            <path d="m9 16 2 2 4-4" />
                        </svg>

                    </div>

                    <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700">
                        Доступно
                    </span>

                </div>

                <div class="mt-auto space-y-1">
                    <h3 class="font-semibold text-app-text">
                        События и наблюдения
                    </h3>

                    <p class="text-sm text-app-text-muted">
                        Важные даты, заметки, достижения и наблюдения.
                    </p>

                    <p class="pt-2 text-sm font-medium text-brand-700 transition group-hover:translate-x-1">
                        Открыть раздел →
                    </p>
                </div>

            </a>

        </div>

    </section>


    {{-- Основная информация --}}
    <section class="app-card space-y-5">

        <div class="flex items-center gap-3">
            <div class="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <flux:icon.user class="size-5" />
            </div>

            <flux:heading size="lg">
                Основная информация
            </flux:heading>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

            <div class="space-y-1">
                <flux:text class="text-app-text-muted">
                    Имя
                </flux:text>

                <flux:text class="font-medium">
                    {{ $child->name }}
                </flux:text>
            </div>

            <div class="space-y-1">
                <flux:text class="text-app-text-muted">
                    Дата рождения
                </flux:text>

                <flux:text class="font-medium">
                    {{ $child->birth_date->format('d.m.Y') }}
                </flux:text>
            </div>

            <div class="space-y-1">
                <flux:text class="text-app-text-muted">
                    Пол
                </flux:text>

                <flux:text class="font-medium">
                    {{ $child->gender === 'male' ? 'Мальчик' : 'Девочка' }}
                </flux:text>
            </div>

        </div>

    </section>


    {{-- Данные при рождении --}}
    <section class="app-card space-y-5">

        <div class="flex items-center gap-3">
            <div class="flex size-11 items-center justify-center rounded-xl bg-growth-50 text-growth-700">
                <flux:icon.baby class="size-5" />
            </div>

            <flux:heading size="lg">
                Данные при рождении
            </flux:heading>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

            <div class="space-y-1">
                <flux:text class="text-app-text-muted">
                    Вес при рождении
                </flux:text>

                <flux:text class="font-medium">
                    {{ $child->birth_weight_g ? $child->birth_weight_g . ' г' : 'Не указан' }}
                </flux:text>
            </div>

            <div class="space-y-1">
                <flux:text class="text-app-text-muted">
                    Рост при рождении
                </flux:text>

                <flux:text class="font-medium">
                    {{ $child->birth_height_cm ? $child->birth_height_cm . ' см' : 'Не указан' }}
                </flux:text>
            </div>

            <div class="space-y-1">
                <flux:text class="text-app-text-muted">
                    Срок беременности
                </flux:text>

                <flux:text class="font-medium">
                    {{ $child->gestation_weeks ? $child->gestation_weeks . ' недель' : 'Не указан' }}
                </flux:text>
            </div>

        </div>

    </section>


    {{-- Медицинская информация --}}
    <section class="app-card space-y-5">

        <div class="flex items-center gap-3">
            <div class="flex size-11 items-center justify-center rounded-xl bg-coral-50 text-coral-700">
                <flux:icon.heart-pulse class="size-5" />
            </div>

            <flux:heading size="lg">
                Медицинская информация
            </flux:heading>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">

            <div class="space-y-1">
                <flux:text class="text-app-text-muted">
                    Группа крови
                </flux:text>

                <flux:text class="font-medium">
                    {{ $child->blood_type ?? 'Не указана' }}
                </flux:text>
            </div>

            <div class="space-y-1">
                <flux:text class="text-app-text-muted">
                    Резус-фактор
                </flux:text>

                <flux:text class="font-medium">
                    @if ($child->rh_factor === 'positive')
                    Положительный (+)
                    @elseif ($child->rh_factor === 'negative')
                    Отрицательный (-)
                    @else
                    Не указан
                    @endif
                </flux:text>
            </div>

            <div class="space-y-1 sm:col-span-2">
                <flux:text class="text-app-text-muted">
                    Аллергии
                </flux:text>

                <flux:text class="font-medium">
                    {{ $child->allergies ?: 'Не указаны' }}
                </flux:text>
            </div>

            <div class="space-y-1 sm:col-span-2">
                <flux:text class="text-app-text-muted">
                    Дополнительные заметки
                </flux:text>

                <flux:text class="font-medium">
                    {{ $child->notes ?: 'Нет заметок' }}
                </flux:text>
            </div>

        </div>

    </section>


    {{-- Возврат к списку детей --}}
    <div class="flex justify-start">

        <flux:button
            href="{{ route('children.index') }}"
            variant="ghost"
            icon="arrow-left">
            К списку детей
        </flux:button>

    </div>

    {{-- Подтверждение удаления профиля --}}
    <flux:modal wire:model="showDeleteModal" class="md:w-[400px]">

        <div class="space-y-5">

            <div class="space-y-2">

                <flux:heading size="lg">
                    Удалить профиль ребёнка?
                </flux:heading>

                <flux:text>
                    Профиль {{ $child->name }} будет скрыт из списка детей.
                    Вы уверены, что хотите продолжить?
                </flux:text>

            </div>

            <div class="flex justify-end gap-2">

                <flux:modal.close>
                    <flux:button type="button" variant="ghost">
                        Отмена
                    </flux:button>
                </flux:modal.close>

                <flux:button
                    type="button"
                    variant="danger"
                    wire:click="delete"
                    wire:loading.attr="disabled"
                    wire:target="delete">
                    Да, удалить профиль
                </flux:button>

            </div>

        </div>

    </flux:modal>

</div>