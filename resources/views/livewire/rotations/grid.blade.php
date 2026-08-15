<div>
    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Modèle du cycle') }}</h3>

    @can('update', $rotation)
        <form wire:submit="setAssignment" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
            <div>
                <x-input-label for="employee_id" :value="__('Employé')" />
                <select wire:model="employee_id" id="employee_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    <option value="">{{ __('Sélectionner...') }}</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->fullName() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('employee_id')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="rotation_week_id" :value="__('Semaine')" />
                <select wire:model="rotation_week_id" id="rotation_week_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    <option value="">{{ __('Sélectionner...') }}</option>
                    @foreach ($weeks as $week)
                        <option value="{{ $week->id }}">{{ __('Semaine') }} {{ $week->week_number }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('rotation_week_id')" class="mt-2" />
            </div>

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

            <div class="flex items-center mt-6">
                <label class="inline-flex items-center">
                    <input type="checkbox" wire:model.live="is_rest_day" class="rounded dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-indigo-600 dark:focus:ring-offset-gray-800">
                    <span class="ms-2 text-sm text-gray-600 dark:text-gray-400">{{ __('Jour de repos') }}</span>
                </label>
            </div>

            @unless ($is_rest_day)
                <div>
                    <x-input-label for="position_id" :value="__('Poste')" />
                    <select wire:model.live="position_id" id="position_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                        <option value="">{{ __('Sélectionner...') }}</option>
                        @foreach ($positions as $position)
                            <option value="{{ $position->id }}">{{ $position->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('position_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="position_schedule_id" :value="__('Créneau')" />
                    <select wire:model="position_schedule_id" id="position_schedule_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                        <option value="">{{ __('Sélectionner...') }}</option>
                        @foreach ($schedules as $schedule)
                            <option value="{{ $schedule->id }}">{{ \App\Livewire\Forms\LaboratoryForm::DAY_LABELS[$schedule->day_of_week] }} — {{ $schedule->start_time->format('H:i') }}–{{ $schedule->end_time->format('H:i') }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('position_schedule_id')" class="mt-2" />
                </div>
            @endunless

            <div class="sm:col-span-3 lg:col-span-6">
                <x-primary-button>{{ __('Enregistrer la case') }}</x-primary-button>
            </div>
        </form>
    @endcan

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Employé') }}</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Semaine') }}</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Jour') }}</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Poste / Créneau') }}</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($assignments as $assignment)
                    <tr wire:key="assignment-{{ $assignment->id }}">
                        <td class="px-4 py-2 whitespace-nowrap text-gray-900 dark:text-gray-100">{{ $assignment->employee->fullName() }}</td>
                        <td class="px-4 py-2 whitespace-nowrap text-gray-500 dark:text-gray-400">{{ __('Semaine') }} {{ $assignment->rotationWeek->week_number }}</td>
                        <td class="px-4 py-2 whitespace-nowrap text-gray-500 dark:text-gray-400">{{ \App\Livewire\Forms\LaboratoryForm::DAY_LABELS[$assignment->day_of_week] }}</td>
                        <td class="px-4 py-2 whitespace-nowrap text-gray-500 dark:text-gray-400">
                            @if ($assignment->is_rest_day)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">{{ __('Repos') }}</span>
                            @else
                                {{ $assignment->position->name }} ({{ $assignment->positionSchedule->start_time->format('H:i') }}–{{ $assignment->positionSchedule->end_time->format('H:i') }})
                            @endif
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap text-right">
                            @can('update', $rotation)
                                <button type="button" wire:click="removeAssignment({{ $assignment->id }})" wire:confirm="{{ __('Supprimer cette case ?') }}" class="text-red-600 dark:text-red-400 hover:underline">
                                    {{ __('Supprimer') }}
                                </button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-4 text-center text-gray-500 dark:text-gray-400">
                            {{ __('Aucune case définie pour ce cycle.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
