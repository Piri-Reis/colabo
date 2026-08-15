<div>
    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Affectations') }}</h3>

    @can('update', $schedule)
        @if ($editing_assignment_id !== null)
            <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-4 mb-6 p-4 bg-gray-50 dark:bg-gray-900 rounded-lg">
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
                            @foreach ($schedules as $positionSchedule)
                                <option value="{{ $positionSchedule->id }}">{{ \App\Livewire\Forms\LaboratoryForm::DAY_LABELS[$positionSchedule->day_of_week] }} — {{ $positionSchedule->start_time->format('H:i') }}–{{ $positionSchedule->end_time->format('H:i') }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('position_schedule_id')" class="mt-2" />
                    </div>
                @endunless

                <div class="flex items-end gap-3">
                    <x-primary-button>{{ __('Enregistrer') }}</x-primary-button>
                    <x-secondary-button type="button" wire:click="cancelEdit">{{ __('Annuler') }}</x-secondary-button>
                </div>
            </form>
        @endif
    @endcan

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Date') }}</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Employé') }}</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Poste / Créneau') }}</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Statut') }}</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($assignments as $assignment)
                    <tr wire:key="assignment-{{ $assignment->id }}">
                        <td class="px-4 py-2 whitespace-nowrap text-gray-500 dark:text-gray-400">{{ $assignment->date->format('d/m/Y') }}</td>
                        <td class="px-4 py-2 whitespace-nowrap text-gray-900 dark:text-gray-100">{{ $assignment->employee->fullName() }}</td>
                        <td class="px-4 py-2 whitespace-nowrap text-gray-500 dark:text-gray-400">
                            @if ($assignment->is_rest_day)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">{{ __('Repos') }}</span>
                            @elseif ($assignment->position)
                                {{ $assignment->position->name }} @if ($assignment->start_time && $assignment->end_time)({{ $assignment->start_time->format('H:i') }}–{{ $assignment->end_time->format('H:i') }})@endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap">
                            <x-assignment-status-badge :status="$assignment->status" :reason="$assignment->uncovered_reason" />
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap text-right">
                            @can('update', $schedule)
                                <button type="button" wire:click="edit({{ $assignment->id }})" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                    {{ __('Modifier') }}
                                </button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-4 text-center text-gray-500 dark:text-gray-400">
                            {{ __('Aucune affectation pour ce planning.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
