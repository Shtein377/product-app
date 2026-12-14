<?php

use App\Models\Child;
use Livewire\Component;
use App\Livewire\Concerns\HandlesChildAvatar;

new class extends Component
{
    use HandlesChildAvatar;

    public Child $child;

    public string $name = '';
    public string $birth_date = '';
    public string $gender = '';

    public ?int $birth_weight_g = null;
    public ?string $birth_height_cm = null;
    public ?int $gestation_weeks = null;

    public ?string $blood_type = null;
    public ?string $rh_factor = null;

    public ?string $allergies = null;
    public ?string $notes = null;
    public bool $showDeleteAvatarModal = false;

    public function mount(Child $child): void
    {
        $this->authorize('view', $child);
        $this->authorize('update', $child);

        $this->child = $child;

        $this->name = $child->name;
        $this->birth_date = $child->birth_date->format('Y-m-d');
        $this->gender = $child->gender;

        $this->birth_weight_g = $child->birth_weight_g;
        $this->birth_height_cm = $child->birth_height_cm;
        $this->gestation_weeks = $child->gestation_weeks;

        $this->blood_type = $child->blood_type;
        $this->rh_factor = $child->rh_factor;

        $this->allergies = $child->allergies;
        $this->notes = $child->notes;
    }

    public function save()
    {
        $this->blood_type = $this->blood_type ?: null;
        $this->rh_factor = $this->rh_factor ?: null;

        $validated = $this->validate(array_merge([
            'name' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', 'in:male,female'],

            'birth_weight_g' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'birth_height_cm' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'gestation_weeks' => ['nullable', 'integer', 'min:20', 'max:45'],

            'blood_type' => ['nullable', 'in:I,II,III,IV'],
            'rh_factor' => ['nullable', 'in:positive,negative'],

            'allergies' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ], $this->avatarRules()), [
            'name.required' => 'Укажите имя ребёнка.',
            'birth_date.required' => 'Укажите дату рождения.',
            'birth_date.before_or_equal' => 'Дата рождения не может быть в будущем.',
            'gender.required' => 'Выберите пол ребёнка.',
            'gender.in' => 'Выберите корректное значение.',
        ]);

        unset($validated['avatar']);

        $this->authorize('update', $this->child);

        $this->child->update($validated);

        $this->saveChildAvatar($this->child);

        session()->flash('success', 'Профиль ребёнка успешно обновлён.');

        return $this->redirectRoute('children.show', [
            'child' => $this->child,
        ]);
    }
};
?>

<div class="mx-auto max-w-4xl space-y-6 p-6">

    <div class="space-y-2">
        <flux:heading size="xl">Редактировать профиль</flux:heading>

        <flux:text>
            Измените основную информацию о ребёнке.
            Медицинские данные можно дополнить или обновить позже.
        </flux:text>
    </div>

    <form wire:submit="save" class="space-y-6">

        {{-- Основная информация --}}
        <flux:card class="space-y-4">
            <flux:heading size="lg">Основная информация</flux:heading>

            <flux:field>
                <flux:label>Имя ребёнка</flux:label>
                <flux:input wire:model="name" />
                <flux:error name="name" />
            </flux:field>

            <flux:field>
                <flux:label>Дата рождения</flux:label>
                <flux:input type="date" wire:model="birth_date" />
                <flux:error name="birth_date" />
            </flux:field>

            <flux:field>
                <flux:label>Пол</flux:label>
                <flux:select wire:model="gender">
                    <flux:select.option value="">Выберите пол</flux:select.option>
                    <flux:select.option value="male">Мальчик</flux:select.option>
                    <flux:select.option value="female">Девочка</flux:select.option>
                </flux:select>
                <flux:error name="gender" />
            </flux:field>
        </flux:card>

        {{-- Фотография ребёнка --}}
        <flux:card class="space-y-4">
            @include('components.child-avatar-upload')
        </flux:card>

        {{-- Данные при рождении --}}
        <flux:card class="space-y-4">
            <flux:heading size="lg">Данные при рождении</flux:heading>

            <flux:field>
                <flux:label>Вес при рождении (г)</flux:label>
                <flux:input type="number" wire:model="birth_weight_g" />
                <flux:error name="birth_weight_g" />
            </flux:field>

            <flux:field>
                <flux:label>Рост при рождении (см)</flux:label>
                <flux:input type="number" step="0.1" wire:model="birth_height_cm" />
                <flux:error name="birth_height_cm" />
            </flux:field>

            <flux:field>
                <flux:label>Срок беременности (недель)</flux:label>
                <flux:input type="number" wire:model="gestation_weeks" />
                <flux:error name="gestation_weeks" />
            </flux:field>
        </flux:card>

        {{-- Медицинская информация --}}
        <flux:card class="space-y-4">
            <flux:heading size="lg">Медицинская информация</flux:heading>

            <flux:field>
                <flux:label>Группа крови</flux:label>

                <flux:select wire:model="blood_type">
                    <flux:select.option value="">Не указана</flux:select.option>
                    <flux:select.option value="I">I (O)</flux:select.option>
                    <flux:select.option value="II">II (A)</flux:select.option>
                    <flux:select.option value="III">III (B)</flux:select.option>
                    <flux:select.option value="IV">IV (AB)</flux:select.option>
                </flux:select>

                <flux:error name="blood_type" />
            </flux:field>

            <flux:field>
                <flux:label>Резус-фактор</flux:label>

                <flux:select wire:model="rh_factor">
                    <flux:select.option value="">Не указан</flux:select.option>
                    <flux:select.option value="positive">Положительный (+)</flux:select.option>
                    <flux:select.option value="negative">Отрицательный (-)</flux:select.option>
                </flux:select>

                <flux:error name="rh_factor" />
            </flux:field>

            <!-- <flux:field>
                <flux:label>Аллергии</flux:label>
                <flux:textarea wire:model="allergies" rows="3" />
                <flux:error name="allergies" />
            </flux:field> -->

            <flux:field>
                <flux:label>Дополнительные заметки</flux:label>
                <flux:textarea wire:model="notes" rows="3" />
                <flux:error name="notes" />
            </flux:field>
        </flux:card>

        <div class="flex flex-wrap gap-3">
            <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                Сохранить изменения
            </flux:button>

            <flux:button
                href="{{ route('children.show', $child) }}"
                variant="ghost">
                Отмена
            </flux:button>
        </div>

    </form>

</div>