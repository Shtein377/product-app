@props(['child'])

@php
$ageLabel = \App\Support\ChildAge::label($child);

$roleLabels = [
'owner' => 'Владелец',
'parent' => 'Родитель',
'viewer' => 'Наблюдатель',
];

$roleLabel = $roleLabels[$child->pivot->role]
?? $child->pivot->role;
@endphp


<div {{ $attributes }}>

    <a
        href="{{ route('children.show', $child) }}"
        wire:navigate
        class="app-card app-card-interactive group flex h-full flex-col gap-4 no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">

        {{-- Фотография или аватар ребёнка --}}
        <div class="flex items-start gap-4">

            <div class="size-20 shrink-0 overflow-hidden rounded-2xl bg-brand-50">

                @if ($child->avatar_path)
                <img
                    src="{{ route('children.avatar', $child) }}"
                    alt="Фотография {{ $child->name }}"
                    class="size-full object-cover"
                    loading="lazy">
                @else
                <div class="flex size-full items-center justify-center text-brand-600">
                    <span class="text-3xl font-semibold">
                        {{ mb_strtoupper(mb_substr($child->name, 0, 1)) }}
                    </span>
                </div>
                @endif

            </div>

            {{-- Основная информация --}}
            <div class="min-w-0 flex-1 space-y-1">

                <h3 class="truncate text-lg font-semibold text-app-text">
                    {{ $child->name }}
                </h3>

                <p class="text-sm font-medium text-growth-700">
                    {{ $ageLabel }}
                </p>

                <p class="text-sm text-app-text-muted">
                    {{ $child->birth_date->format('d.m.Y') }}
                </p>

            </div>

        </div>

        {{-- Нижняя часть карточки --}}
        <div class="mt-auto flex items-center justify-between gap-2 border-t border-app-border pt-3">

            <span class="rounded-full bg-app-surface-muted px-3 py-1 text-xs font-medium text-app-text-muted">
                {{ $roleLabel }}
            </span>

            <span class="text-sm font-medium text-brand-600 transition group-hover:translate-x-1">
                Открыть профиль →
            </span>

        </div>

    </a>

</div>