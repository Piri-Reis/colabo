<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
        {{ $laboratory ? __('Modifier le laboratoire') : __('Nouveau laboratoire') }}
    </h2>
</x-slot>

<div>
    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form wire:submit="save" class="space-y-6">
                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Informations générales') }}</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="name" :value="__('Nom')" />
                            <x-text-input wire:model="form.name" id="name" class="mt-1 block w-full" type="text" required />
                            <x-input-error :messages="$errors->get('form.name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="code" :value="__('Code')" />
                            <x-text-input wire:model="form.code" id="code" class="mt-1 block w-full" type="text" required />
                            <x-input-error :messages="$errors->get('form.code')" class="mt-2" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="address" :value="__('Adresse')" />
                            <x-text-input wire:model="form.address" id="address" class="mt-1 block w-full" type="text" />
                            <x-input-error :messages="$errors->get('form.address')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="postal_code" :value="__('Code postal')" />
                            <x-text-input wire:model="form.postal_code" id="postal_code" class="mt-1 block w-full" type="text" />
                            <x-input-error :messages="$errors->get('form.postal_code')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="city" :value="__('Ville')" />
                            <x-text-input wire:model="form.city" id="city" class="mt-1 block w-full" type="text" />
                            <x-input-error :messages="$errors->get('form.city')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="phone" :value="__('Téléphone')" />
                            <x-text-input wire:model="form.phone" id="phone" class="mt-1 block w-full" type="text" />
                            <x-input-error :messages="$errors->get('form.phone')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="email" :value="__('Email')" />
                            <x-text-input wire:model="form.email" id="email" class="mt-1 block w-full" type="email" />
                            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="timezone" :value="__('Fuseau horaire')" />
                            <x-text-input wire:model="form.timezone" id="timezone" class="mt-1 block w-full" type="text" required />
                            <x-input-error :messages="$errors->get('form.timezone')" class="mt-2" />
                        </div>

                        <div class="flex items-center mt-6">
                            <label class="inline-flex items-center">
                                <input type="checkbox" wire:model="form.active" class="rounded dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-indigo-600 dark:focus:ring-offset-gray-800">
                                <span class="ms-2 text-sm text-gray-600 dark:text-gray-400">{{ __('Laboratoire actif') }}</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __("Horaires d'ouverture") }}</h3>

                    <div class="space-y-3">
                        @foreach ($form->openingHours as $index => $hour)
                            <div class="flex flex-wrap items-center gap-4" wire:key="opening-hour-{{ $index }}">
                                <div class="w-28 text-sm font-medium text-gray-700 dark:text-gray-300">
                                    {{ \App\Livewire\Forms\LaboratoryForm::DAY_LABELS[$hour['day_of_week']] }}
                                </div>

                                <label class="inline-flex items-center">
                                    <input type="checkbox" wire:model="form.openingHours.{{ $index }}.is_open" class="rounded dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-indigo-600 dark:focus:ring-offset-gray-800">
                                    <span class="ms-2 text-sm text-gray-600 dark:text-gray-400">{{ __('Ouvert') }}</span>
                                </label>

                                <div>
                                    <x-text-input wire:model="form.openingHours.{{ $index }}.opening_time" type="time" class="w-32" />
                                </div>

                                <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('à') }}</span>

                                <div>
                                    <x-text-input wire:model="form.openingHours.{{ $index }}.closing_time" type="time" class="w-32" />
                                </div>

                                <x-input-error :messages="$errors->get('form.openingHours.' . $index . '.opening_time')" />
                                <x-input-error :messages="$errors->get('form.openingHours.' . $index . '.closing_time')" />
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <x-primary-button>{{ __('Enregistrer') }}</x-primary-button>

                    <a href="{{ $laboratory ? route('laboratories.show', $laboratory) : route('laboratories.index') }}" wire:navigate>
                        <x-secondary-button type="button">{{ __('Annuler') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
