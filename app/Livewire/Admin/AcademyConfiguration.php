<?php

namespace App\Livewire\Admin;

use App\Domain\Academics\Actions\SaveGradingScale;
use App\Domain\Identity\Actions\RecordActivity;
use App\Models\AcademicSession;
use App\Models\AcademyProfile;
use App\Models\Classroom;
use App\Models\Department;
use App\Models\GradingScale;
use App\Models\PaymentSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AcademyConfiguration extends Component
{
    public array $profile = [];

    public array $session = [];

    public array $department = [];

    public array $classroom = [];

    public array $gradingScale = [];

    public array $gradingItems = [];

    public array $paymentSettings = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);

        $profile = AcademyProfile::query()->first();
        $this->profile = $profile ? $profile->toArray() : [
            'name' => config('academy.name'),
            'short_name' => null,
            'email' => null,
            'phone' => null,
            'address' => null,
            'timezone' => config('academy.timezone'),
            'locale' => 'en',
            'currency' => config('academy.currency'),
        ];
        $this->session = [
            'name' => '',
            'code' => '',
            'starts_on' => '',
            'ends_on' => '',
            'is_current' => false,
            'status' => 'active',
        ];
        $this->department = ['name' => '', 'code' => '', 'is_active' => true];
        $this->classroom = ['name' => '', 'code' => '', 'capacity' => null, 'location' => '', 'status' => 'active'];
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
        $settings = PaymentSetting::query()->first();
        $this->paymentSettings = $settings ? $settings->toArray() : [
            'gateway_charge_percentage' => '2.00',
            'gateway_vat_percentage' => '7.50',
            'academy_profit_percentage' => '20.00',
            'academy_vat_percentage' => '7.50',
        ];
    }

    public function saveProfile(RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
        $data = $this->validate([
            'profile.name' => ['required', 'string', 'max:255'],
            'profile.short_name' => ['nullable', 'string', 'max:100'],
            'profile.email' => ['nullable', 'email', 'max:255'],
            'profile.phone' => ['nullable', 'string', 'max:30'],
            'profile.address' => ['nullable', 'string', 'max:1000'],
            'profile.timezone' => ['required', 'timezone:all'],
            'profile.locale' => ['required', 'string', 'size:2'],
            'profile.currency' => ['required', 'string', 'size:3'],
        ])['profile'];

        $profile = AcademyProfile::query()->first() ?? new AcademyProfile;
        $profile->fill($data)->save();
        $activity->execute(auth()->user(), 'academy_profile.updated', $profile);
        session()->flash('status', 'Academy profile saved.');
    }

    public function saveSession(RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
        $data = $this->validate([
            'session.name' => ['required', 'string', 'max:100'],
            'session.code' => ['required', 'string', 'max:30', 'unique:academic_sessions,code'],
            'session.starts_on' => ['required', 'date'],
            'session.ends_on' => ['required', 'date', 'after:session.starts_on'],
            'session.is_current' => ['boolean'],
            'session.status' => ['required', Rule::in(['draft', 'active', 'archived'])],
        ])['session'];

        DB::transaction(function () use ($data, $activity) {
            if ($data['is_current']) {
                AcademicSession::query()->update(['is_current' => false]);
            }
            $session = AcademicSession::query()->create($data);
            $activity->execute(auth()->user(), 'academic_session.created', $session);
        });
        $this->reset('session');
        session()->flash('status', 'Academic session created.');
    }

    public function archiveSession(int $id, RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
        $session = AcademicSession::query()->findOrFail($id);
        $session->update(['status' => 'archived', 'is_current' => false]);
        $activity->execute(auth()->user(), 'academic_session.archived', $session);
        session()->flash('status', 'Academic session archived.');
    }

    public function saveDepartment(RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
        $data = $this->validate([
            'department.name' => ['required', 'string', 'max:255'],
            'department.code' => ['required', 'string', 'max:30', 'unique:departments,code'],
            'department.is_active' => ['boolean'],
        ])['department'];
        $department = Department::query()->create($data);
        $activity->execute(auth()->user(), 'department.created', $department);
        $this->reset('department');
        session()->flash('status', 'Department created.');
    }

    public function archiveDepartment(int $id, RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
        $department = Department::query()->findOrFail($id);
        $department->update(['is_active' => false]);
        $activity->execute(auth()->user(), 'department.archived', $department);
        session()->flash('status', 'Department archived.');
    }

    public function saveClassroom(RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
        $data = $this->validate([
            'classroom.name' => ['required', 'string', 'max:255'],
            'classroom.code' => ['required', 'string', 'max:30', 'unique:classrooms,code'],
            'classroom.capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'classroom.location' => ['nullable', 'string', 'max:255'],
            'classroom.status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
        ])['classroom'];
        $classroom = Classroom::query()->create($data);
        $activity->execute(auth()->user(), 'classroom.created', $classroom);
        $this->reset('classroom');
        session()->flash('status', 'Classroom created.');
    }

    public function archiveClassroom(int $id, RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
        $classroom = Classroom::query()->findOrFail($id);
        $classroom->update(['status' => 'archived']);
        $activity->execute(auth()->user(), 'classroom.archived', $classroom);
        session()->flash('status', 'Classroom archived.');
    }

    public function saveGradingScale(SaveGradingScale $service, RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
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

    public function savePaymentSettings(RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);
        $data = $this->validate([
            'paymentSettings.gateway_charge_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'paymentSettings.gateway_vat_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'paymentSettings.academy_profit_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'paymentSettings.academy_vat_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ])['paymentSettings'];

        $settings = PaymentSetting::query()->first() ?? new PaymentSetting;
        $settings->fill($data)->save();
        $activity->execute(auth()->user(), 'payment_settings.updated', $settings);
        session()->flash('status', 'Payment charge settings saved.');
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);

        return view('livewire.admin.academy-configuration', [
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'departments' => Department::query()->orderBy('name')->get(),
            'classrooms' => Classroom::query()->orderBy('name')->get(),
            'gradingScales' => GradingScale::query()->with('items')->orderBy('name')->get(),
        ]);
    }
}
