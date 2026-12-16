<?php

use App\Actions\Children\DeleteChildFeedingEntry;
use App\Actions\Children\SaveChildFeedingEntry;
use App\Actions\Children\UpdateChildFeedingEntry;
use App\Models\Child;
use App\Support\ChildAge;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Child $child;

    public string $selectedDate = '';

    public bool $showEntryModal = false;

    public bool $showDeleteModal = false;

    public ?int $deletingEntryId = null;

    public ?int $editingEntryId = null;

    public array $entryForm = [
        'type' => 'breastfeeding',
        'fed_at' => '',
        'duration_minutes' => '',
        'breast_side' => '',
        'amount_ml' => '',
        'food_name' => '',
        'quantity_value' => '',
        'quantity_unit' => '',
        'meal_type' => '',
        'reaction' => '',
        'notes' => '',
    ];

    public function mount(Child $child): void
    {
        Gate::authorize('view', $child);

        $this->child = $child;

        $this->selectedDate = CarbonImmutable::now(
            Auth::user()->timezone ?: config('app.timezone')
        )->toDateString();
    }

    #[Computed]
    public function ageLabel(): string
    {
        return ChildAge::label($this->child);
    }

    #[Computed]
    public function canManage(): bool
    {
        return Gate::allows('update', $this->child);
    }

    #[Computed]
    public function timezone(): string
    {
        return Auth::user()->timezone ?: config('app.timezone');
    }

    #[Computed]
    public function entries()
    {
        $start = CarbonImmutable::parse(
            $this->selectedDate,
            $this->timezone,
        )->startOfDay()->utc();

        $end = CarbonImmutable::parse(
            $this->selectedDate,
            $this->timezone,
        )->addDay()->startOfDay()->utc();

        return $this->child->feedingEntries()
            ->where('fed_at', '>=', $start)
            ->where('fed_at', '<', $end)
            ->orderByDesc('fed_at')
             ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    #[Computed]
    public function summary(): array
    {
        $entries = $this->entries;

        return [
            'count' => $entries->count(),

            'bottle_amount' => $entries
                ->whereIn('type', ['expressed_milk', 'formula'])
                ->sum('amount_ml'),
        ];
    }

    public function previousDate(): void
    {
        $this->selectedDate = CarbonImmutable::parse(
            $this->selectedDate,
            $this->timezone,
        )->subDay()->toDateString();
    }

    public function nextDate(): void
    {
        $nextDate = CarbonImmutable::parse(
            $this->selectedDate,
            $this->timezone,
        )->addDay()->toDateString();

        $today = CarbonImmutable::now($this->timezone)->toDateString();

        if ($nextDate <= $today) {
            $this->selectedDate = $nextDate;
        }
    }

    public function openCreateModal(string $type = 'breastfeeding'): void
    {
        abort_unless($this->canManage, 403);

        $allowedTypes = [
            'breastfeeding',
            'expressed_milk',
            'formula',
            'complementary_food',
            'meal',
        ];

        $this->resetValidation();

        $this->editingEntryId = null;

        $this->entryForm = [
            'type' => in_array($type, $allowedTypes, true)
                ? $type
                : 'breastfeeding',
            'fed_at' => CarbonImmutable::now($this->timezone)
                ->format('Y-m-d\TH:i'),
            'duration_minutes' => '',
            'breast_side' => '',
            'amount_ml' => '',
            'food_name' => '',
            'quantity_value' => '',
            'quantity_unit' => '',
            'meal_type' => '',
            'reaction' => '',
            'notes' => '',
        ];

        $this->showEntryModal = true;
    }

    public function openEditModal(int $entryId): void
    {
        abort_unless($this->canManage, 403);

        $entry = $this->child->feedingEntries()
            ->findOrFail($entryId);

        $fedAt = CarbonImmutable::instance($entry->fed_at)
            ->setTimezone($this->timezone);

        $this->resetValidation();

        $this->editingEntryId = $entry->id;

        $this->entryForm = [
            'type' => $entry->type,
            'fed_at' => $fedAt->format('Y-m-d\TH:i'),
            'duration_minutes' => $entry->duration_minutes === null
                ? ''
                : (string) $entry->duration_minutes,
            'breast_side' => $entry->breast_side ?? '',
            'amount_ml' => $entry->amount_ml === null
                ? ''
                : (string) $entry->amount_ml,
            'food_name' => $entry->food_name ?? '',
            'quantity_value' => $entry->quantity_value === null
                ? ''
                : (string) $entry->quantity_value,
            'quantity_unit' => $entry->quantity_unit ?? '',
            'meal_type' => $entry->meal_type ?? '',
            'reaction' => $entry->reaction ?? '',
            'notes' => $entry->notes ?? '',
        ];

        $this->showEntryModal = true;
    }

    public function saveEntry(
        SaveChildFeedingEntry $saveAction,
        UpdateChildFeedingEntry $updateAction,
    ): void {
        abort_unless($this->canManage, 403);

        $this->resetValidation();

        try {
            if ($this->editingEntryId) {
                $entry = $this->child->feedingEntries()
                    ->findOrFail($this->editingEntryId);

                $updateAction->execute(
                    $this->child,
                    $entry,
                    Auth::user(),
                    $this->entryForm,
                );
            } else {
                $saveAction->execute(
                    $this->child,
                    Auth::user(),
                    $this->entryForm,
                );
            }
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $errorKey = array_key_exists($field, $this->entryForm)
                    ? 'entryForm.' . $field
                    : 'entryForm.general';

                foreach ($messages as $message) {
                    $this->addError($errorKey, $message);
                }
            }

            return;
        }

        $this->showEntryModal = false;
        $this->editingEntryId = null;

        unset($this->entries, $this->summary);

        session()->flash(
            'success',
            'Запись о кормлении успешно сохранена.',
        );
    }

    public function closeEntryModal(): void
    {
        $this->showEntryModal = false;
        $this->editingEntryId = null;

        $this->resetValidation();
    }

    public function confirmDeleteEntry(int $entryId): void
    {
        abort_unless($this->canManage, 403);

        $this->child->feedingEntries()->findOrFail($entryId);

        $this->deletingEntryId = $entryId;
        $this->showDeleteModal = true;
    }

    public function deleteConfirmedEntry(): void
    {
        abort_unless($this->canManage, 403);

        if (!$this->deletingEntryId) {
            return;
        }

        $entry = $this->child->feedingEntries()
            ->findOrFail($this->deletingEntryId);

        app(DeleteChildFeedingEntry::class)->execute(
            $this->child,
            $entry,
            Auth::user(),
        );

        $this->showDeleteModal = false;
        $this->deletingEntryId = null;

        unset($this->entries, $this->summary);

        session()->flash(
            'success',
            'Запись о кормлении удалена.',
        );
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingEntryId = null;
    }
};
?>

