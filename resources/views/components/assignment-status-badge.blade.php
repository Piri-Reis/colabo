@props(['status', 'reason' => null])

@php
    $labels = [
        \App\Models\ScheduleAssignment::STATUS_PREVU => __('Prévu'),
        \App\Models\ScheduleAssignment::STATUS_CONFIRME => __('Confirmé'),
        \App\Models\ScheduleAssignment::STATUS_ABSENT => __('Absent'),
        \App\Models\ScheduleAssignment::STATUS_REMPLACEMENT => __('Remplacement'),
        \App\Models\ScheduleAssignment::STATUS_NON_COUVERT => '?',
    ];

    $colors = [
        \App\Models\ScheduleAssignment::STATUS_PREVU => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
        \App\Models\ScheduleAssignment::STATUS_CONFIRME => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
        \App\Models\ScheduleAssignment::STATUS_ABSENT => 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
        \App\Models\ScheduleAssignment::STATUS_REMPLACEMENT => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
        \App\Models\ScheduleAssignment::STATUS_NON_COUVERT => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
    ];

    $reasonLabels = [
        \App\Models\ScheduleAssignment::REASON_LABORATOIRE_FERME => __('Laboratoire fermé'),
        \App\Models\ScheduleAssignment::REASON_JOUR_FERIE => __('Jour férié'),
        \App\Models\ScheduleAssignment::REASON_ABSENCE => __('Employé absent'),
        \App\Models\ScheduleAssignment::REASON_INDISPONIBILITE => __('Employé indisponible'),
        \App\Models\ScheduleAssignment::REASON_CHEVAUCHEMENT => __("Chevauchement d'horaires"),
        \App\Models\ScheduleAssignment::REASON_REPOS_MINIMUM => __('Repos minimum non respecté'),
        \App\Models\ScheduleAssignment::REASON_TEMPS_TRAVAIL_MAX => __('Dépassement du temps de travail'),
        \App\Models\ScheduleAssignment::REASON_PROFIL_INCOMPATIBLE => __('Profil incompatible'),
        \App\Models\ScheduleAssignment::REASON_COMPETENCE_MANQUANTE => __('Compétence manquante'),
        \App\Models\ScheduleAssignment::REASON_EFFECTIF_MINIMUM => __('Effectif minimum non atteint'),
    ];
@endphp

<span
    {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium '.($colors[$status] ?? $colors[\App\Models\ScheduleAssignment::STATUS_NON_COUVERT])]) }}
    @if ($reason) title="{{ $reasonLabels[$reason] ?? $reason }}" @endif
>
    {{ $labels[$status] ?? $status }}
</span>
