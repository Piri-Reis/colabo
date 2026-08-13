<x-slot name="header">
    <div class="flex items-center justify-between">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ $position->name }}
        </h2>

        @can('update', $position)
            <div class="flex items-center gap-3">
                <a href="{{ route('positions.edit', $position) }}" wire:navigate>
                    <x-secondary-button type="button">{{ __('Modifier') }}</x-secondary-button>
                </a>

                @if ($position->active)
                    <x-danger-button type="button" wire:click="toggleActive" wire:confirm="{{ __('Confirmer la désactivation de ce poste ?') }}">
                        {{ __('Désactiver') }}
                    </x-danger-button>
                @else
                    <x-primary-button type="button" wire:click="toggleActive" wire:confirm="{{ __('Confirmer la réactivation de ce poste ?') }}">
                        {{ __('Réactiver') }}
                    </x-primary-button>
                @endif
            </div>
        @endcan
    </div>
</x-slot>

<div>
    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="flex items-center gap-3 mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">{{ __('Informations générales') }}</h3>
                    @if ($position->active)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">{{ __('Actif') }}</span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">{{ __('Désactivé') }}</span>
                    @endif
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Code') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $position->code }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Laboratoire') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $position->laboratory->name }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Description') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $position->description ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Profils compatibles') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $position->profiles->pluck('name')->join(', ') ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Compétences nécessaires') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">
                            @forelse ($position->skills as $skill)
                                <div>{{ $skill->name }}{{ $skill->pivot->required_level ? ' — '.__('niveau').' '.$skill->pivot->required_level : '' }}</div>
                            @empty
                                —
                            @endforelse
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <livewire:positions.schedules :position="$position" :key="'schedules-'.$position->id" />
            </div>
        </div>
    </div>
</div>
