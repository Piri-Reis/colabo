<div>
    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Fermetures exceptionnelles') }}</h3>

    @can('update', $laboratory)
        <form wire:submit="addClosure" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
            <div>
                <x-input-label for="start_datetime" :value="__('Début')" />
                <x-text-input wire:model="start_datetime" id="start_datetime" class="mt-1 block w-full" type="datetime-local" />
                <x-input-error :messages="$errors->get('start_datetime')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="end_datetime" :value="__('Fin')" />
                <x-text-input wire:model="end_datetime" id="end_datetime" class="mt-1 block w-full" type="datetime-local" />
                <x-input-error :messages="$errors->get('end_datetime')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="type" :value="__('Type')" />
                <select wire:model="type" id="type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    <option value="fermeture_exceptionnelle">{{ __('Fermeture exceptionnelle') }}</option>
                    <option value="fermeture_annuelle">{{ __('Fermeture annuelle') }}</option>
                    <option value="jour_ferie">{{ __('Jour férié') }}</option>
                    <option value="autre">{{ __('Autre') }}</option>
                </select>
                <x-input-error :messages="$errors->get('type')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="reason" :value="__('Motif')" />
                <x-text-input wire:model="reason" id="reason" class="mt-1 block w-full" type="text" />
                <x-input-error :messages="$errors->get('reason')" class="mt-2" />
            </div>

            <div class="sm:col-span-2">
                <x-primary-button>{{ __('Ajouter la fermeture') }}</x-primary-button>
            </div>
        </form>
    @endcan

    <ul class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
        @forelse ($closures as $closure)
            <li class="py-2 flex items-center justify-between" wire:key="closure-{{ $closure->id }}">
                <div>
                    <span class="text-gray-900 dark:text-gray-100">{{ $closure->start_datetime->format('d/m/Y H:i') }} → {{ $closure->end_datetime->format('d/m/Y H:i') }}</span>
                    <span class="text-gray-500 dark:text-gray-400">({{ $closure->type }}{{ $closure->reason ? ' — '.$closure->reason : '' }})</span>
                </div>

                @can('update', $laboratory)
                    <button type="button" wire:click="removeClosure({{ $closure->id }})" wire:confirm="{{ __('Supprimer cette fermeture ?') }}" class="text-red-600 dark:text-red-400 hover:underline">
                        {{ __('Supprimer') }}
                    </button>
                @endcan
            </li>
        @empty
            <li class="py-2 text-gray-500 dark:text-gray-400">{{ __('Aucune fermeture exceptionnelle.') }}</li>
        @endforelse
    </ul>
</div>
