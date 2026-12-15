<?php

namespace App\Livewire\Admin;

use App\Domain\Academics\Actions\SaveGradingScale;
use App\Domain\Identity\Actions\RecordActivity;
use Illuminate\Validation\Rule;
use Livewire\Component;

class GradeScaleConfiguration extends Component
{
    public array $gradingScale = [];

    public array $gradingItems = [];

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->gradingScale = [
            'name' => '',
            'code' => '',
            'minimum_score' => '0.00',
            'maximum_score' => '100.00',
            'status' => 'active',
        ];
        $this->gradingItems = [
            ['grade' => 'A', 'minimum_score' => '70.00', 'maximum_score' => '100.00', 'remark' => 'Excellent'],
            ['grade' => 'B', 'minimum_score' => '60.00', 'maximum_score' => '69.99', 'remark' => 'Very good'],
            ['grade' => 'C', 'minimum_score' => '50.00', 'maximum_score' => '59.99', 'remark' => 'Good'],
            ['grade' => 'D', 'minimum_score' => '45.00', 'maximum_score' => '49.99', 'remark' => 'Pass'],
            ['grade' => 'F', 'minimum_score' => '0.00', 'maximum_score' => '44.99', 'remark' => 'Fail'],
        ];
    }

    public function saveGradingScale(SaveGradingScale $service, RecordActivity $activity): void
    {
        $this->authorizeAccess();
        $scaleData = $this->validate([
            'gradingScale.name' => ['required', 'string', 'max:255'],
            'gradingScale.code' => ['required', 'string', 'max:30', 'unique:grading_scales,code'],
            'gradingScale.minimum_score' => ['required', 'numeric', 'between:0,100'],
            'gradingScale.maximum_score' => ['required', 'numeric', 'between:0,100'],
            'gradingScale.status' => ['required', Rule::in(['active', 'archived'])],
        ])['gradingScale'];

        $this->validate([
            'gradingItems.*.grade' => ['required', 'string', 'max:20'],
            'gradingItems.*.minimum_score' => ['required', 'numeric', 'between:0,100'],
            'gradingItems.*.maximum_score' => ['required', 'numeric', 'between:0,100'],
            'gradingItems.*.remark' => ['nullable', 'string', 'max:255'],
        ]);

        $scale = $service->execute($scaleData, $this->gradingItems);
        $activity->execute(auth()->user(), 'grading_scale.created', $scale);
        session()->flash('status', 'Grading scale saved.');
    }

    public function render()
    {
        $this->authorizeAccess();

        return view('livewire.admin.grade-scale-configuration');
    }

    private function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
    }
}
