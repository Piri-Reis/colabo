<div>
    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Ouvertures exceptionnelles les jours fériés') }}</h3>

    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
        {{ __('Par défaut, un jour férié ferme le laboratoire. Ajoutez une exception ci-dessous pour ouvrir explicitement ce laboratoire un jour férié donné.') }}
    </p>

    @can('update', $laboratory)
        <form wire:submit="addException" class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div>
                <x-input-label for="holiday_id" :value="__('Jour férié')" />
                <select wire:model="holiday_id" id="holiday_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    <option value="">{{ __('Sélectionner...') }}</option>
                    @foreach ($availableHolidays as $holiday)
                        <option value="{{ $holiday->id }}">{{ $holiday->name }} ({{ $holiday->date->format('d/m/Y') }})</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('holiday_id')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="opening_time" :value="__('Heure d\'ouverture')" />
                <x-text-input wire:model="opening_time" id="opening_time" class="mt-1 block w-full" type="time" />
                <x-input-error :messages="$errors->get('opening_time')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="closing_time" :value="__('Heure de fermeture')" />
                <x-text-input wire:model="closing_time" id="closing_time" class="mt-1 block w-full" type="time" />
                <x-input-error :messages="$errors->get('closing_time')" class="mt-2" />
            </div>

            <div class="sm:col-span-3">
                <x-primary-button>{{ __("Ajouter l'exception") }}</x-primary-button>
            </div>
        </form>
    @endcan

    <ul class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
        @forelse ($exceptions as $exception)
            <li class="py-2 flex items-center justify-between" wire:key="exception-{{ $exception->id }}">
                <div>
                    <span class="text-gray-900 dark:text-gray-100">{{ $exception->holiday->name }} ({{ $exception->holiday->date->format('d/m/Y') }})</span>
                    @if ($exception->opening_time && $exception->closing_time)
                        <span class="text-gray-500 dark:text-gray-400">— {{ $exception->opening_time->format('H:i') }} à {{ $exception->closing_time->format('H:i') }}</span>
                    @endif
                </div>

                @can('update', $laboratory)
                    <button type="button" wire:click="removeException({{ $exception->id }})" wire:confirm="{{ __('Supprimer cette exception d\'ouverture ?') }}" class="text-red-600 dark:text-red-400 hover:underline">
                        {{ __('Supprimer') }}
                    </button>
                @endcan
            </li>
        @empty
            <li class="py-2 text-gray-500 dark:text-gray-400">{{ __('Aucune exception : ce laboratoire suit la fermeture par défaut des jours fériés.') }}</li>
        @endforelse
    </ul>
</div>
