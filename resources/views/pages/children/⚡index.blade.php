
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

<div class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">

    {{-- Заголовок страницы --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div class="space-y-2">
            <flux:heading size="xl">
                Мои дети
            </flux:heading>

            <flux:text>
                Здесь находятся профили ваших детей,
                их данные и история развития.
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

    {{-- Список детей --}}
    @if ($this->children->isEmpty())

        {{-- Пустое состояние --}}
        <div class="app-card flex flex-col items-center gap-4 py-12 text-center">

            <div class="flex size-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                <flux:icon.users class="size-8" />
            </div>

            <div class="max-w-md space-y-2">

                <flux:heading size="lg">
                    Пока здесь никого нет
                </flux:heading>

                <flux:text>
                    Создайте первый профиль ребёнка,
                    чтобы начать вести семейную историю.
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

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

            @foreach ($this->children as $child)

                <x-child-card
                    :child="$child"
                    wire:key="child-{{ $child->id }}"
                />

            @endforeach

        </div>

    @endif

</div>
