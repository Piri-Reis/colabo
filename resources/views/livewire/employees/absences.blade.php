<div>
    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Congés et absences') }}</h3>

    @can('update', $employee)
        <form wire:submit="addAbsence" class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
            <div>
                <x-input-label for="type" :value="__('Type')" />
                <select wire:model="type" id="type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    <option value="">{{ __('Sélectionner...') }}</option>
                    @foreach (\App\Models\Absence::TYPES as $absenceType)
                        <option value="{{ $absenceType }}">{{ $absenceType }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('type')" class="mt-2" />
            </div>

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
                <x-input-label for="comment" :value="__('Commentaire')" />
                <x-text-input wire:model="comment" id="comment" class="mt-1 block w-full" type="text" />
                <x-input-error :messages="$errors->get('comment')" class="mt-2" />
            </div>

            <div class="sm:col-span-4">
                <x-primary-button>{{ __('Ajouter') }}</x-primary-button>
            </div>
        </form>
    @endcan

    <ul class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
        @forelse ($absences as $absence)
            <li class="py-2 flex items-center justify-between" wire:key="absence-{{ $absence->id }}">
                <div>
                    <span class="text-gray-900 dark:text-gray-100">{{ $absence->type }}</span>
                    <span class="text-gray-500 dark:text-gray-400">
                        {{ $absence->start_datetime->format('d/m/Y H:i') }} → {{ $absence->end_datetime->format('d/m/Y H:i') }}
                    </span>
                    @if ($absence->status === \App\Models\Absence::STATUS_ANNULE)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">{{ __('annulé') }}</span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">{{ $absence->status }}</span>
                    @endif
                    @if ($absence->comment)
                        <span class="text-gray-500 dark:text-gray-400">— {{ $absence->comment }}</span>
                    @endif
                </div>

                @can('update', $employee)
                    @if ($absence->status !== \App\Models\Absence::STATUS_ANNULE)
                        <button type="button" wire:click="cancelAbsence({{ $absence->id }})" wire:confirm="{{ __('Annuler ce congé ?') }}" class="text-red-600 dark:text-red-400 hover:underline">
                            {{ __('Annuler') }}
                        </button>
                    @endif
                @endcan
            </li>
        @empty
            <li class="py-2 text-gray-500 dark:text-gray-400">{{ __('Aucun congé ou absence renseigné.') }}</li>
        @endforelse
    </ul>
</div>
