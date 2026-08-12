<div>
    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Compétences') }}</h3>

    @can('update', $employee)
        <form wire:submit="addSkill" class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
            <div>
                <x-input-label for="skill_id" :value="__('Compétence')" />
                <select wire:model="skill_id" id="skill_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    <option value="">{{ __('Sélectionner...') }}</option>
                    @foreach ($availableSkills as $skill)
                        <option value="{{ $skill->id }}">{{ $skill->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('skill_id')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="level" :value="__('Niveau')" />
                <x-text-input wire:model="level" id="level" class="mt-1 block w-full" type="number" min="1" />
                <x-input-error :messages="$errors->get('level')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="valid_from" :value="__('Valide à partir de')" />
                <x-text-input wire:model="valid_from" id="valid_from" class="mt-1 block w-full" type="date" />
                <x-input-error :messages="$errors->get('valid_from')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="valid_until" :value="__(\"Valide jusqu'au\")" />
                <x-text-input wire:model="valid_until" id="valid_until" class="mt-1 block w-full" type="date" />
                <x-input-error :messages="$errors->get('valid_until')" class="mt-2" />
            </div>

            <div class="sm:col-span-4">
                <x-primary-button>{{ __('Ajouter la compétence') }}</x-primary-button>
            </div>
        </form>
    @endcan

    <ul class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
        @forelse ($attachedSkills as $skill)
            <li class="py-2 flex items-center justify-between" wire:key="attached-skill-{{ $skill->id }}">
                <div>
                    <span class="text-gray-900 dark:text-gray-100">{{ $skill->name }}</span>
                    @if ($skill->pivot->level)
                        <span class="text-gray-500 dark:text-gray-400">— {{ __('niveau') }} {{ $skill->pivot->level }}</span>
                    @endif
                    @if ($skill->pivot->valid_from || $skill->pivot->valid_until)
                        <span class="text-gray-500 dark:text-gray-400">
                            ({{ $skill->pivot->valid_from?->format('d/m/Y') ?? '—' }} → {{ $skill->pivot->valid_until?->format('d/m/Y') ?? '—' }})
                        </span>
                    @endif
                </div>

                @can('update', $employee)
                    <button type="button" wire:click="removeSkill({{ $skill->id }})" wire:confirm="{{ __('Retirer cette compétence ?') }}" class="text-red-600 dark:text-red-400 hover:underline">
                        {{ __('Retirer') }}
                    </button>
                @endcan
            </li>
        @empty
            <li class="py-2 text-gray-500 dark:text-gray-400">{{ __('Aucune compétence renseignée.') }}</li>
        @endforelse
    </ul>
</div>
