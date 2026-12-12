<?php

namespace App\Domain\Assessments\Actions;

use Brick\Math\BigDecimal;
use Illuminate\Validation\ValidationException;

class ValidateAssessmentWeights
{
    public function execute(array $components): void
    {
        $weight = BigDecimal::of('0');
        foreach ($components as $component) {
            $value = BigDecimal::of((string) $component['weight']);
            if ($value->isNegative()) {
                throw ValidationException::withMessages(['weight' => 'Assessment weights cannot be negative.']);
            }
            $weight = $weight->plus($value);
        }

        if (! $weight->isEqualTo(BigDecimal::of('100'))) {
            throw ValidationException::withMessages([
                'weight' => 'Assessment component weights must total exactly 100%.',
            ]);
        }
    }
}
