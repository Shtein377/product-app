<?php

use App\Models\Child;
use App\Support\ChildAge;
use Livewire\Component;

new class extends Component {
    public Child $child;

    public function mount(Child $child): void
    {
        $this->authorize('view', $child);

        $this->child = $child;
    }

    public function getAgeLabelProperty(): string
    {
        return ChildAge::label($this->child);
    }
};
?>

<div class="mx-auto w-full max-w-7xl space-y-6">

    {{-- Шапка --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div class="space-y-1">
            <flux:heading size="xl">
                Здоровье
            </flux:heading>

            <flux:text>
                {{ $child->name }} · {{ $this->ageLabel }}
            </flux:text>
        </div>

        <a href="{{ route('children.show', $child) }}" wire:navigate
            class="inline-flex items-center gap-2 self-start rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
            <flux:icon.arrow-left class="size-4" />
            К профилю
        </a>

    </div>

    {{-- Режим и повседневное наблюдение --}}
    <section class="space-y-4">

        <div>
            <flux:heading size="lg">
                Режим и повседневное наблюдение
            </flux:heading>

            <flux:text class="mt-1">
                Повседневные записи о сне, питании и привычках ребёнка.
            </flux:text>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

            {{-- Сон --}}
            <a href="{{ route('children.health.sleep', $child) }}" wire:navigate
                class="app-card app-card-interactive flex min-h-44 flex-col gap-4">
                <div class="flex size-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <flux:icon.plus class="size-6" />
                </div>

                <div class="space-y-1">
                    <flux:heading size="base">
                        Сон
                    </flux:heading>

                    <flux:text class="text-sm">
                        Дневной и ночной сон, продолжительность отдыха и ночные пробуждения.
                    </flux:text>
                </div>

                <div class="mt-auto">
                    <span class="text-sm font-medium text-brand">
                        Открыть
                    </span>
                </div>
            </a>


            {{-- Кормление --}}
            <a href="{{ route('children.health.feeding', $child) }}" wire:navigate
                class="app-card app-card-interactive flex min-h-44 flex-col gap-4">

                <div class="flex size-11 items-center justify-center rounded-xl bg-orange-50 text-orange-600">
                    <flux:icon.plus class="size-6" />
                </div>

                <div class="space-y-1">
                    <flux:heading size="base">
                        Кормление
                    </flux:heading>

                    <flux:text class="text-sm">
                        Грудное вскармливание, смесь, прикорм и обычные приёмы пищи.
                    </flux:text>
                </div>

                <div class="mt-auto">
                    <span class="text-sm font-medium text-brand">
                        Открыть
                    </span>
                </div>
            </a>

        </div>

    </section>


    {{-- Основные разделы здоровья --}}
    <section class="space-y-4">

        <div>
            <flux:heading size="lg">
                Здоровье ребёнка
            </flux:heading>

            <flux:text class="mt-1">
                Медицинские сведения и важные записи
            </flux:text>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

            {{-- Медицинская история --}}
            <a href="{{ route('children.health.medical-records', $child) }}" wire:navigate
                class="app-card app-card-interactive flex min-h-44 flex-col gap-4">

                <div class="flex size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <flux:icon.plus class="size-6" />
                </div>

                <div class="space-y-1">
                    <flux:heading size="base">
                        Медицинская история
                    </flux:heading>

                    <flux:text class="text-sm">
                        Заболевания, обследования, посещения врачей и другие медицинские события.
                    </flux:text>
                </div>

                <div class="mt-auto">
                    <span class="text-sm font-medium text-brand">
                        Открыть
                    </span>
                </div>

            </a>


            {{-- Прививки --}}
            <div class="app-card flex min-h-44 flex-col gap-4">
                <div class="flex size-11 items-center justify-center rounded-xl bg-growth-50 text-growth-600">
                    <flux:icon.plus class="size-6" />
                </div>

                <div class="space-y-1">
                    <flux:heading size="base">
                        Прививки
                    </flux:heading>

                    <flux:text class="text-sm">
                        История вакцинации, даты прививок и запланированные процедуры.
                    </flux:text>
                </div>

                <div class="mt-auto">
                    <span class="text-sm text-gray-400">
                        В планах
                    </span>
                </div>
            </div>


            {{-- Лекарства --}}
            <div class="app-card flex min-h-44 flex-col gap-4">
                <div class="flex size-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                    <flux:icon.plus class="size-6" />
                </div>

                <div class="space-y-1">
                    <flux:heading size="base">
                        Лекарства
                    </flux:heading>

                    <flux:text class="text-sm">
                        Назначения врачей, принимаемые препараты и история приёма.
                    </flux:text>
                </div>

                <div class="mt-auto">
                    <span class="text-sm text-gray-400">
                        В планах
                    </span>
                </div>
            </div>


            {{-- Особенности здоровья --}}
            <div class="app-card flex min-h-44 flex-col gap-4">
                <div class="flex size-11 items-center justify-center rounded-xl bg-coral-50 text-coral-600">
                    <flux:icon.plus class="size-6" />
                </div>

                <div class="space-y-1">
                    <flux:heading size="base">
                        Особенности здоровья
                    </flux:heading>

                    <flux:text class="text-sm">
                        Аллергии, хронические состояния и другие важные особенности.
                    </flux:text>
                </div>

                <div class="mt-auto">
                    <span class="text-sm text-gray-400">
                        В планах
                    </span>
                </div>
            </div>


            {{-- Зубы --}}
            <div class="app-card flex min-h-44 flex-col gap-4">
                <div class="flex size-11 items-center justify-center rounded-xl bg-sun-50 text-amber-600">
                    <flux:icon.plus class="size-6" />
                </div>

                <div class="space-y-1">
                    <flux:heading size="base">
                        Зубы
                    </flux:heading>

                    <flux:text class="text-sm">
                        Прорезывание, выпадение молочных зубов, появление постоянных и визиты к стоматологу.
                    </flux:text>
                </div>

                <div class="mt-auto">
                    <span class="text-sm text-gray-400">
                        В планах
                    </span>
                </div>
            </div>

        </div>

    </section>





    {{-- Возврат к профилю --}}
    <div class="border-t border-gray-200 pt-5">
        <a href="{{ route('children.show', $child) }}" wire:navigate
            class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 transition hover:text-gray-900">
            <flux:icon.arrow-left class="size-4" />
            Вернуться к профилю ребёнка
        </a>
    </div>

</div>