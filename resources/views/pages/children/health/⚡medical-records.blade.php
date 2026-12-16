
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

    public function getTypeLabel(string $type): string
    {
        return match ($type) {
            'disease' => 'Заболевание',
            'doctor_visit' => 'Посещение врача',
            'examination' => 'Обследование',
            default => 'Другое',
        };
    }

    public function with(): array
    {
        return [
            'records' => $this->child->medicalRecords()
                ->with(['creator', 'attachments'])
                ->latest('occurred_at')
                ->latest('id')
                ->get(),
        ];
    }
};
?>

<div class="mx-auto w-full max-w-7xl space-y-6">

    {{-- Шапка --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div class="space-y-1">
            <flux:heading size="xl">
                Медицинская история
            </flux:heading>

            <flux:text>
                {{ $child->name }} · {{ $this->ageLabel }}
            </flux:text>
        </div>

        <a href="{{ route('children.health', $child) }}" wire:navigate
            class="inline-flex items-center gap-2 self-start rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
            <flux:icon.arrow-left class="size-4" />
            К разделу «Здоровье»
        </a>

    </div>

    {{-- Заголовок и добавление --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <flux:heading size="lg">
                Записи
            </flux:heading>

            <flux:text class="mt-1">
                История заболеваний, обследований и обращений к врачам.
            </flux:text>
        </div>

        @if (auth()->user()->can('update', $child))
            <flux:button variant="primary" disabled>
                Добавить запись
            </flux:button>
        @endif

    </div>

    {{-- Список записей --}}
    @if ($records->isEmpty())

        <div class="app-card flex flex-col items-center justify-center gap-3 py-12 text-center">

            <div class="flex size-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                <flux:icon.plus class="size-7" />
            </div>

            <div class="max-w-md space-y-1">
                <flux:heading size="base">
                    Медицинских записей пока нет
                </flux:heading>

                <flux:text class="text-sm">
                    Здесь будет храниться история заболеваний, обследований и посещений врачей.
                </flux:text>
            </div>

        </div>

    @else

        <div class="space-y-3">

            @foreach ($records as $record)

                @php
                    $typeColor = match ($record->type) {
                        'disease' => 'bg-coral-50 text-coral-600',
                        'doctor_visit' => 'bg-blue-50 text-blue-600',
                        'examination' => 'bg-violet-50 text-violet-600',
                        default => 'bg-gray-100 text-gray-600',
                    };
                @endphp

                <div class="app-card space-y-3">

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">

                        <div class="min-w-0 space-y-2">

                            <div class="flex flex-wrap items-center gap-2">

                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-medium {{ $typeColor }}">
                                    {{ $this->getTypeLabel($record->type) }}
                                </span>

                                <span class="text-sm text-gray-500">
                                    {{ $record->occurred_at->format('d.m.Y') }}
                                </span>

                            </div>

                            <flux:heading size="base">
                                {{ $record->title }}
                            </flux:heading>

                        </div>

                        @if ($record->attachments->isNotEmpty())
                            <span class="inline-flex items-center gap-1.5 text-sm text-gray-500">
                                <flux:icon.paper-clip class="size-4" />
                                {{ $record->attachments->count() }}
                                {{ trans_choice('файл|файла|файлов', $record->attachments->count()) }}
                            </span>
                        @endif

                    </div>

                    @if ($record->diagnosis)
                        <div>
                            <div class="text-xs font-medium text-gray-500">
                                Диагноз / результат
                            </div>

                            <p class="mt-1 whitespace-pre-line text-sm text-gray-700">
                                {{ $record->diagnosis }}
                            </p>
                        </div>
                    @endif

                    @if ($record->specialist || $record->institution)
                        <div class="flex flex-wrap gap-x-5 gap-y-1 text-sm text-gray-500">

                            @if ($record->specialist)
                                <span>Специалист: {{ $record->specialist }}</span>
                            @endif

                            @if ($record->institution)
                                <span>Учреждение: {{ $record->institution }}</span>
                            @endif

                        </div>
                    @endif

                    @if ($record->notes)
                        <p class="whitespace-pre-line text-sm text-gray-600">
                            {{ $record->notes }}
                        </p>
                    @endif

                </div>

            @endforeach

        </div>

    @endif

</div>
