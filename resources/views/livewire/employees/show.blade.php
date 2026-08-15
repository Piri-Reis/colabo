<x-slot name="header">
    <div class="flex items-center justify-between">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ $employee->fullName() }}
        </h2>

        @can('update', $employee)
            <div class="flex items-center gap-3">
                <a href="{{ route('employees.edit', $employee) }}" wire:navigate>
                    <x-secondary-button type="button">{{ __('Modifier') }}</x-secondary-button>
                </a>

                @if ($employee->active)
                    <x-danger-button type="button" wire:click="toggleActive" wire:confirm="{{ __('Confirmer la désactivation de cet employé ?') }}">
                        {{ __('Désactiver') }}
                    </x-danger-button>
                @else
                    <x-primary-button type="button" wire:click="toggleActive" wire:confirm="{{ __('Confirmer la réactivation de cet employé ?') }}">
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
                    @if ($employee->active)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">{{ __('Actif') }}</span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">{{ __('Désactivé') }}</span>
                    @endif
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Numéro employé') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $employee->employee_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Profil') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $employee->profile->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Laboratoire') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $employee->laboratory->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __("Date d'entrée") }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $employee->hire_date->format('d/m/Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Type de contrat') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $employee->employment_type }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Heures hebdomadaires') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $employee->contract_hours_week }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Email') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $employee->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Téléphone') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $employee->phone ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Adresse') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $employee->address ?? '—' }} {{ $employee->postal_code }} {{ $employee->city }}</dd>
                    </div>
                </dl>
            </div>

            @can('linkUserAccount', $employee)
                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <livewire:employees.link-user-account :employee="$employee" :key="'link-user-'.$employee->id" />
                </div>
            @else
                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">{{ __('Compte utilisateur') }}</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $employee->user ? __('Un compte utilisateur est lié à cet employé.') : __("Aucun compte utilisateur n'est lié à cet employé.") }}
                    </p>
                </div>
            @endcan

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <livewire:employees.skills :employee="$employee" :key="'skills-'.$employee->id" />
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <livewire:employees.availabilities :employee="$employee" :key="'availabilities-'.$employee->id" />
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <livewire:employees.absences :employee="$employee" :key="'absences-'.$employee->id" />
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <livewire:employees.rotations :employee="$employee" :key="'rotations-'.$employee->id" />
            </div>
        </div>
    </div>
</div>
