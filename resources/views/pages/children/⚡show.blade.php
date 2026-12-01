
<?php

use App\Models\Child;
use Livewire\Component;

new class extends Component
{
    public Child $child;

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

<div class="mx-auto max-w-5xl space-y-6 p-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div class="space-y-2">
            <flux:heading size="xl">
                {{ $child->name }}
            </flux:heading>

            <flux:text>
                Профиль ребёнка
            </flux:text>
        </div>

        <div class="flex flex-wrap gap-2">

            <flux:button
                href="{{ route('children.growth', $child) }}"
                variant="primary">
                Рост и развитие
            </flux:button>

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
                    wire:click="delete"
                    wire:confirm="Вы действительно хотите удалить профиль ребёнка? Это действие скроет его из списка."
                    variant="ghost"
                    icon="trash"
                    class="text-red-600 hover:bg-red-50">
                    Удалить
                </flux:button>
            @endcan

            <flux:button
                href="{{ route('children.index') }}"
                variant="ghost"
                icon="arrow-left">
                К списку детей
            </flux:button>

        </div>

    </div>

    <flux:card class="space-y-4">

        <flux:heading size="lg">
            Основная информация
        </flux:heading>

        <div class="grid gap-4 sm:grid-cols-2">

            <div>
                <flux:text class="text-zinc-500">Имя</flux:text>
                <flux:text>{{ $child->name }}</flux:text>
            </div>

            <div>
                <flux:text class="text-zinc-500">Дата рождения</flux:text>
                <flux:text>
                    {{ $child->birth_date->format('d.m.Y') }}
                </flux:text>
            </div>

            <div>
                <flux:text class="text-zinc-500">Пол</flux:text>
                <flux:text>
                    {{ $child->gender === 'male' ? 'Мальчик' : 'Девочка' }}
                </flux:text>
            </div>

        </div>

    </flux:card>

    <flux:card class="space-y-4">

        <flux:heading size="lg">
            Данные при рождении
        </flux:heading>

        <div class="grid gap-4 sm:grid-cols-2">

            <div>
                <flux:text class="text-zinc-500">Вес при рождении</flux:text>
                <flux:text>
                    {{ $child->birth_weight_g ? $child->birth_weight_g . ' г' : 'Не указан' }}
                </flux:text>
            </div>

            <div>
                <flux:text class="text-zinc-500">Рост при рождении</flux:text>
                <flux:text>
                    {{ $child->birth_height_cm ? $child->birth_height_cm . ' см' : 'Не указан' }}
                </flux:text>
            </div>

            <div>
                <flux:text class="text-zinc-500">Срок беременности</flux:text>
                <flux:text>
                    {{ $child->gestation_weeks ? $child->gestation_weeks . ' недель' : 'Не указан' }}
                </flux:text>
            </div>

        </div>

    </flux:card>

    <flux:card class="space-y-4">

        <flux:heading size="lg">
            Медицинская информация
        </flux:heading>

        <div class="grid gap-4 sm:grid-cols-2">

            <div>
                <flux:text class="text-zinc-500">Группа крови</flux:text>
                <flux:text>
                    {{ $child->blood_type ?? 'Не указана' }}
                </flux:text>
            </div>

            <div>
                <flux:text class="text-zinc-500">Резус-фактор</flux:text>
                <flux:text>
                    @if ($child->rh_factor === 'positive')
                        Положительный (+)
                    @elseif ($child->rh_factor === 'negative')
                        Отрицательный (-)
                    @else
                        Не указан
                    @endif
                </flux:text>
            </div>

            <div class="sm:col-span-2">
                <flux:text class="text-zinc-500">Аллергии</flux:text>
                <flux:text>
                    {{ $child->allergies ?: 'Не указаны' }}
                </flux:text>
            </div>

            <div class="sm:col-span-2">
                <flux:text class="text-zinc-500">Дополнительные заметки</flux:text>
                <flux:text>
                    {{ $child->notes ?: 'Нет заметок' }}
                </flux:text>
            </div>

        </div>

    </flux:card>

</div>
