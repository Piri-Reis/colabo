<div>
    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ __('Compte utilisateur') }}</h3>

    @if ($employee->user)
        <div class="flex items-center justify-between text-sm">
            <div>
                <p class="text-gray-900 dark:text-gray-100">{{ $employee->user->name }} ({{ $employee->user->email }})</p>
                <p class="text-gray-500 dark:text-gray-400">{{ __('Rôle') }} : {{ $employee->user->role?->name ?? __('aucun') }}</p>
            </div>

            <button type="button" wire:click="unlink" wire:confirm="{{ __('Confirmer la déliaison de ce compte utilisateur ? Le rôle du compte ne sera pas modifié.') }}" class="text-red-600 dark:text-red-400 hover:underline">
                {{ __('Délier le compte') }}
            </button>
        </div>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
            {{ __("Aucun compte utilisateur n'est lié à cet employé. La création d'un employé ne crée jamais de compte automatiquement.") }}
        </p>

        <form wire:submit="link" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <x-input-label for="user_id" :value="__('Compte utilisateur')" />
                <select wire:model="user_id" id="user_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    <option value="">{{ __('Sélectionner...') }}</option>
                    @foreach ($availableUsers as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="role_id" :value="__('Rôle')" />
                <select wire:model="role_id" id="role_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    <option value="">{{ __('Sélectionner...') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('role_id')" class="mt-2" />
            </div>

            <div class="flex items-end">
                <x-primary-button>{{ __('Lier le compte') }}</x-primary-button>
            </div>
        </form>
    @endif
</div>
