<div class="space-y-4">

    <div class="flex items-start gap-4">

        {{-- Предпросмотр выбранной фотографии --}}
        @if ($avatar && $avatar->isPreviewable())
        <img
            src="{{ $avatar->temporaryUrl() }}"
            alt="Предпросмотр фотографии ребёнка"
            class="size-28 shrink-0 rounded-2xl object-cover">

        {{-- Выбранный файл, который нельзя показать как изображение --}}
        @elseif ($avatar)
        <div class="flex size-28 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-500">
            <flux:icon.camera class="size-9" />
        </div>

        {{-- Сохранённая фотография --}}
        @elseif (isset($child) && $child->avatar_path && ! $removeAvatar)
        <img
            src="{{ route('children.avatar', $child) }}"
            alt="Фотография ребёнка"
            class="size-28 shrink-0 rounded-2xl object-cover">

        {{-- Заглушка --}}
        @else
        <div class="flex size-28 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-500">
            <flux:icon.camera class="size-9" />
        </div>
        @endif

        <div class="min-w-0 flex-1 space-y-2">

            <flux:heading size="sm">
                Фотография ребёнка
            </flux:heading>

            <flux:text class="text-sm">
                Добавьте фотографию, чтобы узнавать профиль ребёнка в семейном кабинете.
            </flux:text>

            <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-brand-50 px-4 py-2 text-sm font-medium text-brand-700 hover:bg-brand-100">
                <flux:icon.camera class="size-4" />
                Выбрать фотографию

                <input
                    type="file"
                    wire:model="avatar"
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only">
            </label>

            <flux:text class="text-xs">
                JPG, PNG или WebP. Максимальный размер — 10 МБ.
            </flux:text>

        </div>

    </div>

    {{-- Загрузка фотографии --}}
    <div wire:loading wire:target="avatar" class="text-sm text-brand-600">
        Загружаем фотографию...
    </div>

    {{-- Ошибка валидации --}}
    <flux:error name="avatar" />

    {{-- Отмена выбора новой фотографии --}}
    @if ($avatar)
    <flux:button
        type="button"
        variant="ghost"
        size="sm"
        wire:click="$set('avatar', null); $set('removeAvatar', false)">
        Отменить выбор
    </flux:button>

    {{-- Удаление сохранённой фотографии --}}
    @elseif (isset($child) && $child->avatar_path && ! $removeAvatar)
    <flux:button
        type="button"
        variant="ghost"
        size="sm"
        wire:click="$set('showDeleteAvatarModal', true)">
        Удалить фотографию
    </flux:button>

    {{-- Отмена удаления --}}
    @elseif (isset($child) && $child->avatar_path && $removeAvatar)
    <flux:button
        type="button"
        variant="ghost"
        size="sm"
        wire:click="$set('removeAvatar', false)">
        Восстановить фотографию
    </flux:button>
    @endif

    {{-- Подтверждение удаления --}}
    <flux:modal wire:model="showDeleteAvatarModal" class="md:w-[400px]">

        <div class="space-y-5">

            <div class="space-y-2">

                <flux:heading size="lg">
                    Удалить фотографию?
                </flux:heading>

                <flux:text>
                    Фотография будет удалена из профиля ребёнка после сохранения изменений.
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
                    wire:click="$set('removeAvatar', true); $set('showDeleteAvatarModal', false)"
                    wire:loading.attr="disabled"
                    wire:target="$set('removeAvatar')">
                    Да, удалить
                </flux:button>

            </div>

        </div>

    </flux:modal>

</div>