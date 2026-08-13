<div>
    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Horaires du poste') }}</h3>

    @can('update', $position)
        <form wire:submit="addSchedule" class="grid grid-cols-1 sm:grid-cols-5 gap-4 mb-6">
            <div>
                <x-input-label for="day_of_week" :value="__('Jour')" />
                <select wire:model="day_of_week" id="day_of_week" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    <option value="">{{ __('Sélectionner...') }}</option>
                    @foreach (\App\Livewire\Forms\LaboratoryForm::DAY_LABELS as $day => $label)
                        <option value="{{ $day }}">{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('day_of_week')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="start_time" :value="__('Début')" />
                <x-text-input wire:model="start_time" id="start_time" class="mt-1 block w-full" type="time" />
                <x-input-error :messages="$errors->get('start_time')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="end_time" :value="__('Fin')" />
                <x-text-input wire:model="end_time" id="end_time" class="mt-1 block w-full" type="time" />
                <x-input-error :messages="$errors->get('end_time')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="minimum_staff" :value="__('Effectif minimum')" />
                <x-text-input wire:model="minimum_staff" id="minimum_staff" class="mt-1 block w-full" type="number" min="1" />
                <x-input-error :messages="$errors->get('minimum_staff')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="maximum_staff" :value="__('Effectif maximum')" />
                <x-text-input wire:model="maximum_staff" id="maximum_staff" class="mt-1 block w-full" type="number" min="1" />
                <x-input-error :messages="$errors->get('maximum_staff')" class="mt-2" />
            </div>

            <div class="sm:col-span-5">
                <x-primary-button>{{ __('Ajouter le créneau') }}</x-primary-button>
            </div>
        </form>
    @endcan

    <ul class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
        @forelse ($schedules as $schedule)
            <li class="py-2 flex items-center justify-between" wire:key="schedule-{{ $schedule->id }}">
                <div>
                    <span class="text-gray-900 dark:text-gray-100">{{ \App\Livewire\Forms\LaboratoryForm::DAY_LABELS[$schedule->day_of_week] }}</span>
                    <span class="text-gray-500 dark:text-gray-400">{{ $schedule->start_time->format('H:i') }} – {{ $schedule->end_time->format('H:i') }}</span>
                    <span class="text-gray-500 dark:text-gray-400">
                        {{ __('min.') }} {{ $schedule->minimum_staff }}{{ $schedule->maximum_staff ? ' / '.__('max.').' '.$schedule->maximum_staff : '' }}
                    </span>
                    @if ($schedule->active)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">{{ __('actif') }}</span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">{{ __('désactivé') }}</span>
                    @endif
                </div>

                @can('update', $position)
                    <button type="button" wire:click="toggleScheduleActive({{ $schedule->id }})" class="text-red-600 dark:text-red-400 hover:underline">
                        {{ $schedule->active ? __('Désactiver') : __('Réactiver') }}
                    </button>
                @endcan
            </li>
        @empty
            <li class="py-2 text-gray-500 dark:text-gray-400">{{ __('Aucun créneau horaire renseigné.') }}</li>
        @endforelse
    </ul>
</div>
