<x-slot name="header">
    <div class="flex items-center justify-between">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ $schedule->laboratory->name }} — {{ $schedule->start_date->format('d/m/Y') }} – {{ $schedule->end_date->format('d/m/Y') }}
        </h2>

        <div class="flex items-center gap-3">
            @can('validate', $schedule)
                @if (in_array($schedule->status, [\App\Models\Schedule::STATUS_PREVISIONNEL, \App\Models\Schedule::STATUS_MODIFIE]))
                    <x-primary-button type="button" wire:click="validatePlanning" wire:confirm="{{ __('Confirmer la validation de ce planning ?') }}">
                        {{ __('Valider') }}
                    </x-primary-button>
                @endif
            @endcan

            @can('lock', $schedule)
                @if ($schedule->status === \App\Models\Schedule::STATUS_VALIDE)
                    <x-danger-button type="button" wire:click="lock" wire:confirm="{{ __('Confirmer le verrouillage de ce planning ? Toute modification ultérieure créera une nouvelle version.') }}">
                        {{ __('Verrouiller') }}
                    </x-danger-button>
                @endif
            @endcan
        </div>
    </div>
</x-slot>

<div>
    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="flex items-center gap-3 mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">{{ __('Informations générales') }}</h3>
                    <x-schedule-status-badge :status="$schedule->status" />
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm mb-6">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Rotation') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $schedule->rotation?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Version') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">
                            {{ $schedule->version }}
                            @if ($schedule->previousVersion)
                                <a href="{{ route('schedules.show', $schedule->previousVersion) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline text-xs" wire:navigate>({{ __('version précédente') }})</a>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Généré le') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $schedule->generated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('Validé le') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $schedule->validated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>

                <h4 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">{{ __('Résumé') }}</h4>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-sm mb-4">
                    <div class="p-3 bg-gray-50 dark:bg-gray-900 rounded-lg text-center">
                        <div class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $summary['total'] }}</div>
                        <div class="text-gray-500 dark:text-gray-400">{{ __('Total') }}</div>
                    </div>
                    @foreach (\App\Models\ScheduleAssignment::STATUSES as $status)
                        <div class="p-3 bg-gray-50 dark:bg-gray-900 rounded-lg text-center">
                            <div class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $summary[$status] ?? 0 }}</div>
                            <div class="text-gray-500 dark:text-gray-400"><x-assignment-status-badge :status="$status" /></div>
                        </div>
                    @endforeach
                </div>

                @if (count($staffingAlerts) > 0)
                    <div class="p-4 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-lg text-sm text-red-800 dark:text-red-200">
                        <p class="font-medium mb-1">{{ __('Effectif minimum non atteint :') }}</p>
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($staffingAlerts as $alert)
                                <li>{{ \Illuminate\Support\Carbon::parse($alert['date'])->format('d/m/Y') }} — {{ $alert['staffed'] }}/{{ $alert['minimum'] }} {{ __('couvert(s)') }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <livewire:schedules.grid :schedule="$schedule" :key="'grid-'.$schedule->id.'-'.$schedule->status" />
            </div>
        </div>
    </div>
</div>
