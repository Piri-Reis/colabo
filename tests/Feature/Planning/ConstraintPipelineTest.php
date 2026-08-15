<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Services\Planning\ConstraintPipeline;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;
use App\Services\PositionService;
use Illuminate\Support\Carbon;

function pipelineContext(): GenerationContext
{
    return new GenerationContext(
        employee: Employee::factory()->make(),
        date: Carbon::parse('2026-09-01'),
        laboratory: Laboratory::factory()->make(),
        position: null,
        positionSchedule: null,
        settings: null,
        isRestDay: false,
        dayClosureReason: null,
        priorAssignments: collect(),
    );
}

function pipelinePassingConstraint(): GenerationConstraint
{
    return new class implements GenerationConstraint
    {
        public function check(GenerationContext $context): ?ConstraintViolation
        {
            return null;
        }
    };
}

function pipelineFailingConstraint(string $reason): GenerationConstraint
{
    return new class($reason) implements GenerationConstraint
    {
        public function __construct(private readonly string $reason) {}

        public function check(GenerationContext $context): ?ConstraintViolation
        {
            return new ConstraintViolation($this->reason, "échec: {$this->reason}");
        }
    };
}

it('returns null when every constraint passes', function () {
    $pipeline = new ConstraintPipeline([
        pipelinePassingConstraint(),
        pipelinePassingConstraint(),
    ]);

    expect($pipeline->run(pipelineContext()))->toBeNull();
});

it('stops at the first violation and never evaluates later constraints', function () {
    $evaluatedSecond = false;

    $trackingConstraint = new class(function () use (&$evaluatedSecond) {
        $evaluatedSecond = true;
    }) implements GenerationConstraint
    {
        public function __construct(private readonly Closure $onEvaluated) {}

        public function check(GenerationContext $context): ?ConstraintViolation
        {
            ($this->onEvaluated)();

            return null;
        }
    };

    $pipeline = new ConstraintPipeline([
        pipelineFailingConstraint('laboratoire_ferme'),
        $trackingConstraint,
    ]);

    $violation = $pipeline->run(pipelineContext());

    expect($violation)->not->toBeNull()
        ->and($violation->reason)->toBe('laboratoire_ferme')
        ->and($evaluatedSecond)->toBeFalse();
});

it('builds the default pipeline in RULES.md §2 order via reflection of class names', function () {
    $pipeline = ConstraintPipeline::default(app(PositionService::class));

    $property = new ReflectionProperty($pipeline, 'constraints');
    $property->setAccessible(true);
    $classes = array_map(fn ($c) => (new ReflectionClass($c))->getShortName(), $property->getValue($pipeline));

    expect($classes)->toBe([
        'ClosureConstraint',
        'HolidayConstraint',
        'AbsenceConstraint',
        'AvailabilityConstraint',
        'OverlapConstraint',
        'MinimumRestConstraint',
        'MaxWorkTimeConstraint',
        'ProfileConstraint',
        'SkillConstraint',
        'MinimumStaffingConstraint',
    ]);
});
