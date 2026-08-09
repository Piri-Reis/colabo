<x-slot name="header">
    <div class="flex items-center justify-between">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ $laboratory->name }}
        </h2>

        @can('update', $laboratory)
            <div class="flex items-center gap-3">
                <a href="{{ route('laboratories.edit', $laboratory) }}" wire:navigate>
                    <x-secondary-button type="button">{{ __('Modifier') }}</x-secondary-button>
                </a>

                @if ($laboratory->active)
                    <x-danger-button type="button" wire:click="toggleActive" wire:confirm="{{ __('Confirmer la désactivation de ce laboratoire ? Il ne pourra plus recevoir de planning.') }}">
                        {{ __('Désactiver') }}
                    </x-danger-button>
                @else
                    <x-primary-button type="button" wire:click="toggleActive" wire:confirm="{{ __('Confirmer la réactivation de ce laboratoire ?') }}">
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
                    @if ($laboratory->active)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">{{ __('Actif') }}</span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">{{ __('Désactivé — ne peut recevoir aucune affectation de planning') }}</span>
                    @endif
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Code') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $laboratory->code }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Fuseau horaire') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $laboratory->timezone }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Adresse') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $laboratory->address ?? '—' }} {{ $laboratory->postal_code }} {{ $laboratory->city }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Téléphone') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $laboratory->phone ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Email') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $laboratory->email ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __("Horaires d'ouverture") }}</h3>

                <ul class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    @foreach ($openingHours as $hour)
                        <li class="py-2 flex items-center justify-between">
                            <span class="text-gray-700 dark:text-gray-300">{{ \App\Livewire\Forms\LaboratoryForm::DAY_LABELS[$hour->day_of_week] }}</span>
                            @if ($hour->is_open)
                                <span class="text-gray-900 dark:text-gray-100">{{ $hour->opening_time?->format('H:i') }} – {{ $hour->closing_time?->format('H:i') }}</span>
                            @else
                                <span class="text-gray-400 dark:text-gray-500">{{ __('Fermé') }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <livewire:laboratories.closures :laboratory="$laboratory" :key="'closures-'.$laboratory->id" />
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <livewire:laboratories.holiday-exceptions :laboratory="$laboratory" :key="'holiday-exceptions-'.$laboratory->id" />
            </div>
        </div>
    </div>
</div>
