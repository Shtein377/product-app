<?php

use App\Models\Child;
use App\Models\GrowthMeasurement;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Child $child;

    public string $measuredAt = '';

    public string $selectedMetric = 'height';

    public ?string $heightCm = null;

    public ?string $weightKg = null;

    public ?string $headCircumferenceCm = null;

    public ?string $measurementNotes = null;

    public bool $showSuccessModal = false;

    public string $successTitle = '';

    public string $successMessage = '';

    public bool $showEditModal = false;

    public bool $showDeleteModal = false;

    public ?int $deletingMeasurementId = null;

    public ?int $editingMeasurementId = null;

    public string $editMeasuredAt = '';

    public ?string $editHeightCm = null;

    public ?string $editWeightKg = null;

    public ?string $editHeadCircumferenceCm = null;

    public ?string $editMeasurementNotes = null;

    public function mount(Child $child): void
    {
        $this->authorize('view', $child);

        $this->child = $child;

        $this->measuredAt = now()->toDateString();
    }

    #[Computed]
    public function measurements()
    {
        return $this->child
            ->growthMeasurements()
            ->orderByDesc('measured_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Данные выбранного показателя для графика.
     */
    #[Computed]
    public function chartData(): array
    {
        $metrics = [
            'height' => [
                'column' => 'height_cm',
                'label' => 'Рост',
                'unit' => 'см',
            ],
            'weight' => [
                'column' => 'weight_kg',
                'label' => 'Вес',
                'unit' => 'кг',
            ],
            'head' => [
                'column' => 'head_circumference_cm',
                'label' => 'Окружность головы',
                'unit' => 'см',
            ],
        ];

        $metric = $metrics[$this->selectedMetric] ?? $metrics['height'];

        $measurements = $this->child
            ->growthMeasurements()
            ->whereNotNull($metric['column'])
            ->orderBy('measured_at')
            ->orderBy('id')
            ->get(['measured_at', $metric['column']]);

        $values = $measurements
            ->map(fn($measurement) => (float) $measurement->{$metric['column']})
            ->values()
            ->all();

        return [
            'labels' => $measurements
                ->map(fn($measurement) => $measurement->measured_at->format('d.m.Y'))
                ->values()
                ->all(),

            'values' => $values,

            'label' => $metric['label'],
            'unit' => $metric['unit'],

            'first' => $values[0] ?? null,
            'last' => $values ? $values[array_key_last($values)] : null,

            'change' => count($values) >= 2
                ? round($values[array_key_last($values)] - $values[0], 2)
                : null,
        ];
    }


    /**
     * Сбрасывает кэш и передаёт актуальные данные графику.
     */
    private function refreshChart(): void
    {
        unset($this->measurements, $this->chartData);

        $this->dispatch(
            'chart-updated',
            data: $this->chartData,
        );
    }

    public function updatedSelectedMetric(): void
    {
        unset($this->chartData);

        $this->dispatch(
            'chart-updated',
            data: $this->chartData,
        );
    }

    public function saveMeasurement(): void
    {
        $this->authorize('create', [GrowthMeasurement::class, $this->child]);

        $validated = $this->validate([
            'measuredAt' => [
                'required',
                'date',
                'after_or_equal:' . $this->child->birth_date->toDateString(),
                'before_or_equal:today',
            ],

            'heightCm' => [
                'nullable',
                'numeric',
                'min:20',
                'max:250',
                'required_without_all:weightKg,headCircumferenceCm',
            ],

            'weightKg' => [
                'nullable',
                'numeric',
                'min:0.1',
                'max:300',
                'required_without_all:heightCm,headCircumferenceCm',
            ],

            'headCircumferenceCm' => [
                'nullable',
                'numeric',
                'min:20',
                'max:70',
                'required_without_all:heightCm,weightKg',
            ],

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

        $this->successTitle = 'Измерение сохранено!';

        $this->successMessage = 'Данные успешно добавлены в историю измерений ребёнка.';

        $this->showSuccessModal = true;

        $this->reset([
            'heightCm',
            'weightKg',
            'headCircumferenceCm',
            'measurementNotes',
        ]);

        $this->resetValidation();

        $this->refreshChart();
    }


    public function openEditMeasurement(int $measurementId): void
    {
        $measurement = $this->child
            ->growthMeasurements()
            ->findOrFail($measurementId);

        $this->authorize('update', $measurement);

        $this->editingMeasurementId = $measurement->id;

        $this->editMeasuredAt = $measurement->measured_at->format('Y-m-d');
        $this->editHeightCm = $measurement->height_cm;
        $this->editWeightKg = $measurement->weight_kg;
        $this->editHeadCircumferenceCm = $measurement->head_circumference_cm;
        $this->editMeasurementNotes = $measurement->notes;

        $this->resetValidation();

        $this->showEditModal = true;
    }

    public function updateMeasurement(): void
    {
        if (!$this->editingMeasurementId) {
            abort(404);
        }

        $measurement = $this->child
            ->growthMeasurements()
            ->findOrFail($this->editingMeasurementId);

        $this->authorize('update', $measurement);

        $validated = $this->validate([
            'editMeasuredAt' => [
                'required',
                'date',
                'after_or_equal:' . $this->child->birth_date->toDateString(),
                'before_or_equal:today',
            ],

            'editHeightCm' => [
                'nullable',
                'numeric',
                'min:20',
                'max:250',
                'required_without_all:editWeightKg,editHeadCircumferenceCm',
            ],

            'editWeightKg' => [
                'nullable',
                'numeric',
                'min:0.1',
                'max:300',
                'required_without_all:editHeightCm,editHeadCircumferenceCm',
            ],

            'editHeadCircumferenceCm' => [
                'nullable',
                'numeric',
                'min:20',
                'max:70',
                'required_without_all:editHeightCm,editWeightKg',
            ],

            'editMeasurementNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        $measurement->update([
            'measured_at' => $validated['editMeasuredAt'],
            'height_cm' => $validated['editHeightCm'] ?: null,
            'weight_kg' => $validated['editWeightKg'] ?: null,
            'head_circumference_cm' => $validated['editHeadCircumferenceCm'] ?: null,
            'notes' => $validated['editMeasurementNotes'] ?: null,
        ]);

        $this->showEditModal = false;

        $this->successTitle = 'Изменения сохранены!';

        $this->successMessage = 'Данные измерения успешно обновлены.';

        $this->showSuccessModal = true;

        $this->reset([
            'editingMeasurementId',
            'editMeasuredAt',
            'editHeightCm',
            'editWeightKg',
            'editHeadCircumferenceCm',
            'editMeasurementNotes',
        ]);

        $this->resetValidation();

        $this->refreshChart();
    }
    /**
     * Открывает подтверждение удаления измерения.
     */
    public function confirmDeleteMeasurement(int $measurementId): void
    {
        $measurement = $this->child
            ->growthMeasurements()
            ->findOrFail($measurementId);

        $this->authorize('delete', $measurement);

        $this->deletingMeasurementId = $measurement->id;

        $this->showDeleteModal = true;
    }

    /**
     * Удаляет выбранное измерение.
     */
    public function deleteMeasurement(): void
    {
        if (!$this->deletingMeasurementId) {
            abort(404);
        }

        $measurement = $this->child
            ->growthMeasurements()
            ->findOrFail($this->deletingMeasurementId);

        $this->authorize('delete', $measurement);

        // Мягкое удаление записи.
        $measurement->delete();

        $this->showDeleteModal = false;

        $this->deletingMeasurementId = null;

        $this->successTitle = 'Измерение удалено!';

        $this->successMessage = 'Запись удалена из истории измерений.';

        $this->showSuccessModal = true;

        $this->refreshChart();
    }
};
?>

<div class="mx-auto max-w-5xl space-y-6 p-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div class="space-y-2">
            <flux:heading size="xl">
                Рост и развитие
            </flux:heading>

            <flux:text>
                {{ $child->name }}
            </flux:text>
        </div>

        <flux:button
            href="{{ route('children.show', $child) }}"
            variant="ghost"
            icon="arrow-left">
            К профилю ребёнка
        </flux:button>

    </div>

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


    <flux:card class="space-y-5">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <flux:heading size="lg">
                Динамика развития
            </flux:heading>

            <div class="flex flex-wrap gap-2">
                <flux:button
                    type="button"
                    size="sm"
                    variant="{{ $selectedMetric === 'height' ? 'primary' : 'ghost' }}"
                    wire:click="$set('selectedMetric', 'height')">
                    Рост
                </flux:button>

                <flux:button
                    type="button"
                    size="sm"
                    variant="{{ $selectedMetric === 'weight' ? 'primary' : 'ghost' }}"
                    wire:click="$set('selectedMetric', 'weight')">
                    Вес
                </flux:button>

                <flux:button
                    type="button"
                    size="sm"
                    variant="{{ $selectedMetric === 'head' ? 'primary' : 'ghost' }}"
                    wire:click="$set('selectedMetric', 'head')">
                    Голова
                </flux:button>
            </div>
        </div>

        <div
            x-data="growthChart(@js($this->chartData))"
            x-on:chart-updated.window="updateChart($event.detail.data)"
            wire:ignore
            class="relative h-72 w-full">
            <canvas x-ref="canvas"></canvas>
        </div>

        @if (count($this->chartData['values']) > 0)

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">

            <div class="rounded-lg border border-zinc-200 p-3">
                <flux:text class="text-zinc-500">Первое измерение</flux:text>
                <flux:heading size="lg">
                    {{ $this->chartData['first'] }} {{ $this->chartData['unit'] }}
                </flux:heading>
            </div>

            <div class="rounded-lg border border-zinc-200 p-3">
                <flux:text class="text-zinc-500">Последнее измерение</flux:text>
                <flux:heading size="lg">
                    {{ $this->chartData['last'] }} {{ $this->chartData['unit'] }}
                </flux:heading>
            </div>

            <div class="rounded-lg border border-zinc-200 p-3">
                <flux:text class="text-zinc-500">Изменение</flux:text>
                <flux:heading size="lg">
                    @if ($this->chartData['change'] !== null)
                    {{ $this->chartData['change'] > 0 ? '+' : '' }}{{ $this->chartData['change'] }}
                    {{ $this->chartData['unit'] }}
                    @else
                    —
                    @endif
                </flux:heading>
            </div>

            <div class="rounded-lg border border-zinc-200 p-3">
                <flux:text class="text-zinc-500">Последнее измерение</flux:text>
                <flux:heading size="lg">
                    {{ $this->chartData['labels'][count($this->chartData['labels']) - 1] }}
                </flux:heading>
            </div>

        </div>

        @else

        <flux:text class="text-zinc-500">
            Пока нет данных для построения графика по показателю
            «{{ mb_strtolower($this->chartData['label']) }}».
            Добавьте измерение с указанием этого показателя.
        </flux:text>

        @endif

    </flux:card>


    <flux:card class="space-y-4">

        <flux:heading size="lg">
            История измерений
        </flux:heading>

        @forelse ($this->measurements as $measurement)

        <div class="space-y-3 rounded-lg border border-zinc-200 p-4">

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                <flux:heading size="sm">
                    {{ $measurement->measured_at->format('d.m.Y') }}
                </flux:heading>

                <div class="flex items-center gap-2">

                    @can('update', $measurement)
                    <flux:button
                        type="button"
                        size="sm"
                        variant="ghost"
                        wire:click="openEditMeasurement({{ $measurement->id }})">
                        Изменить
                    </flux:button>
                    @endcan

                    @can('delete', $measurement)
                    <flux:button
                        type="button"
                        size="sm"
                        variant="ghost"
                        color="danger"
                        wire:click="confirmDeleteMeasurement({{ $measurement->id }})"
                        wire:loading.attr="disabled"
                        wire:target="confirmDeleteMeasurement">
                        Удалить
                    </flux:button>
                    @endcan

                </div>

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

    <flux:modal wire:model="showEditModal" class="md:w-[500px]">

        <div class="space-y-6">

            <div class="space-y-2">
                <flux:heading size="lg">
                    Редактирование измерения
                </flux:heading>

                <flux:text>
                    {{ $child->name }}
                </flux:text>
            </div>

            <form wire:submit="updateMeasurement" class="space-y-4">

                <flux:input
                    wire:model="editMeasuredAt"
                    type="date"
                    label="Дата измерения" />

                <flux:input
                    wire:model="editHeightCm"
                    type="number"
                    step="0.1"
                    min="20"
                    max="250"
                    label="Рост (см)"
                    placeholder="Например, 105.5" />

                <flux:input
                    wire:model="editWeightKg"
                    type="number"
                    step="0.01"
                    min="0.1"
                    max="300"
                    label="Вес (кг)"
                    placeholder="Например, 18.25" />

                <flux:input
                    wire:model="editHeadCircumferenceCm"
                    type="number"
                    step="0.1"
                    min="20"
                    max="70"
                    label="Окружность головы (см)"
                    placeholder="Например, 51.0" />

                <flux:textarea
                    wire:model="editMeasurementNotes"
                    label="Примечание"
                    placeholder="Дополнительная информация об измерении..."
                    rows="3" />

                <div class="flex justify-end gap-2">

                    <flux:modal.close>
                        <flux:button type="button" variant="ghost">
                            Отмена
                        </flux:button>
                    </flux:modal.close>

                    <flux:button
                        type="submit"
                        variant="primary">
                        Сохранить изменения
                    </flux:button>

                </div>

            </form>

        </div>

    </flux:modal>

    <flux:modal wire:model="showDeleteModal" class="md:w-[400px]">

        <div class="space-y-5">

            <div class="space-y-2">

                <flux:heading size="lg">
                    Удалить измерение?
                </flux:heading>

                <flux:text>
                    Запись будет удалена из истории измерений ребёнка.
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
                    wire:click="deleteMeasurement"
                    wire:loading.attr="disabled"
                    wire:target="deleteMeasurement">
                    Да, удалить
                </flux:button>

            </div>

        </div>

    </flux:modal>

    <flux:modal wire:model.self="showSuccessModal" class="md:w-96">

        <div class="space-y-4 text-center">

            <div class="flex justify-center">
                <flux:icon.check-circle class="size-12 text-green-600" />
            </div>

            <flux:heading size="lg">
                {{ $successTitle }}
            </flux:heading>

            <flux:text>
                {{ $successMessage }}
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