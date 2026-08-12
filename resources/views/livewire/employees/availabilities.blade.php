<div>
    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Disponibilités') }}</h3>

    @can('update', $employee)
        <form wire:submit="addAvailability" class="grid grid-cols-1 sm:grid-cols-5 gap-4 mb-6">
            <div>
                <x-input-label for="date" :value="__('Date')" />
                <x-text-input wire:model="date" id="date" class="mt-1 block w-full" type="date" />
                <x-input-error :messages="$errors->get('date')" class="mt-2" />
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
                <x-input-label for="available" :value="__('Statut')" />
                <select wire:model="available" id="available" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    <option value="0">{{ __('Indisponible') }}</option>
                    <option value="1">{{ __('Disponible') }}</option>
                </select>
                <x-input-error :messages="$errors->get('available')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="reason" :value="__('Motif')" />
                <x-text-input wire:model="reason" id="reason" class="mt-1 block w-full" type="text" />
                <x-input-error :messages="$errors->get('reason')" class="mt-2" />
            </div>

            <div class="sm:col-span-5">
                <x-primary-button>{{ __('Ajouter' ) }}</x-primary-button>
            </div>
        </form>
    @endcan

    <ul class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
        @forelse ($availabilities as $availability)
            <li class="py-2 flex items-center justify-between" wire:key="availability-{{ $availability->id }}">
                <div>
                    <span class="text-gray-900 dark:text-gray-100">{{ $availability->date->format('d/m/Y') }}</span>
                    <span class="text-gray-500 dark:text-gray-400">
                        {{ $availability->start_time?->format('H:i') ?? __('journée entière') }}
                        @if ($availability->start_time && $availability->end_time)
                            → {{ $availability->end_time->format('H:i') }}
                        @endif
                    </span>
                    @if ($availability->available)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">{{ __('Disponible') }}</span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">{{ __('Indisponible') }}</span>
                    @endif
                    @if ($availability->reason)
                        <span class="text-gray-500 dark:text-gray-400">— {{ $availability->reason }}</span>
                    @endif
                </div>

                @can('update', $employee)
                    <button type="button" wire:click="removeAvailability({{ $availability->id }})" wire:confirm="{{ __('Supprimer cette disponibilité ?') }}" class="text-red-600 dark:text-red-400 hover:underline">
                        {{ __('Supprimer') }}
                    </button>
                @endcan
            </li>
        @empty
            <li class="py-2 text-gray-500 dark:text-gray-400">{{ __('Aucune disponibilité renseignée.') }}</li>
        @endforelse
    </ul>
</div>
