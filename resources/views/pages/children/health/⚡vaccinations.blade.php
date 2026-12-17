<?php

use App\Actions\Children\DeleteChildVaccination;
use App\Actions\Children\DeleteChildVaccinationAttachment;
use App\Actions\Children\SaveChildVaccination;
use App\Actions\Children\UpdateChildVaccination;
use App\Actions\Children\UploadChildVaccinationAttachments;
use App\Models\Child;
use App\Models\ChildVaccination;
use App\Support\ChildAge;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public Child $child;

    public bool $showFormModal = false;
    public bool $showDeleteModal = false;
    public bool $showDeleteAttachmentModal = false;
    public bool $showAttachmentPreviewModal = false;

    public ?int $editingVaccinationId = null;
    public ?int $deletingVaccinationId = null;
    public ?int $deletingAttachmentId = null;

    public ?int $previewAttachmentId = null;
    public ?string $previewAttachmentUrl = null;
    public ?string $previewAttachmentName = null;

    public string $filter = 'all';

    public array $form = [];

    public array $attachments = [];

    public function mount(Child $child): void
    {
        Gate::authorize('view', $child);

        $this->child = $child;

        $this->resetForm();
    }

    public function getAgeLabelProperty(): string
    {
        return ChildAge::label($this->child);
    }

    public function getCanManageProperty(): bool
    {
        return Gate::allows('update', $this->child);
    }

    public function getVaccinationsProperty()
    {
        $query = $this->child
            ->vaccinations()
            ->with(['creator', 'attachments']);

        if (in_array($this->filter, ['planned', 'completed'], true)) {
            $query->where('status', $this->filter);
        }

        return $query
            ->orderByRaw('COALESCE(vaccinated_at, planned_at) DESC')
            ->latest('id')
            ->get();
    }

    public function getCountsProperty(): array
    {
        $query = $this->child->vaccinations();

        return [
            'all' => (clone $query)->count(),
            'planned' => (clone $query)->where('status', 'planned')->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
        ];
    }

    public function getEditingVaccinationProperty(): ?ChildVaccination
    {
        if (!$this->editingVaccinationId) {
            return null;
        }

        return $this->child
            ->vaccinations()
            ->with('attachments')
            ->find($this->editingVaccinationId);
    }

    public function setFilter(string $filter): void
    {
        abort_unless(
            in_array($filter, ['all', 'planned', 'completed'], true),
            404
        );

        $this->filter = $filter;
    }

    public function resetForm(): void
    {
        $today = now(
            Auth::user()->timezone ?: config('app.timezone')
        )->toDateString();

        $this->form = [
            'vaccine_name' => '',
            'disease' => '',
            'status' => 'planned',
            'planned_at' => $today,
            'vaccinated_at' => '',
            'dose' => '',
            'batch_number' => '',
            'manufacturer' => '',
            'institution' => '',
            'reaction' => '',
            'notes' => '',
        ];

        $this->attachments = [];
        $this->editingVaccinationId = null;
    }

    public function openCreateModal(): void
    {
        abort_unless($this->canManage, 403);

        $this->resetForm();
        $this->resetValidation();

        $this->showFormModal = true;
    }

    public function openEditModal(int $vaccinationId): void
    {
        abort_unless($this->canManage, 403);

        $vaccination = $this->child
            ->vaccinations()
            ->findOrFail($vaccinationId);

        $this->resetForm();
        $this->resetValidation();

        $this->editingVaccinationId = $vaccination->id;

        $this->form = [
            'vaccine_name' => $vaccination->vaccine_name,
            'disease' => $vaccination->disease ?? '',
            'status' => $vaccination->status,
            'planned_at' => $vaccination->planned_at?->format('Y-m-d') ?? '',
            'vaccinated_at' => $vaccination->vaccinated_at?->format('Y-m-d') ?? '',
            'dose' => $vaccination->dose ?? '',
            'batch_number' => $vaccination->batch_number ?? '',
            'manufacturer' => $vaccination->manufacturer ?? '',
            'institution' => $vaccination->institution ?? '',
            'reaction' => $vaccination->reaction ?? '',
            'notes' => $vaccination->notes ?? '',
        ];

        $this->showFormModal = true;
    }

    public function updatedFormStatus(string $status): void
    {
        if ($status === 'planned') {
            $this->form['vaccinated_at'] = '';
            $this->form['reaction'] = '';
        }
    }

    public function saveVaccination(
        SaveChildVaccination $saveAction,
        UpdateChildVaccination $updateAction,
        UploadChildVaccinationAttachments $uploadAction,
    ): void {
        abort_unless($this->canManage, 403);

        $this->resetValidation();

        if ($this->form['status'] === 'planned') {
            $this->form['vaccinated_at'] = null;
            $this->form['reaction'] = null;
        }

        $this->validate([
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:10240',
            ],
        ]);

        $isEditing = $this->editingVaccinationId !== null;

        try {
            if ($isEditing) {
                $vaccination = $this->child
                    ->vaccinations()
                    ->findOrFail($this->editingVaccinationId);

                $updateAction->execute(
                    $this->child,
                    $vaccination,
                    Auth::user(),
                    $this->form
                );
            } else {
                $vaccination = $saveAction->execute(
                    $this->child,
                    Auth::user(),
                    $this->form
                );

                $this->editingVaccinationId = $vaccination->id;
            }

            if (!empty($this->attachments)) {
                $uploadAction->execute(
                    $this->child,
                    $vaccination,
                    Auth::user(),
                    $this->attachments
                );
            }
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $errorKey = (
                    $field === 'attachments'
                    || $field === 'files'
                    || str_starts_with($field, 'files.')
                )
                    ? 'attachments'
                    : 'form.' . $field;

                foreach ($messages as $message) {
                    $this->addError($errorKey, $message);
                }
            }

            return;
        }

        $this->showFormModal = false;

        $this->resetForm();
        $this->resetValidation();

        session()->flash(
            'success',
            $isEditing
            ? 'Запись о прививке успешно обновлена.'
            : 'Запись о прививке успешно добавлена.'
        );
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;

        $this->resetForm();
        $this->resetValidation();
    }

    public function confirmDelete(int $vaccinationId): void
    {
        abort_unless($this->canManage, 403);

        $this->child
            ->vaccinations()
            ->findOrFail($vaccinationId);

        $this->deletingVaccinationId = $vaccinationId;
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingVaccinationId = null;
    }

    public function deleteVaccination(
        DeleteChildVaccination $deleteAction
    ): void {
        abort_unless($this->canManage, 403);

        abort_if($this->deletingVaccinationId === null, 404);

        $vaccination = $this->child
            ->vaccinations()
            ->findOrFail($this->deletingVaccinationId);

        $deleteAction->execute(
            $this->child,
            $vaccination,
            Auth::user()
        );

        $this->showDeleteModal = false;
        $this->deletingVaccinationId = null;

        session()->flash(
            'success',
            'Запись о прививке удалена.'
        );
    }

    public function confirmDeleteAttachment(
        int $vaccinationId,
        int $attachmentId
    ): void {
        abort_unless($this->canManage, 403);

        $vaccination = $this->child
            ->vaccinations()
            ->findOrFail($vaccinationId);

        $vaccination->attachments()
            ->findOrFail($attachmentId);

        $this->editingVaccinationId = $vaccinationId;
        $this->deletingAttachmentId = $attachmentId;

        $this->showDeleteAttachmentModal = true;
    }

    public function closeDeleteAttachmentModal(): void
    {
        $this->showDeleteAttachmentModal = false;
        $this->deletingAttachmentId = null;
    }

    public function deleteAttachment(
        DeleteChildVaccinationAttachment $deleteAction
    ): void {
        abort_unless($this->canManage, 403);

        abort_if(
            $this->editingVaccinationId === null
            || $this->deletingAttachmentId === null,
            404
        );

        $vaccination = $this->child
            ->vaccinations()
            ->findOrFail($this->editingVaccinationId);

        $attachment = $vaccination
            ->attachments()
            ->findOrFail($this->deletingAttachmentId);

        $deleteAction->execute(
            $this->child,
            $vaccination,
            $attachment,
            Auth::user()
        );

        $this->showDeleteAttachmentModal = false;
        $this->deletingAttachmentId = null;

        session()->flash(
            'success',
            'Вложение удалено.'
        );
    }

    public function openAttachmentPreview(
        int $vaccinationId,
        int $attachmentId
    ): void {
        Gate::authorize('view', $this->child);

        $vaccination = $this->child
            ->vaccinations()
            ->findOrFail($vaccinationId);

        $attachment = $vaccination->attachments()
            ->findOrFail($attachmentId);

        abort_unless(
            in_array($attachment->mime_type, [
                'image/jpeg',
                'image/png',
                'image/webp',
            ], true),
            404
        );

        $this->previewAttachmentId = $attachment->id;

        $this->previewAttachmentUrl = route(
            'children.health.vaccinations.attachments.show',
            [
                'child' => $this->child,
                'vaccination' => $vaccination,
                'attachment' => $attachment,
            ]
        );

        $this->previewAttachmentName = $attachment->original_name;

        $this->showAttachmentPreviewModal = true;
    }

    public function closeAttachmentPreview(): void
    {
        $this->showAttachmentPreviewModal = false;

        $this->previewAttachmentId = null;
        $this->previewAttachmentUrl = null;
        $this->previewAttachmentName = null;
    }
};
?>

