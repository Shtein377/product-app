<?php

use App\Models\Child;
use App\Models\GrowthMeasurement;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function measurements()
    {
        return $this->child
            ->growthMeasurements()
            ->orderByDesc('measured_at')
            ->orderByDesc('id')
            ->get();
    }
    public Child $child;

    public string $measuredAt = '';

    public ?string $heightCm = null;

    public ?string $weightKg = null;

    public ?string $headCircumferenceCm = null;

    public ?string $measurementNotes = null;

    public bool $showSuccessModal = false;

    public function mount(Child $child): void
    {
        $this->authorize('view', $child);

        $this->child = $child;

        $this->measuredAt = now()->toDateString();
    }



    public function delete()
    {
        $this->authorize('delete', $this->child);

        $this->child->delete();

        session()->flash('success', 'Профиль ребёнка удалён.');

        return $this->redirectRoute('children.index');
    }

    public function saveMeasurement(): void
    {
        $this->authorize('create', [GrowthMeasurement::class, $this->child]);

        $validated = $this->validate([
            'measuredAt' => ['required', 'date', 'before_or_equal:today'],

            'heightCm' => ['nullable', 'numeric', 'min:20', 'max:250', 'required_without_all:weightKg,headCircumferenceCm'],

            'weightKg' => ['nullable', 'numeric', 'min:0.1', 'max:300', 'required_without_all:heightCm,headCircumferenceCm'],

            'headCircumferenceCm' => ['nullable', 'numeric', 'min:20', 'max:70', 'required_without_all:heightCm,weightKg'],

            'measurementNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        $measurement = $this->child->growthMeasurements()->make([
            'measured_at' => $validated['measuredAt'],
            'height_cm' => $validated['heightCm'],
            'weight_kg' => $validated['weightKg'],
            'head_circumference_cm' => $validated['headCircumferenceCm'],
            'notes' => $validated['measurementNotes'],
        ]);

        $measurement->created_by = Auth::id();
        $measurement->save();

        $this->showSuccessModal = true;

        $this->reset([
            'heightCm',
            'weightKg',
            'headCircumferenceCm',
            'measurementNotes',
        ]);

        $this->resetValidation();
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

    @can('create', [GrowthMeasurement::class, $child])
    <flux:card class="space-y-4">

        <flux:heading size="lg">
            Добавить измерение
        </flux:heading>

        <form wire:submit="saveMeasurement" class="space-y-4">

            <flux:input
                wire:model="measuredAt"
                type="date"
                label="Дата измерения" />

            <div class="grid gap-4 sm:grid-cols-2">

                <flux:input
                    wire:model="heightCm"
                    type="number"
                    step="0.1"
                    min="20"
                    max="250"
                    label="Рост (см)"
                    placeholder="Например, 105.5" />

                <flux:input
                    wire:model="weightKg"
                    type="number"
                    step="0.01"
                    min="0.1"
                    max="300"
                    label="Вес (кг)"
                    placeholder="Например, 18.25" />

                <flux:input
                    wire:model="headCircumferenceCm"
                    type="number"
                    step="0.1"
                    min="20"
                    max="70"
                    label="Окружность головы (см)"
                    placeholder="Например, 51.0" />

            </div>

            <flux:textarea
                wire:model="measurementNotes"
                label="Примечание"
                placeholder="Дополнительная информация об измерении..."
                rows="3" />

            <div class="flex justify-end">

                <flux:button
                    type="submit"
                    variant="primary"
                    icon="plus">
                    Сохранить измерение
                </flux:button>

            </div>

        </form>

    </flux:card>
    @endcan

    <flux:card class="space-y-4">

        <flux:heading size="lg">
            История измерений
        </flux:heading>

        @forelse ($this->measurements as $measurement)

        <div class="rounded-lg border border-zinc-200 p-4 space-y-3">

            <div class="flex items-center justify-between">
                <flux:heading size="sm">
                    {{ $measurement->measured_at->format('d.m.Y') }}
                </flux:heading>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">

                @if ($measurement->height_cm !== null)
                <div>
                    <flux:text class="text-zinc-500">
                        Рост
                    </flux:text>
                    <flux:text class="font-medium">
                        {{ $measurement->height_cm }} см
                    </flux:text>
                </div>
                @endif

                @if ($measurement->weight_kg !== null)
                <div>
                    <flux:text class="text-zinc-500">
                        Вес
                    </flux:text>
                    <flux:text class="font-medium">
                        {{ $measurement->weight_kg }} кг
                    </flux:text>
                </div>
                @endif

                @if ($measurement->head_circumference_cm !== null)
                <div>
                    <flux:text class="text-zinc-500">
                        Окружность головы
                    </flux:text>
                    <flux:text class="font-medium">
                        {{ $measurement->head_circumference_cm }} см
                    </flux:text>
                </div>
                @endif

            </div>

            @if ($measurement->notes)
            <div>
                <flux:text class="text-zinc-500">
                    Примечание
                </flux:text>
                <flux:text>
                    {{ $measurement->notes }}
                </flux:text>
            </div>
            @endif

        </div>

        @empty

        <flux:text class="text-zinc-500">
            Измерений пока нет. Добавьте первые данные о росте и весе ребёнка.
        </flux:text>

        @endforelse

    </flux:card>
    <flux:modal wire:model.self="showSuccessModal" class="md:w-96">

        <div class="space-y-4 text-center">

            <div class="flex justify-center">
                <flux:icon.check-circle class="size-12 text-green-600" />
            </div>

            <flux:heading size="lg">
                Измерение сохранено!
            </flux:heading>

            <flux:text>
                Данные успешно добавлены в историю измерений ребёнка.
            </flux:text>

            <div class="flex justify-center">
                <flux:modal.close>
                    <flux:button variant="primary">
                        Понятно
                    </flux:button>
                </flux:modal.close>
            </div>

        </div>

    </flux:modal>


</div>