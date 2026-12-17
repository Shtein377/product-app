<?php

use App\Actions\Children\DeleteChildMedicalRecord;
use App\Actions\Children\SaveChildMedicalRecord;
use App\Actions\Children\UpdateChildMedicalRecord;
use App\Actions\Children\UploadChildMedicalRecordAttachments;
use App\Models\Child;
use App\Models\ChildMedicalRecord;
use App\Support\ChildAge;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public Child $child;

    public bool $showRecordModal = false;

    public bool $showDeleteModal = false;

    public bool $showAttachmentPreviewModal = false;

    public ?int $editingRecordId = null;

    public ?int $deletingRecordId = null;

    public ?int $previewAttachmentId = null;

    public ?string $previewAttachmentUrl = null;

    public ?string $previewAttachmentName = null;

    public array $recordForm = [
        'type' => 'disease',
        'title' => '',
        'occurred_at' => '',
        'diagnosis' => '',
        'specialist' => '',
        'institution' => '',
        'notes' => '',
    ];

    public array $attachments = [];

    public function mount(Child $child): void
    {
        Gate::authorize('view', $child);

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

    public function getCanManageProperty(): bool
    {
        return Gate::allows('update', $this->child);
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

    /**
     * Подготовка пустой формы для новой записи.
     */
    public function openCreateModal(): void
    {
        abort_unless($this->canManage, 403);

        $this->resetValidation();
        $this->reset('attachments');

        $this->editingRecordId = null;

        $this->recordForm = [
            'type' => 'disease',
            'title' => '',
            'occurred_at' => now(
                Auth::user()->timezone ?: config('app.timezone')
            )->toDateString(),
            'diagnosis' => '',
            'specialist' => '',
            'institution' => '',
            'notes' => '',
        ];

        $this->showRecordModal = true;
    }

    /**
     * Загрузка существующей записи в форму редактирования.
     */
    public function openEditModal(int $recordId): void
    {
        abort_unless($this->canManage, 403);

        $record = $this->child->medicalRecords()
            ->findOrFail($recordId);

        $this->resetValidation();
        $this->reset('attachments');

        $this->editingRecordId = $record->id;

        $this->recordForm = [
            'type' => $record->type,
            'title' => $record->title,
            'occurred_at' => $record->occurred_at->format('Y-m-d'),
            'diagnosis' => $record->diagnosis ?? '',
            'specialist' => $record->specialist ?? '',
            'institution' => $record->institution ?? '',
            'notes' => $record->notes ?? '',
        ];

        $this->showRecordModal = true;
    }

    /**
     * Создание или обновление медицинской записи.
     */
    public function saveRecord(
        SaveChildMedicalRecord $saveAction,
        UpdateChildMedicalRecord $updateAction,
        UploadChildMedicalRecordAttachments $uploadAction,
    ): void {
        abort_unless($this->canManage, 403);

        $this->resetValidation();

        $this->validate([
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:10240',
            ],
        ]);

        $isEditing = $this->editingRecordId !== null;

        try {
            if ($isEditing) {
                $record = $this->child->medicalRecords()
                    ->findOrFail($this->editingRecordId);

                $updateAction->execute(
                    $this->child,
                    $record,
                    Auth::user(),
                    $this->recordForm,
                );
            } else {
                $record = $saveAction->execute(
                    $this->child,
                    Auth::user(),
                    $this->recordForm,
                );
            }

            if (!empty($this->attachments)) {
                $uploadAction->execute(
                    $this->child,
                    $record,
                    Auth::user(),
                    $this->attachments,
                );
            }
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $errorKey = $field === 'attachments'
                    ? 'attachments'
                    : 'recordForm.' . $field;

                foreach ($messages as $message) {
                    $this->addError($errorKey, $message);
                }
            }

            return;
        }

        $this->showRecordModal = false;

        $this->reset('attachments');
        $this->resetValidation();

        $this->editingRecordId = null;

        $this->recordForm = [
            'type' => 'disease',
            'title' => '',
            'occurred_at' => '',
            'diagnosis' => '',
            'specialist' => '',
            'institution' => '',
            'notes' => '',
        ];

        session()->flash(
            'success',
            $isEditing
            ? 'Медицинская запись успешно обновлена.'
            : 'Медицинская запись успешно добавлена.',
        );
    }

    public function closeRecordModal(): void
    {
        $this->showRecordModal = false;

        $this->editingRecordId = null;

        $this->reset('attachments');
        $this->resetValidation();
    }

    /**
     * Открытие подтверждения удаления.
     */
    public function openDeleteModal(int $recordId): void
    {
        abort_unless($this->canManage, 403);

        $this->child->medicalRecords()
            ->findOrFail($recordId);

        $this->deletingRecordId = $recordId;
        $this->showDeleteModal = true;
    }

    /**
     * Удаление медицинской записи.
     */
    public function deleteRecord(
        DeleteChildMedicalRecord $deleteAction
    ): void {
        abort_unless($this->canManage, 403);

        abort_if($this->deletingRecordId === null, 404);

        $record = $this->child->medicalRecords()
            ->findOrFail($this->deletingRecordId);

        $deleteAction->execute(
            $this->child,
            $record,
            Auth::user(),
        );

        $this->showDeleteModal = false;
        $this->deletingRecordId = null;

        session()->flash(
            'success',
            'Медицинская запись успешно удалена.',
        );
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingRecordId = null;
    }

    /**
     * Просмотр изображения.
     */
    public function openAttachmentPreview(
        int $recordId,
        int $attachmentId
    ): void {
        Gate::authorize('view', $this->child);

        $record = $this->child->medicalRecords()
            ->findOrFail($recordId);

        $attachment = $record->attachments()
            ->findOrFail($attachmentId);

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
        ];

        abort_unless(
            in_array($attachment->mime_type, $allowedMimeTypes, true),
            404
        );

        $this->previewAttachmentId = $attachment->id;

        $this->previewAttachmentUrl = route(
            'children.health.medical-records.attachments.show',
            [
                'child' => $this->child,
                'record' => $record,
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
                    <div class="mt-1 text-sm text-gray-600">{{ session('success') }}</div>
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
            <flux:heading size="xl">Медицинская история</flux:heading>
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
            <flux:heading size="lg">Записи</flux:heading>
            <flux:text class="mt-1">
                История заболеваний, обследований и обращений к врачам.
            </flux:text>
        </div>

        @if ($this->canManage)
            <flux:button wire:click="openCreateModal" variant="primary">
                Добавить запись
            </flux:button>
        @endif
    </div>


    {{-- Список медицинских записей --}}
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

            @if ($this->canManage)
                <div class="mt-2">
                    <flux:button wire:click="openCreateModal" variant="primary">
                        Добавить первую запись
                    </flux:button>
                </div>
            @endif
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

                <div wire:key="medical-record-{{ $record->id }}" class="app-card space-y-4">

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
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

                        <div class="flex flex-wrap items-center gap-3">
                            @if ($record->attachments->isNotEmpty())
                                <span class="inline-flex items-center gap-1.5 text-sm text-gray-500">
                                    <flux:icon.paper-clip class="size-4" />
                                    {{ $record->attachments->count() }}
                                    {{ trans_choice('файл|файла|файлов', $record->attachments->count()) }}
                                </span>
                            @endif

                            @if ($this->canManage)
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="openEditModal({{ $record->id }})"
                                        class="rounded-lg px-3 py-1.5 text-sm font-medium text-brand transition hover:bg-blue-50">
                                        Изменить
                                    </button>

                                    <button type="button" wire:click="openDeleteModal({{ $record->id }})"
                                        class="rounded-lg px-3 py-1.5 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                        Удалить
                                    </button>
                                </div>
                            @endif
                        </div>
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

                    {{-- Прикреплённые файлы --}}
                    @if ($record->attachments->isNotEmpty())
                        <div class="border-t border-gray-100 pt-3">
                            <div class="mb-2 text-xs font-medium text-gray-500">
                                Прикреплённые файлы
                            </div>

                            <div class="space-y-2">
                                @foreach ($record->attachments as $attachment)
                                    <div wire:key="medical-record-{{ $record->id }}-attachment-{{ $attachment->id }}"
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
                                            <a href="{{ route('children.health.medical-records.attachments.show', [$child, $record, $attachment]) }}"
                                                target="_blank" rel="noopener noreferrer"
                                                class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-brand transition hover:bg-blue-50">
                                                Открыть
                                            </a>
                                        @else
                                            <button type="button"
                                                wire:click="openAttachmentPreview({{ $record->id }}, {{ $attachment->id }})"
                                                class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-brand transition hover:bg-blue-50">
                                                Просмотреть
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


    {{-- Модальное окно создания / редактирования записи --}}
    <flux:modal wire:model="showRecordModal" class="md:w-[560px]">
        <form wire:submit="saveRecord" class="space-y-5">

            <div>
                <flux:heading size="lg">
                    {{ $editingRecordId ? 'Редактирование медицинской записи' : 'Новая медицинская запись' }}
                </flux:heading>

                <flux:text class="mt-1">
                    Заполните информацию о заболевании, обследовании или посещении врача.
                </flux:text>
            </div>


            {{-- Тип записи --}}
            <flux:field>
                <flux:label>Тип записи</flux:label>

                <flux:select wire:model="recordForm.type">
                    <flux:select.option value="disease">Заболевание</flux:select.option>
                    <flux:select.option value="doctor_visit">Посещение врача</flux:select.option>
                    <flux:select.option value="examination">Обследование</flux:select.option>
                    <flux:select.option value="other">Другое</flux:select.option>
                </flux:select>

                <flux:error name="recordForm.type" />
            </flux:field>


            {{-- Название --}}
            <flux:field>
                <flux:label>Название записи</flux:label>

                <flux:input wire:model="recordForm.title" placeholder="Например, консультация педиатра" />

                <flux:error name="recordForm.title" />
            </flux:field>


            {{-- Дата события --}}
            <flux:field>
                <flux:label>Дата события</flux:label>

                <flux:input type="date" wire:model="recordForm.occurred_at" />

                <flux:error name="recordForm.occurred_at" />
            </flux:field>


            {{-- Диагноз / результат --}}
            <flux:field>
                <flux:label>Диагноз / результат</flux:label>

                <flux:textarea wire:model="recordForm.diagnosis" rows="2"
                    placeholder="Укажите диагноз или результат обследования..." />

                <flux:error name="recordForm.diagnosis" />
            </flux:field>


            {{-- Специалист --}}
            <flux:field>
                <flux:label>Специалист</flux:label>

                <flux:input wire:model="recordForm.specialist" placeholder="Например, педиатр" />

                <flux:error name="recordForm.specialist" />
            </flux:field>


            {{-- Медицинское учреждение --}}
            <flux:field>
                <flux:label>Медицинское учреждение</flux:label>

                <flux:input wire:model="recordForm.institution" placeholder="Название клиники или больницы" />

                <flux:error name="recordForm.institution" />
            </flux:field>


            {{-- Дополнительные заметки --}}
            <flux:field>
                <flux:label>Дополнительные заметки</flux:label>

                <flux:textarea wire:model="recordForm.notes" rows="3" placeholder="Дополнительная информация..." />

                <flux:error name="recordForm.notes" />
            </flux:field>


            {{-- Вложения --}}
            <flux:field>
                <flux:label>Документы и файлы</flux:label>

                <div class="space-y-3">
                    <div>
                        <input id="medical-record-attachments" type="file" wire:model="attachments" multiple
                            accept=".pdf,.jpg,.jpeg,.png,.webp" class="sr-only" />

                        <label for="medical-record-attachments"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 hover:text-brand">
                            <flux:icon.paper-clip class="size-4" />
                            Выбрать файлы
                        </label>
                    </div>

                    <flux:description>
                        До 5 файлов на одну запись, каждый размером не более 10 МБ.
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
                                <div wire:key="medical-attachment-{{ $loop->index }}"
                                    class="flex items-center gap-3 rounded-xl border border-gray-100 bg-gray-50 px-3 py-2.5">
                                    <div
                                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-gray-500">
                                        <flux:icon.paper-clip class="size-4" />
                                    </div>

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
                <flux:button type="button" variant="ghost" wire:click="closeRecordModal">
                    Отмена
                </flux:button>

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled"
                    wire:target="saveRecord,attachments">
                    {{ $editingRecordId ? 'Сохранить изменения' : 'Сохранить запись' }}
                </flux:button>
            </div>

        </form>
    </flux:modal>


    {{-- Подтверждение удаления --}}
    <flux:modal wire:model="showDeleteModal" class="md:w-[440px]">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">
                    Удалить медицинскую запись?
                </flux:heading>

                <flux:text class="mt-2">
                    Запись будет удалена из медицинской истории. Это действие можно будет отменить только через
                    восстановление записи.
                </flux:text>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:button type="button" variant="ghost" wire:click="closeDeleteModal">
                    Отмена
                </flux:button>

                <flux:button type="button" variant="danger" wire:click="deleteRecord">
                    Удалить запись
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