<div class="mx-auto w-full max-w-7xl space-y-6">

    {{-- Уведомление об успехе --}}
    @if (session()->has('success'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed right-5 top-5 z-50 w-[calc(100%-2.5rem)] max-w-sm" role="status" x-cloak>
            <div class="flex items-start gap-3 rounded-2xl border border-[#20BFA9]/30 bg-white p-4 shadow-lg">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-[#20BFA9]/10">
                    <flux:icon.check-circle class="size-5 text-[#20BFA9]" />
                </div>

                <div class="min-w-0 flex-1 pt-1">
                    <div class="text-sm font-semibold text-gray-900">Успешно</div>
                    <div class="mt-1 text-sm text-gray-600">
                        {{ session('success') }}
                    </div>
                </div>

                <button type="button" @click="show = false"
                    class="flex size-7 shrink-0 items-center justify-center rounded-lg text-lg leading-none text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Закрыть уведомление">
                    ×
                </button>
            </div>
        </div>
    @endif

    {{-- Шапка --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1">
            <flux:heading size="xl">Прививки</flux:heading>
            <flux:text>{{ $child->name }} · {{ $this->ageLabel }}</flux:text>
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
            <flux:heading size="lg">История вакцинации</flux:heading>
            <flux:text class="mt-1">
                Запланированные и выполненные прививки ребёнка.
            </flux:text>
        </div>

        @if ($this->canManage)
            <flux:button wire:click="openCreateModal" variant="primary">
                Добавить прививку
            </flux:button>
        @endif
    </div>

    {{-- Фильтры --}}
    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="setFilter('all')" @class([
            'inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-medium transition',
            'border-brand bg-blue-50 text-gray-700' => $filter === 'all',
            'border-transparent bg-white text-gray-700 hover:bg-gray-50' => $filter !== 'all',
        ])>
            <span>Все</span>
            <span class="rounded-md bg-gray-100 px-2 py-0.5 text-xs font-bold text-gray-700">
                {{ $this->counts['all'] }}
            </span>
        </button>

        <button type="button" wire:click="setFilter('planned')" @class([
            'inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-medium transition',
            'border-amber-300 bg-amber-50 text-gray-700' => $filter === 'planned',
            'border-transparent bg-white text-gray-700 hover:bg-gray-50' => $filter !== 'planned',
        ])>
            <span>Запланированные</span>
            <span class="rounded-md bg-gray-100 px-2 py-0.5 text-xs font-bold text-gray-700">
                {{ $this->counts['planned'] }}
            </span>
        </button>

        <button type="button" wire:click="setFilter('completed')" @class([
            'inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-medium transition',
            'border-growth-300 bg-growth-50 text-gray-700' => $filter === 'completed',
            'border-transparent bg-white text-gray-700 hover:bg-gray-50' => $filter !== 'completed',
        ])>
            <span>Выполненные</span>
            <span class="rounded-md bg-gray-100 px-2 py-0.5 text-xs font-bold text-gray-700">
                {{ $this->counts['completed'] }}
            </span>
        </button>
    </div>

    {{-- Список прививок --}}
    @if ($this->vaccinations->isEmpty())

        <div class="app-card flex flex-col items-center justify-center gap-3 py-12 text-center">
            <div class="flex size-14 items-center justify-center rounded-2xl bg-growth-50 text-growth-600">
                <flux:icon.plus class="size-7" />
            </div>

            <div class="max-w-md space-y-1">
                <flux:heading size="base">
                    @if ($filter === 'planned')
                        Запланированных прививок пока нет
                    @elseif ($filter === 'completed')
                        Выполненных прививок пока нет
                    @else
                        Записей о прививках пока нет
                    @endif
                </flux:heading>

                <flux:text class="text-sm">
                    Здесь будет храниться история вакцинации и информация о предстоящих прививках.
                </flux:text>
            </div>

            @if ($this->canManage && $filter === 'all')
                <div class="mt-2">
                    <flux:button wire:click="openCreateModal" variant="primary">
                        Добавить первую прививку
                    </flux:button>
                </div>
            @endif
        </div>

    @else

        <div class="space-y-3">
            @foreach ($this->vaccinations as $vaccination)

                <div wire:key="vaccination-{{ $vaccination->id }}" class="app-card space-y-4">
                    {{-- Заголовок карточки --}}
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($vaccination->status === 'completed')
                                    <span
                                        class="inline-flex rounded-lg bg-growth-50 px-2.5 py-1 text-xs font-medium text-growth-700">
                                        Выполнена
                                    </span>
                                @else
                                    <span class="inline-flex rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                        Запланирована
                                    </span>
                                @endif

                                @if ($vaccination->dose)
                                    <span class="text-sm text-gray-500">
                                        {{ $vaccination->dose }}
                                    </span>
                                @endif
                            </div>

                            <flux:heading size="base">
                                {{ $vaccination->vaccine_name }}
                            </flux:heading>

                            @if ($vaccination->disease)
                                <div class="text-sm text-gray-500">
                                    Защита от: {{ $vaccination->disease }}
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($vaccination->attachments->isNotEmpty())
                                <span class="inline-flex items-center gap-1.5 text-sm text-gray-500">
                                    <flux:icon.paper-clip class="size-4" />
                                    {{ $vaccination->attachments->count() }}
                                </span>
                            @endif

                            @if ($this->canManage)
                                <button type="button" wire:click="openEditModal({{ $vaccination->id }})"
                                    class="rounded-lg px-3 py-1.5 text-sm font-medium text-brand transition hover:bg-blue-50">
                                    Изменить
                                </button>

                                <button type="button" wire:click="confirmDelete({{ $vaccination->id }})"
                                    class="rounded-lg px-3 py-1.5 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                    Удалить
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Даты --}}
                    <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                        @if ($vaccination->planned_at)
                            <div>
                                <span class="text-gray-500">Плановая дата:</span>
                                <span class="font-medium text-gray-800">
                                    {{ $vaccination->planned_at->format('d.m.Y') }}
                                </span>
                            </div>
                        @endif

                        @if ($vaccination->vaccinated_at)
                            <div>
                                <span class="text-gray-500">Дата вакцинации:</span>
                                <span class="font-medium text-gray-800">
                                    {{ $vaccination->vaccinated_at->format('d.m.Y') }}
                                </span>
                            </div>
                        @endif
                    </div>

                    {{-- Дополнительная информация --}}
                    @if (
                            $vaccination->manufacturer ||
                            $vaccination->batch_number ||
                            $vaccination->institution
                        )
                        <div class="grid gap-3 border-t border-gray-100 pt-3 sm:grid-cols-2">
                            @if ($vaccination->manufacturer)
                                <div>
                                    <div class="text-xs font-medium text-gray-500">Производитель</div>
                                    <div class="mt-1 text-sm text-gray-700">
                                        {{ $vaccination->manufacturer }}
                                    </div>
                                </div>
                            @endif

                            @if ($vaccination->batch_number)
                                <div>
                                    <div class="text-xs font-medium text-gray-500">Серия / номер партии</div>
                                    <div class="mt-1 text-sm text-gray-700">
                                        {{ $vaccination->batch_number }}
                                    </div>
                                </div>
                            @endif

                            @if ($vaccination->institution)
                                <div class="sm:col-span-2">
                                    <div class="text-xs font-medium text-gray-500">Медицинское учреждение</div>
                                    <div class="mt-1 text-sm text-gray-700">
                                        {{ $vaccination->institution }}
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Реакция --}}
                    @if ($vaccination->reaction)
                        <div>
                            <div class="text-xs font-medium text-gray-500">Реакция на прививку</div>
                            <p class="mt-1 whitespace-pre-line text-sm text-gray-700">
                                {{ $vaccination->reaction }}
                            </p>
                        </div>
                    @endif

                    {{-- Заметки --}}
                    @if ($vaccination->notes)
                        <div>
                            <div class="text-xs font-medium text-gray-500">Дополнительные заметки</div>
                            <p class="mt-1 whitespace-pre-line text-sm text-gray-600">
                                {{ $vaccination->notes }}
                            </p>
                        </div>
                    @endif

                    {{-- Вложения --}}
                    @if ($vaccination->attachments->isNotEmpty())
                        <div class="border-t border-gray-100 pt-3">
                            <div class="mb-2 text-xs font-medium text-gray-500">
                                Прикреплённые документы
                            </div>

                            <div class="space-y-2">
                                @foreach ($vaccination->attachments as $attachment)
                                    <div wire:key="vaccination-{{ $vaccination->id }}-attachment-{{ $attachment->id }}"
                                        class="flex items-center gap-3 rounded-xl border border-gray-100 bg-gray-50 px-3 py-2.5">
                                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-gray-500">
                                            <flux:icon.paper-clip class="size-4" />
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div class="truncate text-sm font-medium text-gray-700">
                                                {{ $attachment->original_name }}
                                            </div>

                                            <div class="text-xs text-gray-400">
                                                {{ number_format($attachment->size / 1024 / 1024, 2, ',', ' ') }} МБ
                                            </div>
                                        </div>

                                        @if ($attachment->mime_type === 'application/pdf')
                                            <a href="{{ route('children.health.vaccinations.attachments.show', [$child, $vaccination, $attachment]) }}"
                                                target="_blank" rel="noopener noreferrer"
                                                class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-brand transition hover:bg-blue-50">
                                                Открыть
                                            </a>
                                        @else
                                            <button type="button"
                                                wire:click="openAttachmentPreview({{ $vaccination->id }}, {{ $attachment->id }})"
                                                class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-brand transition hover:bg-blue-50">
                                                Просмотреть
                                            </button>
                                        @endif

                                        @if ($this->canManage)
                                            <button type="button"
                                                wire:click="confirmDeleteAttachment({{ $vaccination->id }}, {{ $attachment->id }})"
                                                class="shrink-0 rounded-lg px-2 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50"
                                                aria-label="Удалить вложение">
                                                Удалить
                                            </button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                </div>

            @endforeach
        </div>

    @endif

    {{-- Модальное окно создания / редактирования --}}
    <flux:modal wire:model="showFormModal" class="md:w-[600px]">
        <form wire:submit="saveVaccination" class="space-y-5">

            <div>
                <flux:heading size="lg">
                    {{ $editingVaccinationId ? 'Редактирование прививки' : 'Новая прививка' }}
                </flux:heading>

                <flux:text class="mt-1">
                    Заполните информацию о вакцинации.
                </flux:text>
            </div>

            {{-- Название вакцины --}}
            <flux:field>
                <flux:label>Название вакцины</flux:label>
                <flux:input wire:model="form.vaccine_name" placeholder="Например, АКДС" />
                <flux:error name="form.vaccine_name" />
            </flux:field>

            {{-- Заболевание --}}
            <flux:field>
                <flux:label>От какого заболевания</flux:label>
                <flux:input wire:model="form.disease" placeholder="Например, коклюш, дифтерия, столбняк" />
                <flux:error name="form.disease" />
            </flux:field>

            {{-- Статус --}}
            <flux:field>
                <flux:label>Статус прививки</flux:label>
                <flux:select wire:model.live="form.status">
                    <flux:select.option value="planned">Запланирована</flux:select.option>
                    <flux:select.option value="completed">Выполнена</flux:select.option>
                </flux:select>
                <flux:error name="form.status" />
            </flux:field>

            {{-- Плановая дата --}}
            @if ($form['status'] === 'planned' || $form['planned_at'])
                <flux:field>
                    <flux:label>Плановая дата</flux:label>
                    <flux:input type="date" wire:model="form.planned_at" />
                    <flux:error name="form.planned_at" />
                </flux:field>
            @endif

            {{-- Фактическая дата --}}
            @if ($form['status'] === 'completed')
                <flux:field>
                    <flux:label>Дата вакцинации</flux:label>
                    <flux:input type="date" wire:model="form.vaccinated_at" />
                    <flux:error name="form.vaccinated_at" />
                </flux:field>
            @endif

            {{-- Доза --}}
            <flux:field>
                <flux:label>Доза</flux:label>
                <flux:input wire:model="form.dose" placeholder="Например, 1-я доза" />
                <flux:error name="form.dose" />
            </flux:field>

            {{-- Серия --}}
            <flux:field>
                <flux:label>Серия / номер партии</flux:label>
                <flux:input wire:model="form.batch_number" />
                <flux:error name="form.batch_number" />
            </flux:field>

            {{-- Производитель --}}
            <flux:field>
                <flux:label>Производитель</flux:label>
                <flux:input wire:model="form.manufacturer" />
                <flux:error name="form.manufacturer" />
            </flux:field>

            {{-- Учреждение --}}
            <flux:field>
                <flux:label>Медицинское учреждение</flux:label>
                <flux:input wire:model="form.institution" placeholder="Название клиники или учреждения" />
                <flux:error name="form.institution" />
            </flux:field>

            {{-- Реакция --}}
            @if ($form['status'] === 'completed')
                <flux:field>
                    <flux:label>Реакция на прививку</flux:label>
                    <flux:textarea wire:model="form.reaction" rows="2"
                        placeholder="Наблюдавшиеся реакции после вакцинации..." />
                    <flux:error name="form.reaction" />
                </flux:field>
            @endif

            {{-- Заметки --}}
            <flux:field>
                <flux:label>Дополнительные заметки</flux:label>
                <flux:textarea wire:model="form.notes" rows="3" placeholder="Дополнительная информация..." />
                <flux:error name="form.notes" />
            </flux:field>

            {{-- Уже прикреплённые файлы --}}
            @if ($this->editingVaccination?->attachments->isNotEmpty())
                <flux:field>
                    <flux:label>Прикреплённые файлы</flux:label>

                    <div class="space-y-2">
                        @foreach ($this->editingVaccination->attachments as $attachment)
                            <div wire:key="edit-vaccination-attachment-{{ $attachment->id }}"
                                class="flex items-center gap-3 rounded-xl border border-gray-100 bg-gray-50 px-3 py-2.5">
                                <flux:icon.paper-clip class="size-4 shrink-0 text-gray-500" />

                                <div class="min-w-0 flex-1 truncate text-sm text-gray-700">
                                    {{ $attachment->original_name }}
                                </div>

                                <button type="button"
                                    wire:click="confirmDeleteAttachment({{ $editingVaccinationId }}, {{ $attachment->id }})"
                                    class="shrink-0 text-sm font-medium text-red-600 hover:text-red-700">
                                    Удалить
                                </button>
                            </div>
                        @endforeach
                    </div>
                </flux:field>
            @endif

            {{-- Новые вложения --}}
            <flux:field>
                <flux:label>Документы и файлы</flux:label>

                <div class="space-y-3">
                    <div>
                        <input id="vaccination-attachments" type="file" wire:model="attachments" multiple
                            accept=".pdf,.jpg,.jpeg,.png,.webp" class="sr-only" />

                        <label for="vaccination-attachments"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 hover:text-brand">
                            <flux:icon.paper-clip class="size-4" />
                            Выбрать файлы
                        </label>
                    </div>

                    <flux:description>
                        До 5 файлов на одну прививку, каждый размером не более 10 МБ.
                        Форматы: PDF, JPG, PNG, WEBP.
                    </flux:description>

                    <div wire:loading wire:target="attachments" class="flex items-center gap-2 text-sm text-gray-500">
                        <flux:icon.arrow-path class="size-4 animate-spin" />
                        Загрузка файлов...
                    </div>

                    @error('attachments')
                        <div class="text-sm text-red-600">{{ $message }}</div>
                    @enderror

                    @error('attachments.*')
                        <div class="text-sm text-red-600">{{ $message }}</div>
                    @enderror

                    @if (count($attachments))
                        <div class="space-y-2">
                            <div class="text-xs font-medium text-gray-500">
                                Новые файлы ({{ count($attachments) }})
                            </div>

                            @foreach ($attachments as $file)
                                <div wire:key="new-vaccination-attachment-{{ $loop->index }}"
                                    class="flex items-center gap-3 rounded-xl border border-gray-100 bg-gray-50 px-3 py-2.5">
                                    <flux:icon.paper-clip class="size-4 shrink-0 text-gray-500" />

                                    <div class="min-w-0 flex-1">
                                        <div class="truncate text-sm font-medium text-gray-700">
                                            {{ $file->getClientOriginalName() }}
                                        </div>

                                        <div class="text-xs text-gray-400">
                                            {{ number_format($file->getSize() / 1024 / 1024, 2, ',', ' ') }} МБ
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </flux:field>

            {{-- Кнопки --}}
            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                <flux:button type="button" variant="ghost" wire:click="closeFormModal">
                    Отмена
                </flux:button>

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled"
                    wire:target="saveVaccination,attachments">
                    {{ $editingVaccinationId ? 'Сохранить изменения' : 'Сохранить прививку' }}
                </flux:button>
            </div>

        </form>
    </flux:modal>

    {{-- Подтверждение удаления прививки --}}
    <flux:modal wire:model="showDeleteModal" class="md:w-[440px]">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">
                    Удалить запись о прививке?
                </flux:heading>

                <flux:text class="mt-2">
                    Запись будет удалена из истории вакцинации. Её можно будет восстановить средствами приложения.
                </flux:text>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:button type="button" variant="ghost" wire:click="closeDeleteModal">
                    Отмена
                </flux:button>

                <flux:button type="button" variant="danger" wire:click="deleteVaccination">
                    Удалить прививку
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Подтверждение удаления вложения --}}
    <flux:modal wire:model="showDeleteAttachmentModal" class="md:w-[440px]">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">
                    Удалить вложение?
                </flux:heading>

                <flux:text class="mt-2">
                    Файл будет удалён из записи о прививке. Это действие нельзя отменить.
                </flux:text>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:button type="button" variant="ghost" wire:click="closeDeleteAttachmentModal">
                    Отмена
                </flux:button>

                <flux:button type="button" variant="danger" wire:click="deleteAttachment">
                    Удалить файл
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Просмотр изображения --}}
    <flux:modal wire:model="showAttachmentPreviewModal" class="md:w-[800px]">
        <div class="space-y-4">
            <div class="min-w-0">
                <flux:heading size="lg">
                    Просмотр изображения
                </flux:heading>

                @if ($previewAttachmentName)
                    <flux:text class="mt-1 truncate">
                        {{ $previewAttachmentName }}
                    </flux:text>
                @endif
            </div>

            @if ($previewAttachmentUrl)
                <div class="flex max-h-[70vh] items-center justify-center overflow-auto rounded-xl bg-gray-50 p-2">
                    <img src="{{ $previewAttachmentUrl }}" alt="{{ $previewAttachmentName }}"
                        class="max-h-[65vh] max-w-full rounded-lg object-contain" />
                </div>
            @endif

            <div class="flex justify-end">
                <flux:button type="button" variant="ghost" wire:click="closeAttachmentPreview">
                    Закрыть
                </flux:button>
            </div>
        </div>
    </flux:modal>

</div>