<div>
    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Rotation') }}</h3>

    <ul class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
        @forelse ($assignments as $assignment)
            <li class="py-2" wire:key="rotation-assignment-{{ $assignment->id }}">
                <span class="text-gray-900 dark:text-gray-100">{{ $assignment->rotationWeek->rotation->name }}</span>
                <span class="text-gray-500 dark:text-gray-400">
                    — {{ __('Semaine') }} {{ $assignment->rotationWeek->week_number }}, {{ \App\Livewire\Forms\LaboratoryForm::DAY_LABELS[$assignment->day_of_week] }} :
                </span>
                @if ($assignment->is_rest_day)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">{{ __('Repos') }}</span>
                @else
                    <span class="text-gray-900 dark:text-gray-100">
                        {{ $assignment->position->name }} ({{ $assignment->positionSchedule->start_time->format('H:i') }}–{{ $assignment->positionSchedule->end_time->format('H:i') }})
                    </span>
                @endif
            </li>
        @empty
            <li class="py-2 text-gray-500 dark:text-gray-400">{{ __('Aucune rotation active pour cet employé.') }}</li>
        @endforelse
    </ul>
</div>
