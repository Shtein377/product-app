<?php

use App\Actions\Children\DeleteChildSleepEntry;
use App\Actions\Children\SaveChildSleepEntry;
use App\Actions\Children\UpdateChildSleepEntry;
use App\Models\Child;
use App\Support\ChildAge;
use App\Support\ChildSleepEntryTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Child $child;

    public string $selectedDate = '';

    public bool $showEntryModal = false;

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
            ->orderBy('started_at')
            ->get();
    }

    #[Computed]
    public function summary(): array
    {
        $entries = $this->entries;

        $dayMinutes = 0;
        $nightMinutes = 0;
        $nightWakings = 0;

        $now = CarbonImmutable::now($this->timezone);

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

        $data['night_wakings'] = $data['night_wakings'] === ''
            ? null
            : $data['night_wakings'];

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

        $this->showEntryModal = false;
        $this->editingEntryId = null;

        unset($this->entries, $this->summary);

        session()->flash(
            'success',
            'Запись сна сохранена.',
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
};
?>


<div class="space-y-6">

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
                {{ CarbonImmutable::parse($selectedDate)->locale('ru')->translatedFormat('d F Y') }}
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
                    wire:click="deleteEntry({{ $entry->id }})"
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

</div>