
<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * Список детей текущего пользователя.
     */
    #[Computed]
    public function children()
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->children()
            ->orderBy('name')
            ->get();
    }
};
?>

<div class="mx-auto w-full max-w-6xl space-y-10 p-4 sm:p-6">

    {{-- Приветствие --}}
    <section class="space-y-2">
        <flux:heading size="xl">
            Добро пожаловать, {{ auth()->user()->name }}!
        </flux:heading>

        <flux:text>
            Ваше семейное пространство для заботы о здоровье,
            развитии и важных моментах взросления детей.
        </flux:text>
    </section>

    {{-- Дети --}}
    <section class="space-y-5">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

            <div class="space-y-1">
                <flux:heading size="lg">
                    Ваши дети
                </flux:heading>

                <flux:text>
                    Профили, данные и история развития.
                </flux:text>
            </div>

            <div class="flex flex-wrap items-center gap-3">

                <flux:button
                    href="{{ route('children.index') }}"
                    variant="ghost"
                    icon="users"
                >
                    Все дети
                </flux:button>

                <flux:button
                    href="{{ route('children.create') }}"
                    variant="primary"
                    icon="plus"
                >
                    Добавить ребёнка
                </flux:button>

            </div>

        </div>

        @if ($this->children->isEmpty())

            {{-- Если профилей пока нет --}}
            <div class="app-card flex flex-col items-center gap-4 py-10 text-center">

                <div class="flex size-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    <flux:icon.users class="size-8" />
                </div>

                <div class="max-w-md space-y-2">

                    <flux:heading size="lg">
                        Создайте первый профиль
                    </flux:heading>

                    <flux:text>
                        Добавьте ребёнка, чтобы хранить важные сведения,
                        следить за развитием и собирать семейную историю.
                    </flux:text>

                </div>

                <flux:button
                    href="{{ route('children.create') }}"
                    variant="primary"
                    icon="plus"
                >
                    Добавить ребёнка
                </flux:button>

            </div>

        @else

            {{-- Карточки детей --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

                @foreach ($this->children as $child)

                    <x-child-card
                        :child="$child"
                        wire:key="dashboard-child-{{ $child->id }}"
                    />

                @endforeach

            </div>

        @endif

    </section>

</div>
