<?php

namespace App\Domain\Academics\Actions;

use App\Models\GradingScale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveGradingScale
{
    public function execute(array $scaleData, array $items): GradingScale
    {
        $minimum = (float) $scaleData['minimum_score'];
        $maximum = (float) $scaleData['maximum_score'];

        if ($minimum < 0 || $maximum > 100 || $minimum >= $maximum) {
            throw ValidationException::withMessages([
                'minimum_score' => 'The scale must be within 0 to 100 and have a valid range.',
            ]);
        }

        $normalised = [];
        foreach ($items as $index => $item) {
            $itemMinimum = (float) $item['minimum_score'];
            $itemMaximum = (float) $item['maximum_score'];

            if ($itemMinimum < $minimum || $itemMaximum > $maximum || $itemMinimum >= $itemMaximum) {
                throw ValidationException::withMessages([
                    'grading_items' => "Grading band {$index} is outside the scale or is invalid.",
                ]);
            }

            $normalised[] = [
                'grade' => trim($item['grade']),
                'minimum_score' => number_format($itemMinimum, 2, '.', ''),
                'maximum_score' => number_format($itemMaximum, 2, '.', ''),
                'remark' => $item['remark'] ?: null,
                'sort_order' => $index + 1,
            ];
        }

        if ($normalised === []) {
            throw ValidationException::withMessages([
                'grading_items' => 'At least one grading band is required.',
            ]);
        }

        usort($normalised, fn (array $a, array $b) => (float) $a['minimum_score'] <=> (float) $b['minimum_score']);

        foreach ($normalised as $index => $item) {
            if ($index === 0) {
                continue;
            }

            $previous = $normalised[$index - 1];
            if ((float) $item['minimum_score'] <= (float) $previous['maximum_score']) {
                throw ValidationException::withMessages([
                    'grading_items' => 'Grading bands must not overlap.',
                ]);
            }
        }

        $coveredMinimum = (float) $normalised[0]['minimum_score'] ?? null;
        $coveredMaximum = 0;
        $cursor = $minimum;
        foreach ($normalised as $item) {
            $itemMinimum = (float) $item['minimum_score'];
            $itemMaximum = (float) $item['maximum_score'];
            if ($itemMinimum > $cursor + 0.01) {
                throw ValidationException::withMessages([
                    'grading_items' => 'Grading bands must cover the entire configured range without gaps.',
                ]);
            }
            $cursor = max($cursor, $itemMaximum);
            $coveredMaximum = $itemMaximum;
        }

        if ($coveredMinimum !== $minimum || $cursor !== $maximum) {
            throw ValidationException::withMessages([
                'grading_items' => 'Grading bands must cover the entire configured range without gaps.',
            ]);
        }

        return DB::transaction(function () use ($scaleData, $normalised) {
            $scale = isset($scaleData['id'])
                ? GradingScale::query()->findOrFail($scaleData['id'])
                : new GradingScale;

            $scale->fill([
                'name' => $scaleData['name'],
                'code' => $scaleData['code'],
                'minimum_score' => $scaleData['minimum_score'],
                'maximum_score' => $scaleData['maximum_score'],
                'status' => $scaleData['status'] ?? 'active',
            ]);
            $scale->save();
            $scale->items()->delete();
            $scale->items()->createMany($normalised);

            return $scale;
        });
    }
}
