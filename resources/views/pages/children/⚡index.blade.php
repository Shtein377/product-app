<?php

use Livewire\Attributes\Computed;
use Livewire\Component;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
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

<div class="mx-auto max-w-5xl space-y-6 p-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div class="space-y-2">
            <flux:heading size="xl">Мои дети</flux:heading>

            <flux:text>
                Здесь находятся профили ваших детей,
                их данные и история развития.
            </flux:text>
        </div>

        <flux:button
            href="{{ route('children.create') }}"
            variant="primary"
            icon="plus">
            Добавить ребёнка
        </flux:button>

    </div>

    @if ($this->children->isEmpty())

    <div class="rounded-xl border border-dashed p-8 text-center space-y-3">
        <flux:heading size="lg">
            Пока здесь никого нет
        </flux:heading>

        <flux:text>
            Создайте первый профиль ребёнка,
            чтобы начать вести семейную историю.
        </flux:text>
    </div>

    @else

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

        @foreach ($this->children as $child)

       

            <a
                href="{{ route('children.show', $child) }}"
                wire:navigate
                class="block rounded-xl border p-5 space-y-3 transition
           hover:border-zinc-400 hover:shadow-md
           focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-zinc-400">
                <flux:heading size="lg">
                    {{ $child->name }}
                </flux:heading>

                <flux:text>
                    Дата рождения:
                    {{ $child->birth_date->format('d.m.Y') }}
                </flux:text>

                <flux:text>
                    Ваша роль:
                    {{ $child->pivot->role }}
                </flux:text>
            </a>

       

        @endforeach

    </div>

    @endif

</div>