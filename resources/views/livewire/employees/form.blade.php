<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
        {{ $employee ? __("Modifier l'employé") : __('Nouvel employé') }}
    </h2>
</x-slot>

<div>
    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form wire:submit="save" class="space-y-6">
                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Informations personnelles') }}</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="first_name" :value="__('Prénom')" />
                            <x-text-input wire:model="form.first_name" id="first_name" class="mt-1 block w-full" type="text" required />
                            <x-input-error :messages="$errors->get('form.first_name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="last_name" :value="__('Nom')" />
                            <x-text-input wire:model="form.last_name" id="last_name" class="mt-1 block w-full" type="text" required />
                            <x-input-error :messages="$errors->get('form.last_name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="email" :value="__('Email')" />
                            <x-text-input wire:model="form.email" id="email" class="mt-1 block w-full" type="email" />
                            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="phone" :value="__('Téléphone')" />
                            <x-text-input wire:model="form.phone" id="phone" class="mt-1 block w-full" type="text" />
                            <x-input-error :messages="$errors->get('form.phone')" class="mt-2" />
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
                    </div>
                </div>

                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Informations professionnelles') }}</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="employee_number" :value="__('Numéro employé')" />
                            <x-text-input wire:model="form.employee_number" id="employee_number" class="mt-1 block w-full" type="text" required />
                            <x-input-error :messages="$errors->get('form.employee_number')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="profile_id" :value="__('Profil')" />
                            <select wire:model="form.profile_id" id="profile_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                                <option value="">{{ __('Sélectionner...') }}</option>
                                @foreach ($profiles as $profile)
                                    <option value="{{ $profile->id }}">{{ $profile->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('form.profile_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="laboratory_id" :value="__('Laboratoire')" />
                            @if ($canChooseLaboratory)
                                <select wire:model="form.laboratory_id" id="laboratory_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                                    <option value="">{{ __('Sélectionner...') }}</option>
                                    @foreach ($laboratories as $laboratory)
                                        <option value="{{ $laboratory->id }}">{{ $laboratory->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    {{ optional($laboratories->firstWhere('id', $form->laboratory_id))->name ?? __('Votre laboratoire') }}
                                    <span class="block text-xs">{{ __('Un responsable de laboratoire ne peut affecter un employé qu\'à son propre laboratoire.') }}</span>
                                </p>
                            @endif
                            <x-input-error :messages="$errors->get('form.laboratory_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="hire_date" :value="__(\"Date d'entrée\")" />
                            <x-text-input wire:model="form.hire_date" id="hire_date" class="mt-1 block w-full" type="date" />
                            <x-input-error :messages="$errors->get('form.hire_date')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="employment_type" :value="__('Type de contrat')" />
                            <select wire:model="form.employment_type" id="employment_type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                                <option value="cdi">{{ __('CDI') }}</option>
                                <option value="cdd">{{ __('CDD') }}</option>
                                <option value="temps_partiel">{{ __('Temps partiel') }}</option>
                                <option value="autre">{{ __('Autre') }}</option>
                            </select>
                            <x-input-error :messages="$errors->get('form.employment_type')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="contract_hours_week" :value="__('Heures hebdomadaires')" />
                            <x-text-input wire:model="form.contract_hours_week" id="contract_hours_week" class="mt-1 block w-full" type="number" min="1" max="60" />
                            <x-input-error :messages="$errors->get('form.contract_hours_week')" class="mt-2" />
                        </div>

                        <div class="flex items-center mt-6">
                            <label class="inline-flex items-center">
                                <input type="checkbox" wire:model="form.active" class="rounded dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-indigo-600 dark:focus:ring-offset-gray-800">
                                <span class="ms-2 text-sm text-gray-600 dark:text-gray-400">{{ __('Employé actif') }}</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <x-primary-button>{{ __('Enregistrer') }}</x-primary-button>

                    <a href="{{ $employee ? route('employees.show', $employee) : route('employees.index') }}" wire:navigate>
                        <x-secondary-button type="button">{{ __('Annuler') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
