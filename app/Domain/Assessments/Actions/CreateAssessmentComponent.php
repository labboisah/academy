<?php

namespace App\Domain\Assessments\Actions;

use App\Models\AssessmentComponent;
use App\Models\CourseOffering;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateAssessmentComponent
{
    public function execute(
        User $actor,
        CourseOffering $offering,
        string $name,
        string $componentType,
        string $weight,
        string $maximumScore,
        ?AssessmentComponent $component = null,
    ): AssessmentComponent {
        if (! $actor->hasPermissionTo('academics.structure.manage')) {
            throw new AuthorizationException;
        }

        $validated = Validator::make([
            'name' => $name,
            'component_type' => $componentType,
            'weight' => $weight,
            'maximum_score' => $maximumScore,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'component_type' => ['required', 'string', 'max:30'],
            'weight' => ['required', 'numeric', 'gt:0', 'lte:100', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'maximum_score' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ])->validate();

        return DB::transaction(function () use ($offering, $validated, $component) {
            $offering = CourseOffering::query()->lockForUpdate()->findOrFail($offering->id);
            if (AssessmentComponent::query()
                ->where('course_offering_id', $offering->id)
                ->where('name', $validated['name'])
                ->when($component, fn ($query) => $query->whereKeyNot($component->id))
                ->exists()) {
                throw ValidationException::withMessages([
                    'name' => 'An assessment component with this name already exists for the offering.',
                ]);
            }

            $existingWeight = AssessmentComponent::query()
                ->where('course_offering_id', $offering->id)
                ->where('status', 'active')
                ->when($component, fn ($query) => $query->whereKeyNot($component->id))
                ->get()
                ->reduce(
                    fn (BigDecimal $total, AssessmentComponent $component): BigDecimal => $total
                        ->plus(BigDecimal::of((string) $component->weight)),
                    BigDecimal::of('0'),
                );
            $totalWeight = $existingWeight->plus(BigDecimal::of($validated['weight']));

            if ($totalWeight->compareTo(BigDecimal::of('100')) > 0) {
                throw ValidationException::withMessages([
                    'weight' => 'Active assessment component weights cannot exceed 100%.',
                ]);
            }

            $component ??= new AssessmentComponent;
            $component->fill([
                'course_offering_id' => $offering->id,
                'name' => $validated['name'],
                'component_type' => $validated['component_type'],
                'weight' => BigDecimal::of($validated['weight'])
                    ->toScale(2, RoundingMode::Unnecessary)
                    ->__toString(),
                'maximum_score' => BigDecimal::of($validated['maximum_score'])
                    ->toScale(2, RoundingMode::Unnecessary)
                    ->__toString(),
                'status' => $component->exists ? $component->status : 'active',
            ])->save();

            return $component;
        });
    }
}
