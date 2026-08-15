<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
        {{ $rotation ? __('Modifier la rotation') : __('Nouvelle rotation') }}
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
                                </p>
                            @endif
                            <x-input-error :messages="$errors->get('form.laboratory_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="weeks_count" :value="__('Durée du cycle')" />
                            @if ($rotation)
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $form->weeks_count }} {{ __('semaine(s)') }}
                                    <span class="block text-xs">{{ __("La durée d'un cycle ne peut plus être modifiée une fois créé. Clôturez cette rotation et créez-en une nouvelle pour changer sa durée.") }}</span>
                                </p>
                            @else
                                <select wire:model="form.weeks_count" id="weeks_count" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                                    <option value="">{{ __('Sélectionner...') }}</option>
                                    @foreach (\App\Models\Rotation::WEEKS_COUNTS as $count)
                                        <option value="{{ $count }}">{{ $count }} {{ __('semaine(s)') }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <x-input-error :messages="$errors->get('form.weeks_count')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="start_date" :value="__('Date de début du cycle')" />
                            <x-text-input wire:model="form.start_date" id="start_date" class="mt-1 block w-full" type="date" />
                            <x-input-error :messages="$errors->get('form.start_date')" class="mt-2" />
                        </div>

                        <div class="flex items-center mt-6">
                            <label class="inline-flex items-center">
                                <input type="checkbox" wire:model="form.active" class="rounded dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-indigo-600 dark:focus:ring-offset-gray-800">
                                <span class="ms-2 text-sm text-gray-600 dark:text-gray-400">{{ __('Rotation active') }}</span>
                            </label>
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="description" :value="__('Description')" />
                            <textarea wire:model="form.description" id="description" rows="3" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm"></textarea>
                            <x-input-error :messages="$errors->get('form.description')" class="mt-2" />
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <x-primary-button>{{ __('Enregistrer') }}</x-primary-button>

                    <a href="{{ $rotation ? route('rotations.show', $rotation) : route('rotations.index') }}" wire:navigate>
                        <x-secondary-button type="button">{{ __('Annuler') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