<div>
<div class="space-y-6">

    {{-- Уведомление об успехе --}}
    @if (session()->has('success'))
        <div
            x-data="{ show: true }"
            x-show="show"
            x-transition
            x-init="setTimeout(() => show = false, 4000)"
            class="fixed right-4 top-4 z-50 flex max-w-md items-center gap-3 rounded-xl border border-emerald-200 bg-white px-4 py-3 shadow-lg"
        >
            <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <flux:icon.check-circle class="size-5" />
            </div>

            <p class="flex-1 text-sm font-medium text-gray-700">
                {{ session('success') }}
            </p>

            <button
                type="button"
                @click="show = false"
                class="text-xl leading-none text-gray-400 transition hover:text-gray-700"
            >
                ×
            </button>
        </div>
    @endif

    {{-- Заголовок --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-2">
            <a
                href="{{ route('children.health', $child) }}"
                wire:navigate
                class="inline-flex items-center gap-2 text-sm font-medium text-gray-500 transition hover:text-brand"
            >
                <flux:icon.arrow-left class="size-4" />
                Здоровье ребёнка
            </a>

            <div>
                <flux:heading size="xl">
                    Кормление
                </flux:heading>

                <flux:text class="mt-1">
                    {{ $child->name }} · {{ $this->ageLabel }}
                </flux:text>
            </div>
        </div>

        @if ($this->canManage)
            <flux:button
                variant="primary"
                wire:click="openCreateModal"
            >
                Добавить запись
            </flux:button>
        @endif
    </div>

    {{-- Выбор даты --}}
    <div class="app-card flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="base">
                История за день
            </flux:heading>

            <flux:text class="mt-1 text-sm">
                Выберите дату, чтобы посмотреть записи о кормлении.
            </flux:text>
        </div>

        <div class="flex items-center gap-2">
            <flux:button
                variant="ghost"
                size="sm"
                wire:click="previousDate"
            >
                <span aria-hidden="true">←</span>
            </flux:button>

            <input
                type="date"
                wire:model.live="selectedDate"
                max="{{ now($this->timezone)->toDateString() }}"
                class="min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
            >

            <flux:button
                variant="ghost"
                size="sm"
                wire:click="nextDate"
                :disabled="$selectedDate >= now($this->timezone)->toDateString()"
            >
                <span aria-hidden="true">→</span>
            </flux:button>
        </div>
    </div>

    {{-- Сводка --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="app-card flex items-center gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-600">
                <span class="text-xl">🍼</span>
            </div>

            <div>
                <flux:text class="text-sm">
                    Всего кормлений
                </flux:text>

                <div class="mt-1 text-2xl font-semibold text-gray-900">
                    {{ $this->summary['count'] }}
                </div>
            </div>
        </div>

        <div class="app-card flex items-center gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                <span class="text-xl">💧</span>
            </div>

            <div>
                <flux:text class="text-sm">
                    Молоко и смесь
                </flux:text>

                <div class="mt-1 text-2xl font-semibold text-gray-900">
                    {{ $this->summary['bottle_amount'] }}
                    <span class="text-base font-medium text-gray-500">мл</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Список записей --}}
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">
                Записи о кормлении
            </flux:heading>

            <flux:text class="text-sm">
                {{ $this->entries->count() }}
            </flux:text>
        </div>

        @forelse ($this->entries as $entry)
            <div wire:key="feeding-entry-{{ $entry->id }}" class="app-card space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-600">
                            @if ($entry->type === 'breastfeeding')
                                <span class="text-lg">🤱</span>
                            @elseif (in_array($entry->type, ['expressed_milk', 'formula']))
                                <span class="text-lg">🍼</span>
                            @elseif ($entry->type === 'complementary_food')
                                <span class="text-lg">🥣</span>
                            @else
                                <span class="text-lg">🍽️</span>
                            @endif
                        </div>

                        <div class="min-w-0 space-y-1">
                            <flux:heading size="base">
                                @switch($entry->type)
                                    @case('breastfeeding')
                                        Грудное вскармливание
                                        @break
                                    @case('expressed_milk')
                                        Сцеженное молоко
                                        @break
                                    @case('formula')
                                        Смесь
                                        @break
                                    @case('complementary_food')
                                        Прикорм
                                        @break
                                    @case('meal')
                                        Приём пищи
                                        @break
                                @endswitch
                            </flux:heading>

                            <flux:text class="text-sm">
                                {{ $entry->fed_at->timezone($this->timezone)->format('H:i') }}
                            </flux:text>
                        </div>
                    </div>

                    @if ($this->canManage)
                        <div class="flex items-center gap-2 sm:justify-end">
                            <flux:button
                                variant="ghost"
                                size="sm"
                                wire:click="openEditModal({{ $entry->id }})"
                            >
                                Изменить
                            </flux:button>

                            <flux:button
                                variant="ghost"
                                size="sm"
                                color="danger"
                                wire:click="confirmDeleteEntry({{ $entry->id }})"
                            >
                                Удалить
                            </flux:button>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-gray-600">
                    @if ($entry->type === 'breastfeeding')
                        @if ($entry->duration_minutes)
                            <span>
                                Длительность: {{ $entry->duration_minutes }} мин.
                            </span>
                        @endif

                        @if ($entry->breast_side)
                            <span>
                                @switch($entry->breast_side)
                                    @case('left')
                                        Левая грудь
                                        @break
                                    @case('right')
                                        Правая грудь
                                        @break
                                    @case('both')
                                        Обе груди
                                        @break
                                    @default
                                        {{ $entry->breast_side }}
                                @endswitch
                            </span>
                        @endif
                    @endif

                    @if (in_array($entry->type, ['expressed_milk', 'formula']))
                        <span class="font-medium text-gray-800">
                            {{ $entry->amount_ml }} мл
                        </span>
                    @endif

                    @if (in_array($entry->type, ['complementary_food', 'meal']))
                        @if ($entry->food_name)
                            <span class="font-medium text-gray-800">
                                {{ $entry->food_name }}
                            </span>
                        @endif

                        @if ($entry->quantity_value !== null)
                            <span>
                                {{ rtrim(rtrim(number_format((float) $entry->quantity_value, 2, '.', ''), '0'), '.') }}
                                {{ $entry->quantity_unit }}
                            </span>
                        @endif
                    @endif

                    @if ($entry->meal_type)
                        <span>
                            @switch($entry->meal_type)
                                @case('breakfast')
                                    Завтрак
                                    @break
                                @case('lunch')
                                    Обед
                                    @break
                                @case('dinner')
                                    Ужин
                                    @break
                                @case('snack')
                                    Перекус
                                    @break
                                @default
                                    {{ $entry->meal_type }}
                            @endswitch
                        </span>
                    @endif
                </div>

                @if ($entry->reaction)
                    <div class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                        <span class="font-medium">Реакция:</span>
                        {{ $entry->reaction }}
                    </div>
                @endif

                @if ($entry->notes)
                    <div class="border-t border-gray-100 pt-3 text-sm leading-relaxed text-gray-600">
                        {{ $entry->notes }}
                    </div>
                @endif
            </div>
        @empty
            <div class="app-card flex flex-col items-center justify-center px-5 py-12 text-center">
                <div class="mb-4 flex size-14 items-center justify-center rounded-2xl bg-orange-50 text-orange-600">
                    <span class="text-2xl">🍼</span>
                </div>

                <flux:heading size="base">
                    Записей пока нет
                </flux:heading>

                <flux:text class="mt-2 max-w-sm text-sm">
                    За выбранный день нет записей о кормлении.
                    Добавьте первую запись, чтобы вести историю питания ребёнка.
                </flux:text>

                @if ($this->canManage)
                    <flux:button
                        class="mt-5"
                        variant="primary"
                        wire:click="openCreateModal"
                    >
                        Добавить кормление
                    </flux:button>
                @endif
            </div>
        @endforelse
    </div>
</div>

{{-- Модальное окно добавления и редактирования --}}
<flux:modal
    wire:model="showEntryModal"
    class="md:w-[480px]"
>
    <form wire:submit="saveEntry" class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <flux:heading size="lg">
                    {{ $editingEntryId ? 'Редактирование кормления' : 'Новое кормление' }}
                </flux:heading>

                <flux:text class="mt-1">
                    Укажите информацию о кормлении ребёнка.
                </flux:text>
            </div>

            <button
                type="button"
                wire:click="closeEntryModal"
                class="text-xl leading-none text-gray-400 transition hover:text-gray-700"
            >
                ×
            </button>
        </div>

        <div class="space-y-4">
            <flux:field>
                <flux:label>Тип кормления</flux:label>

                <flux:select wire:model.live="entryForm.type">
                    <flux:select.option value="breastfeeding">
                        Грудное вскармливание
                    </flux:select.option>
                    <flux:select.option value="expressed_milk">
                        Сцеженное молоко
                    </flux:select.option>
                    <flux:select.option value="formula">
                        Смесь
                    </flux:select.option>
                    <flux:select.option value="complementary_food">
                        Прикорм
                    </flux:select.option>
                    <flux:select.option value="meal">
                        Приём пищи
                    </flux:select.option>
                </flux:select>

                <flux:error name="entryForm.type" />
            </flux:field>

            <flux:field>
                <flux:label>Дата и время</flux:label>
                <flux:input
                    type="datetime-local"
                    wire:model="entryForm.fed_at"
                />
                <flux:error name="entryForm.fed_at" />
            </flux:field>

            {{-- Грудное вскармливание --}}
            @if ($entryForm['type'] === 'breastfeeding')
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>Длительность, мин.</flux:label>
                        <flux:input
                            type="number"
                            min="1"
                            wire:model="entryForm.duration_minutes"
                            placeholder="Например, 15"
                        />
                        <flux:error name="entryForm.duration_minutes" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Грудь</flux:label>
                        <flux:select wire:model="entryForm.breast_side">
                            <flux:select.option value="">
                                Не указано
                            </flux:select.option>
                            <flux:select.option value="left">
                                Левая
                            </flux:select.option>
                            <flux:select.option value="right">
                                Правая
                            </flux:select.option>
                            <flux:select.option value="both">
                                Обе
                            </flux:select.option>
                        </flux:select>
                        <flux:error name="entryForm.breast_side" />
                    </flux:field>
                </div>
            @endif

            {{-- Молоко или смесь --}}
            @if (in_array($entryForm['type'], ['expressed_milk', 'formula']))
                <flux:field>
                    <flux:label>Количество, мл</flux:label>
                    <flux:input
                        type="number"
                        min="1"
                        wire:model="entryForm.amount_ml"
                        placeholder="Например, 120"
                    />
                    <flux:error name="entryForm.amount_ml" />
                </flux:field>
            @endif

            {{-- Прикорм и обычная еда --}}
            @if (in_array($entryForm['type'], ['complementary_food', 'meal']))
                <flux:field>
                    <flux:label>Название продукта или блюда</flux:label>
                    <flux:input
                        wire:model="entryForm.food_name"
                        placeholder="Например, овощное пюре"
                    />
                    <flux:error name="entryForm.food_name" />
                </flux:field>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>Количество</flux:label>
                        <flux:input
                            type="number"
                            min="0.01"
                            step="0.01"
                            wire:model="entryForm.quantity_value"
                            placeholder="Например, 100"
                        />
                        <flux:error name="entryForm.quantity_value" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Единица измерения</flux:label>
                        <flux:select wire:model="entryForm.quantity_unit">
                            <flux:select.option value="">
                                Не указана
                            </flux:select.option>
                            <flux:select.option value="g">
                                Граммы
                            </flux:select.option>
                            <flux:select.option value="ml">
                                Миллилитры
                            </flux:select.option>
                            <flux:select.option value="pcs">
                                Штуки
                            </flux:select.option>
                        </flux:select>
                        <flux:error name="entryForm.quantity_unit" />
                    </flux:field>
                </div>
            @endif

            {{-- Тип приёма пищи --}}
            @if ($entryForm['type'] === 'meal')
                <flux:field>
                    <flux:label>Приём пищи</flux:label>
                    <flux:select wire:model="entryForm.meal_type">
                        <flux:select.option value="">
                            Выберите
                        </flux:select.option>
                        <flux:select.option value="breakfast">
                            Завтрак
                        </flux:select.option>
                        <flux:select.option value="lunch">
                            Обед
                        </flux:select.option>
                        <flux:select.option value="dinner">
                            Ужин
                        </flux:select.option>
                        <flux:select.option value="snack">
                            Перекус
                        </flux:select.option>
                    </flux:select>
                    <flux:error name="entryForm.meal_type" />
                </flux:field>
            @endif

            {{-- Реакция на прикорм --}}
            @if ($entryForm['type'] === 'complementary_food')
                <flux:field>
                    <flux:label>Реакция ребёнка</flux:label>
                    <flux:textarea
                        wire:model="entryForm.reaction"
                        rows="2"
                        placeholder="Например, понравилось, появилась сыпь..."
                    />
                    <flux:error name="entryForm.reaction" />
                </flux:field>
            @endif

            <flux:field>
                <flux:label>Заметки</flux:label>
                <flux:textarea
                    wire:model="entryForm.notes"
                    rows="3"
                    placeholder="Дополнительная информация, если нужна..."
                />
                <flux:error name="entryForm.notes" />
            </flux:field>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
            <flux:button
                type="button"
                variant="ghost"
                wire:click="closeEntryModal"
            >
                Отмена
            </flux:button>

            <flux:button
                type="submit"
                variant="primary"
                wire:loading.attr="disabled"
                wire:target="saveEntry"
            >
                <span wire:loading.remove wire:target="saveEntry">
                    {{ $editingEntryId ? 'Сохранить изменения' : 'Сохранить запись' }}
                </span>

                <span wire:loading wire:target="saveEntry">
                    Сохранение...
                </span>
            </flux:button>
        </div>
    </form>
</flux:modal>

{{-- Подтверждение удаления --}}
<flux:modal
    wire:model="showDeleteModal"
    class="md:w-[420px]"
>
    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <flux:heading size="lg">
                    Удалить запись?
                </flux:heading>

                <flux:text class="mt-2">
                    Запись о кормлении будет удалена из истории.
                </flux:text>
            </div>

            <button
                type="button"
                wire:click="closeDeleteModal"
                class="text-xl leading-none text-gray-400 transition hover:text-gray-700"
            >
                ×
            </button>
        </div>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <flux:button
                variant="ghost"
                wire:click="closeDeleteModal"
            >
                Отмена
            </flux:button>

            <flux:button
                variant="danger"
                wire:click="deleteConfirmedEntry"
                wire:loading.attr="disabled"
                wire:target="deleteConfirmedEntry"
            >
                Удалить
            </flux:button>
        </div>
    </div>
  </flux:modal>
</div>