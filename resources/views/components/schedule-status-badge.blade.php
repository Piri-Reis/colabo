@props(['status'])

@php
    $labels = [
        \App\Models\Schedule::STATUS_BROUILLON => __('Brouillon'),
        \App\Models\Schedule::STATUS_PREVISIONNEL => __('Prévisionnel'),
        \App\Models\Schedule::STATUS_MODIFIE => __('Modifié'),
        \App\Models\Schedule::STATUS_VALIDE => __('Validé'),
        \App\Models\Schedule::STATUS_VERROUILLE => __('Verrouillé'),
    ];

    $colors = [
        \App\Models\Schedule::STATUS_BROUILLON => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
        \App\Models\Schedule::STATUS_PREVISIONNEL => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
        \App\Models\Schedule::STATUS_MODIFIE => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
        \App\Models\Schedule::STATUS_VALIDE => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
        \App\Models\Schedule::STATUS_VERROUILLE => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium '.($colors[$status] ?? $colors[\App\Models\Schedule::STATUS_BROUILLON])]) }}>
    {{ $labels[$status] ?? $status }}
</span>
