<?php

use App\Models\Child;
use Livewire\Component;

new class extends Component
{
    public Child $child;

    public function mount(Child $child): void
    {
        $this->authorize('view', $child);

        $this->child = $child;
    }
};
?>

<div class="mx-auto max-w-5xl space-y-6 p-6">

    <div class="flex items-center justify-between">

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
            icon="arrow-left"
        >
            К профилю ребёнка
        </flux:button>

    </div>

    <flux:card>
        <flux:text>
            Раздел роста и развития ребёнка.
        </flux:text>
    </flux:card>

</div>