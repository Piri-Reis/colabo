<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
        {{ __('Congés et absences') }}
    </h2>
</x-slot>

<div>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    @if ($isAdministrateur)
                        <div>
                            <x-input-label for="laboratoryFilter" :value="__('Laboratoire')" />
                            <select wire:model.live="laboratoryFilter" id="laboratoryFilter" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                                <option value="">{{ __('Tous') }}</option>
                                @foreach ($laboratories as $laboratory)
                                    <option value="{{ $laboratory->id }}">{{ $laboratory->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <x-input-label for="employeeFilter" :value="__('Employé')" />
                        <select wire:model.live="employeeFilter" id="employeeFilter" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                        <option value="">{{ __('Tous') }}</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->fullName() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="typeFilter" :value="__('Type')" />
                        <select wire:model.live="typeFilter" id="typeFilter" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            <option value="">{{ __('Tous') }}</option>
                            @foreach (\App\Models\Absence::TYPES as $absenceType)
                                <option value="{{ $absenceType }}">{{ $absenceType }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="statusFilter" :value="__('Statut')" />
                        <select wire:model.live="statusFilter" id="statusFilter" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            <option value="">{{ __('Tous') }}</option>
                            @foreach (\App\Models\Absence::STATUSES as $absenceStatus)
                                <option value="{{ $absenceStatus }}">{{ $absenceStatus }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="periodFrom" :value="__('Période du')" />
                        <x-text-input wire:model.live="periodFrom" id="periodFrom" class="mt-1 block w-full" type="date" />
                    </div>

                    <div>
                        <x-input-label for="periodTo" :value="__('au')" />
                        <x-text-input wire:model.live="periodTo" id="periodTo" class="mt-1 block w-full" type="date" />
                    </div>
                </div>
            </div>

            @can('create', \App\Models\Absence::class)
                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Nouveau congé / absence') }}</h3>

                    <form wire:submit="addAbsence" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-4">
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

                        <div class="sm:col-span-3 lg:col-span-5">
                            <x-primary-button>{{ __('Ajouter') }}</x-primary-button>
                        </div>
                    </form>
                </div>
            @endcan

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Employé') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Type') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Début') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Fin') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Statut') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($absences as $absence)
                                <tr wire:key="absence-{{ $absence->id }}">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100">
                                        <a href="{{ route('employees.show', $absence->employee) }}" class="hover:underline" wire:navigate>{{ $absence->employee->fullName() }}</a>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{{ $absence->type }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{{ $absence->start_datetime->format('d/m/Y H:i') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{{ $absence->end_datetime->format('d/m/Y H:i') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        @if ($absence->status === \App\Models\Absence::STATUS_VALIDE)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">{{ $absence->status }}</span>
                                        @elseif ($absence->status === \App\Models\Absence::STATUS_ANNULE)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">{{ $absence->status }}</span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">{{ $absence->status }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                        @can('update', $absence)
                                            @if ($absence->status !== \App\Models\Absence::STATUS_ANNULE)
                                                <button type="button" wire:click="cancelAbsence({{ $absence->id }})" wire:confirm="{{ __('Annuler ce congé ?') }}" class="text-red-600 dark:text-red-400 hover:underline">
                                                    {{ __('Annuler') }}
                                                </button>
                                            @endif
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                        {{ __('Aucun congé ou absence.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4">
                    {{ $absences->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
