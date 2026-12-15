<?php

use App\Actions\Children\DeleteChildSleepEntry;
use App\Actions\Children\SaveChildSleepEntry;
use App\Actions\Children\UpdateChildSleepEntry;
use App\Models\Child;
use App\Support\ChildAge;
use App\Support\ChildSleepEntryTime;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;


new class extends Component
{
    public Child $child;

    public string $selectedDate = '';

    public bool $showEntryModal = false;

    public bool $showDeleteModal = false;

    public ?int $deletingEntryId = null;

    public bool $isOngoing = false;

    public ?int $editingEntryId = null;

    public array $entryForm = [
        'type' => 'day',
        'started_at' => '',
        'ended_at' => '',
        'night_wakings' => '',
        'notes' => '',
    ];

    public function mount(Child $child): void
    {
        Gate::authorize('view', $child);

        $this->child = $child;

        $this->selectedDate = now(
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
        $range = app(ChildSleepEntryTime::class)->localDayRange(
            $this->selectedDate,
            $this->timezone,
        );

        return $this->child->sleepEntries()
            ->where('started_at', '<', $range['end'])
            ->where(function ($query) use ($range) {
                $query
                    ->whereNull('ended_at')
                    ->orWhere('ended_at', '>', $range['start']);
            })
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get();
    }

    #[Computed]
    public function summary(): array
    {
        $entries = $this->entries;

        $dayMinutes = 0;
        $nightMinutes = 0;
        $nightWakings = 0;

        // $now = CarbonImmutable::now($this->timezone);

        foreach ($entries as $entry) {
            if (!$entry->ended_at) {
                continue;
            }

            $start = CarbonImmutable::instance($entry->started_at)
                ->setTimezone($this->timezone);

            $end = CarbonImmutable::instance($entry->ended_at)
                ->setTimezone($this->timezone);

            $minutes = (int) $start->diffInMinutes($end);

            if ($entry->type === 'night') {
                $nightMinutes += $minutes;
                $nightWakings += $entry->night_wakings ?? 0;
            } else {
                $dayMinutes += $minutes;
            }
        }

        return [
            'day' => $dayMinutes,
            'night' => $nightMinutes,
            'total' => $dayMinutes + $nightMinutes,
            'night_wakings' => $nightWakings,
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

    public function openCreateModal(string $type = 'day'): void
    {
        abort_unless($this->canManage, 403);

        $now = CarbonImmutable::now($this->timezone);

        $this->resetValidation();

        $this->editingEntryId = null;

        $this->isOngoing = false;

        $this->entryForm = [
            'type' => in_array($type, ['day', 'night'], true)
                ? $type
                : 'day',
            'started_at' => $now->format('Y-m-d\TH:i'),
            'ended_at' => $now->format('Y-m-d\TH:i'),
            'night_wakings' => '',
            'notes' => '',
        ];

        $this->showEntryModal = true;
    }

    public function openEditModal(int $entryId): void
    {
        abort_unless($this->canManage, 403);

        $entry = $this->child->sleepEntries()
            ->findOrFail($entryId);

        $time = app(ChildSleepEntryTime::class);

        $startedAt = $time->toLocal(
            $entry->started_at,
            $this->timezone,
        );

        $endedAt = $time->toLocal(
            $entry->ended_at,
            $this->timezone,
        );

        $this->resetValidation();

        $this->editingEntryId = $entry->id;

        $this->isOngoing = $entry->ended_at === null;

        $this->entryForm = [
            'type' => $entry->type,
            'started_at' => $startedAt?->format('Y-m-d\TH:i') ?? '',
            'ended_at' => $endedAt?->format('Y-m-d\TH:i') ?? '',
            'night_wakings' => $entry->night_wakings === null
                ? ''
                : (string) $entry->night_wakings,
            'notes' => $entry->notes ?? '',
        ];

        $this->showEntryModal = true;
    }


    public function saveEntry(
        SaveChildSleepEntry $saveAction,
        UpdateChildSleepEntry $updateAction,
    ): void {
        abort_unless($this->canManage, 403);

        $this->resetValidation();

        $data = $this->entryForm;

        $data['ended_at'] = $this->isOngoing
            ? null
            : ($data['ended_at'] ?: null);

        $data['night_wakings'] = $data['night_wakings'] === ''
            ? null
            : $data['night_wakings'];

        try {
            if ($this->editingEntryId) {
                $entry = $this->child->sleepEntries()
                    ->findOrFail($this->editingEntryId);

                $updateAction->execute(
                    $this->child,
                    $entry,
                    Auth::user(),
                    $data,
                );
            } else {
                $saveAction->execute(
                    $this->child,
                    Auth::user(),
                    $data,
                );
            }
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $errorKey = match ($field) {
                    'started_at', 'ended_at', 'type',
                    'night_wakings', 'notes' => 'entryForm.' . $field,
                    default => 'entryForm.general',
                };

                foreach ($messages as $message) {
                    $this->addError($errorKey, $message);
                }
            }

            return;
        }

        $this->showEntryModal = false;
        $this->editingEntryId = null;
        $this->isOngoing = false;

        unset($this->entries, $this->summary);

        session()->flash(
            'success',
            'Запись сна успешно сохранена.',
        );
    }


    public function deleteEntry(int $entryId): void
    {
        abort_unless($this->canManage, 403);

        $entry = $this->child->sleepEntries()
            ->findOrFail($entryId);

        app(DeleteChildSleepEntry::class)->execute(
            $this->child,
            $entry,
            Auth::user(),
        );

        unset($this->entries, $this->summary);

        session()->flash(
            'success',
            'Запись сна удалена.',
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

        $this->child->sleepEntries()->findOrFail($entryId);

        $this->deletingEntryId = $entryId;
        $this->showDeleteModal = true;
    }

    public function deleteConfirmedEntry(): void
    {
        abort_unless($this->canManage, 403);

        if (!$this->deletingEntryId) {
            return;
        }

        $entry = $this->child->sleepEntries()
            ->findOrFail($this->deletingEntryId);

        app(DeleteChildSleepEntry::class)->execute(
            $this->child,
            $entry,
            Auth::user(),
        );

        $this->showDeleteModal = false;
        $this->deletingEntryId = null;

        unset($this->entries, $this->summary);

        session()->flash(
            'success',
            'Запись сна удалена.',
        );
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingEntryId = null;
    }
};
?>


<div class="space-y-6">

    @if (session()->has('success'))
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 4000)"
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed right-5 top-5 z-50 w-[calc(100%-2.5rem)] max-w-sm"
        role="status"
        x-cloak>

        <div class="flex items-start gap-3 rounded-2xl border border-[#20BFA9]/30 bg-white p-4 shadow-lg">

            <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-[#20BFA9]/10">
                <flux:icon.check-circle class="size-5 text-[#20BFA9]" />
            </div>

            <div class="min-w-0 flex-1 pt-1">
                <div class="text-sm font-semibold text-gray-900">
                    Успешно
                </div>

                <div class="mt-1 text-sm text-gray-600">
                    {{ session('success') }}
                </div>
            </div>

            <button
                type="button"
                @click="show = false"
                class="flex size-7 shrink-0 items-center justify-center rounded-lg text-lg leading-none text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                aria-label="Закрыть уведомление">
                ×
            </button>

        </div>
    </div>
    @endif

    {{-- Заголовок --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a
                href="{{ route('children.health', $child) }}"
                wire:navigate
                class="mb-3 inline-flex items-center gap-2 text-sm text-gray-500 transition hover:text-gray-900">
                <flux:icon.arrow-left class="size-4" />
                К здоровью ребёнка
            </a>

            <flux:heading size="xl">
                Сон
            </flux:heading>

            <flux:text class="mt-1">
                {{ $child->name }} · {{ $this->ageLabel }}
            </flux:text>
        </div>

        @if ($this->canManage)
        <flux:button
            wire:click="openCreateModal('day')"
            variant="primary">
            Добавить сон
        </flux:button>
        @endif
    </div>

    {{-- Выбор даты --}}
    <div class="app-card flex items-center justify-between gap-3">
        <flux:button
            wire:click="previousDate"
            variant="ghost"
            size="sm">
            ←
        </flux:button>

        <div class="text-center">
            <div class="font-semibold text-gray-900">
                {{ CarbonImmutable::parse($selectedDate, $this->timezone)->locale('ru')->translatedFormat('d F Y') }}
            </div>

            @if ($selectedDate === now($this->timezone)->toDateString())
            <div class="mt-1 text-xs text-gray-500">
                Сегодня
            </div>
            @endif
        </div>

        <flux:button
            wire:click="nextDate"
            variant="ghost"
            size="sm"
            :disabled="$selectedDate >= now($this->timezone)->toDateString()">
            →
        </flux:button>
    </div>

    {{-- Сводка --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">

        <div class="app-card">
            <div class="text-sm text-gray-500">
                Всего сна
            </div>
            <div class="mt-2 text-2xl font-semibold text-gray-900">
                {{ intdiv($this->summary['total'], 60) }} ч
                {{ $this->summary['total'] % 60 }} мин
            </div>
        </div>

        <div class="app-card">
            <div class="text-sm text-gray-500">
                Дневной сон
            </div>
            <div class="mt-2 text-2xl font-semibold text-indigo-600">
                {{ intdiv($this->summary['day'], 60) }} ч
                {{ $this->summary['day'] % 60 }} мин
            </div>
        </div>

        <div class="app-card">
            <div class="text-sm text-gray-500">
                Ночной сон
            </div>
            <div class="mt-2 text-2xl font-semibold text-violet-600">
                {{ intdiv($this->summary['night'], 60) }} ч
                {{ $this->summary['night'] % 60 }} мин
            </div>
        </div>

        <div class="app-card">
            <div class="text-sm text-gray-500">
                Ночные пробуждения
            </div>
            <div class="mt-2 text-2xl font-semibold text-gray-900">
                {{ $this->summary['night_wakings'] }}
            </div>
        </div>

    </div>

    {{-- История --}}
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">
                Записи сна
            </flux:heading>

            <flux:text class="text-sm">
                {{ $this->entries->count() }}
            </flux:text>
        </div>

        @forelse ($this->entries as $entry)
        <div class="app-card space-y-4">

            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="flex size-11 items-center justify-center rounded-xl {{ $entry->type === 'night' ? 'bg-violet-50 text-violet-600' : 'bg-indigo-50 text-indigo-600' }}">
                        {{ $entry->type === 'night' ? '🌙' : '☀️' }}
                    </div>

                    <div>
                        <div class="font-semibold text-gray-900">
                            {{ $entry->type === 'night' ? 'Ночной сон' : 'Дневной сон' }}
                        </div>

                        <div class="mt-1 text-sm text-gray-500">
                            {{ $entry->started_at->setTimezone($this->timezone)->format('H:i') }}

                            @if ($entry->ended_at)
                            — {{ $entry->ended_at->setTimezone($this->timezone)->format('H:i') }}
                            @else
                            — Сон продолжается
                            @endif
                        </div>
                    </div>
                </div>

                @if (!$entry->ended_at)
                <flux:badge color="success">
                    Продолжается
                </flux:badge>
                @endif
            </div>

            @if ($entry->ended_at)
            <div class="text-sm text-gray-600">
                Продолжительность:
                <span class="font-semibold text-gray-900">
                    {{ intdiv($entry->duration_minutes, 60) }} ч
                    {{ $entry->duration_minutes % 60 }} мин
                </span>
            </div>
            @endif

            @if ($entry->type === 'night' && $entry->night_wakings !== null)
            <div class="text-sm text-gray-600">
                Пробуждения ночью:
                <span class="font-medium text-gray-900">
                    {{ $entry->night_wakings }}
                </span>
            </div>
            @endif

            @if ($entry->notes)
            <div class="rounded-xl bg-gray-50 p-3 text-sm text-gray-600">
                {{ $entry->notes }}
            </div>
            @endif

            @if ($this->canManage)
            <div class="flex justify-end gap-2 border-t border-gray-100 pt-3">
                <flux:button
                    wire:click="openEditModal({{ $entry->id }})"
                    variant="ghost"
                    size="sm">
                    Изменить
                </flux:button>

                <flux:button
                    wire:click="confirmDeleteEntry({{ $entry->id }})"
                    variant="ghost"
                    color="danger"
                    size="sm">
                    Удалить
                </flux:button>
            </div>
            @endif

        </div>
        @empty
        <div class="app-card py-10 text-center">
            <div class="text-3xl">🌙</div>

            <div class="mt-3 font-semibold text-gray-900">
                Пока нет записей сна
            </div>

            <div class="mx-auto mt-1 max-w-sm text-sm text-gray-500">
                Добавьте дневной или ночной сон, чтобы вести историю отдыха ребёнка.
            </div>

            @if ($this->canManage)
            <div class="mt-5">
                <flux:button
                    wire:click="openCreateModal('day')"
                    variant="primary">
                    Добавить первую запись
                </flux:button>
            </div>
            @endif
        </div>
        @endforelse
    </div>

    {{-- Модальное окно добавления и редактирования сна --}}
    <flux:modal
        wire:model="showEntryModal"
        class="md:w-[480px]">
        <form wire:submit="saveEntry" class="space-y-5">

            <div>
                <flux:heading size="lg">
                    {{ $editingEntryId ? 'Редактирование сна' : 'Новая запись сна' }}
                </flux:heading>

                <flux:text class="mt-1">
                    Укажите время отдыха ребёнка.
                </flux:text>
            </div>

            @if ($errors->has('entryForm.general'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first('entryForm.general') }}
            </div>
            @endif
            {{-- Тип сна --}}
            <flux:field>
                <flux:label>Тип сна</flux:label>

                <flux:select wire:model.live="entryForm.type">
                    <flux:select.option value="day">
                        Дневной сон
                    </flux:select.option>

                    <flux:select.option value="night">
                        Ночной сон
                    </flux:select.option>
                </flux:select>

                <flux:error name="entryForm.type" />
            </flux:field>

            {{-- Начало сна --}}
            <flux:field>
                <flux:label>Начало сна</flux:label>

                <flux:input
                    type="datetime-local"
                    wire:model="entryForm.started_at" />

                <flux:error name="entryForm.started_at" />
            </flux:field>

            {{-- Окончание сна --}}
            <div class="space-y-3">

                <flux:checkbox
                    wire:model.live="isOngoing"
                    label="Сон ещё продолжается" />

                @if (!$isOngoing)
                <flux:field>
                    <flux:label>Окончание сна</flux:label>

                    <flux:input
                        type="datetime-local"
                        wire:model="entryForm.ended_at" />

                    <flux:error name="entryForm.ended_at" />
                </flux:field>
                @else
                <div class="rounded-xl bg-indigo-50 px-4 py-3 text-sm text-indigo-700">
                    Запись сохранится без времени окончания. Позже её можно будет завершить.
                </div>
                @endif

            </div>

            {{-- Ночные пробуждения --}}
            @if ($entryForm['type'] === 'night')
            <flux:field>
                <flux:label>Ночные пробуждения</flux:label>

                <flux:input
                    type="number"
                    min="0"
                    max="255"
                    wire:model="entryForm.night_wakings"
                    placeholder="Например, 2" />

                <flux:error name="entryForm.night_wakings" />
            </flux:field>
            @endif

            {{-- Заметки --}}
            <flux:field>
                <flux:label>Заметки</flux:label>

                <flux:textarea
                    wire:model="entryForm.notes"
                    rows="3"
                    placeholder="Например, заснул быстро, просыпался..." />

                <flux:error name="entryForm.notes" />
            </flux:field>

            {{-- Кнопки --}}
            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">

                <flux:button
                    type="button"
                    variant="ghost"
                    wire:click="closeEntryModal">
                    Отмена
                </flux:button>

                <flux:button
                    type="submit"
                    variant="primary">
                    {{ $editingEntryId ? 'Сохранить изменения' : 'Добавить запись' }}
                </flux:button>

            </div>

        </form>
    </flux:modal>


    {{-- Подтверждение удаления записи сна --}}
    <flux:modal
        wire:model="showDeleteModal"
        class="md:w-[400px]">

        <div class="space-y-5">

            <div>
                <flux:heading size="lg">
                    Удалить запись сна?
                </flux:heading>

                <flux:text class="mt-2">
                    Запись будет удалена из истории сна ребёнка.
                    Это действие нельзя отменить.
                </flux:text>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">

                <flux:button
                    type="button"
                    variant="ghost"
                    wire:click="closeDeleteModal">
                    Отмена
                </flux:button>

                <flux:button
                    type="button"
                    variant="danger"
                    wire:click="deleteConfirmedEntry"
                    wire:loading.attr="disabled"
                    wire:target="deleteConfirmedEntry">
                    Удалить запись
                </flux:button>

            </div>

        </div>

    </flux:modal>

</div>