<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
        {{ __('Générer un planning') }}
    </h2>
</x-slot>

<div>
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <form wire:submit="generate" class="space-y-6">
                    <div>
                        <x-input-label for="rotation_id" :value="__('Rotation (gabarit)')" />
                        <select wire:model="rotation_id" id="rotation_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            <option value="">{{ __('Sélectionner...') }}</option>
                            @foreach ($rotations as $rotation)
                                <option value="{{ $rotation->id }}">{{ $rotation->laboratory->name }} — {{ $rotation->name }} ({{ $rotation->weeks_count }} {{ __('semaine(s)') }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('rotation_id')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="start_date" :value="__('Début de la période')" />
                            <x-text-input wire:model="start_date" id="start_date" type="date" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="end_date" :value="__('Fin de la période')" />
                            <x-text-input wire:model="end_date" id="end_date" type="date" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                        </div>
                    </div>

                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __("Le planning projette le gabarit de rotation sélectionné sur cette période, en appliquant les règles bloquantes (fermetures, jours fériés, congés, disponibilités, compatibilité profil/compétences, chevauchements).") }}
                    </p>

                    <div class="flex justify-end gap-3">
                        <a href="{{ route('schedules.index') }}" wire:navigate>
                            <x-secondary-button type="button">{{ __('Annuler') }}</x-secondary-button>
                        </a>
                        <x-primary-button>{{ __('Générer') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
