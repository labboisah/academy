<?php

namespace App\Livewire\Admin;

use App\Domain\Academics\Actions\CreateCourseOffering;
use App\Domain\Academics\Actions\CreateCourseSchedule;
use App\Domain\Assessments\Actions\CreateAssessmentComponent;
use App\Domain\Identity\Actions\RecordActivity;
use App\Models\AcademicBatch;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\CourseOffering;
use App\Models\ProgrammeCourse;
use App\Models\StudentEnrolment;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AcademicsManager extends Component
{
    public array $course = [];

    public array $batch = [];

    public array $offering = [];

    public array $schedule = [];

    public array $mapping = [];

    public array $assessmentComponent = [];

    public array $module = [];

    public ?int $moduleId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        $this->course = ['name' => '', 'code' => '', 'description' => ''];
        $this->batch = ['admission_programme_id' => '', 'academic_session_id' => '', 'name' => '', 'code' => '', 'capacity' => null];
        $this->offering = ['course_id' => '', 'academic_batch_id' => '', 'instructor_id' => '', 'delivery_mode' => 'physical', 'starts_on' => '', 'ends_on' => ''];
        $this->schedule = ['course_offering_id' => '', 'classroom_id' => '', 'day_of_week' => '', 'starts_at' => '', 'ends_at' => '', 'meeting_url' => ''];
        $this->mapping = ['admission_programme_id' => '', 'course_id' => '', 'sequence' => 1, 'is_mandatory' => true];
        $this->assessmentComponent = [
            'course_offering_id' => '',
            'name' => '',
            'component_type' => '',
            'weight' => '',
            'maximum_score' => '100',
        ];
        $this->module = [
            'course_id' => '',
            'title' => '',
            'description' => '',
            'sort_order' => 1,
            'tuition_fee' => '',
            'status' => 'active',
        ];
    }

    public function saveCourse(RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        $data = $this->validate([
            'course.name' => ['required', 'string', 'max:255'],
            'course.code' => ['required', 'string', 'max:30', 'unique:courses,code'],
            'course.description' => ['nullable', 'string', 'max:2000'],
        ])['course'];
        $course = Course::query()->create($data);
        $activity->execute(auth()->user(), 'course.created', $course);
        $this->reset('course');
        session()->flash('status', 'Course created.');
    }

    public function saveMapping(RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        $data = $this->validate([
            'mapping.admission_programme_id' => ['required', 'integer', 'exists:admission_programmes,id'],
            'mapping.course_id' => ['required', 'integer', 'exists:courses,id'],
            'mapping.sequence' => ['required', 'integer', 'min:1', 'max:999'],
            'mapping.is_mandatory' => ['boolean'],
        ])['mapping'];
        $mapping = ProgrammeCourse::query()->updateOrCreate(
            ['admission_programme_id' => $data['admission_programme_id'], 'course_id' => $data['course_id']],
            $data,
        );
        $activity->execute(auth()->user(), 'programme_course.mapped', $mapping);
        session()->flash('status', 'Programme-course mapping saved.');
    }

    public function editModule(int $moduleId): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        $module = CourseModule::query()->findOrFail($moduleId);
        $this->moduleId = $module->id;
        $this->module = $module->only([
            'course_id', 'title', 'description', 'sort_order', 'tuition_fee', 'status',
        ]);
    }

    public function saveModule(RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        $data = $this->validate([
            'module.course_id' => ['required', 'integer', 'exists:courses,id'],
            'module.title' => ['required', 'string', 'max:255'],
            'module.description' => ['nullable', 'string', 'max:2000'],
            'module.sort_order' => [
                'required',
                'integer',
                'min:1',
                'max:999',
                Rule::unique('course_modules', 'sort_order')
                    ->where(fn ($query) => $query->where('course_id', $this->module['course_id']))
                    ->ignore($this->moduleId),
            ],
            'module.tuition_fee' => ['required', 'numeric', 'min:0', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'module.status' => ['required', Rule::in(['active', 'draft', 'archived'])],
        ])['module'];

        if ($this->moduleId) {
            $courseModule = CourseModule::query()->findOrFail($this->moduleId);
            $courseModule->update($data);
        } else {
            $courseModule = CourseModule::query()->create($data);
        }

        $activity->execute(auth()->user(), 'course_module.saved', $courseModule);
        $this->reset('moduleId');
        $this->module = [
            'course_id' => '',
            'title' => '',
            'description' => '',
            'sort_order' => 1,
            'tuition_fee' => '',
            'status' => 'active',
        ];
        session()->flash('status', 'Course module and tuition fee saved.');
    }

    public function saveBatch(RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        $data = $this->validate([
            'batch.admission_programme_id' => ['required', 'integer', 'exists:admission_programmes,id'],
            'batch.academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'batch.name' => ['required', 'string', 'max:255'],
            'batch.code' => ['required', 'string', 'max:30'],
            'batch.capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ])['batch'];
        $batch = AcademicBatch::query()->create($data);
        $activity->execute(auth()->user(), 'academic_batch.created', $batch);
        $this->reset('batch');
        session()->flash('status', 'Batch created.');
    }

    public function saveOffering(CreateCourseOffering $service, RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        $data = $this->validate([
            'offering.course_id' => ['required', 'integer', 'exists:courses,id'],
            'offering.academic_batch_id' => ['required', 'integer', 'exists:academic_batches,id'],
            'offering.instructor_id' => ['nullable', 'integer', 'exists:users,id'],
            'offering.delivery_mode' => ['required', Rule::in(['physical', 'online', 'hybrid'])],
            'offering.starts_on' => ['required', 'date'],
            'offering.ends_on' => ['required', 'date'],
        ])['offering'];
        $offering = $service->execute($data);
        $activity->execute(auth()->user(), 'course_offering.created', $offering);
        session()->flash('status', 'Course offering created.');
    }

    public function saveSchedule(CreateCourseSchedule $service, RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        $data = $this->validate([
            'schedule.course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'schedule.classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'schedule.day_of_week' => ['required', 'integer', 'between:0,6'],
            'schedule.starts_at' => ['required', 'date_format:H:i'],
            'schedule.ends_at' => ['required', 'date_format:H:i'],
            'schedule.meeting_url' => ['nullable', 'url', 'max:2048'],
        ])['schedule'];
        $schedule = $service->execute($data);
        $activity->execute(auth()->user(), 'course_schedule.created', $schedule);
        session()->flash('status', 'Course schedule saved.');
    }

    public function saveAssessmentComponent(
        CreateAssessmentComponent $service,
        RecordActivity $activity,
    ): void {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        $data = $this->validate([
            'assessmentComponent.course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'assessmentComponent.name' => ['required', 'string', 'max:255'],
            'assessmentComponent.component_type' => ['required', 'string', 'max:30'],
            'assessmentComponent.weight' => ['required', 'numeric', 'gt:0', 'lte:100', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'assessmentComponent.maximum_score' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ])['assessmentComponent'];
        $offering = CourseOffering::query()->findOrFail($data['course_offering_id']);
        $component = $service->execute(
            auth()->user(),
            $offering,
            $data['name'],
            $data['component_type'],
            $data['weight'],
            $data['maximum_score'],
        );
        $activity->execute(auth()->user(), 'assessment_component.created', $component);
        $this->assessmentComponent = [
            'course_offering_id' => '',
            'name' => '',
            'component_type' => '',
            'weight' => '',
            'maximum_score' => '100',
        ];
        session()->flash('status', 'Assessment component created.');
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);

        return view('livewire.admin.academics-manager', [
            'courses' => Course::query()->orderBy('name')->get(),
            'courseModules' => CourseModule::query()->with('course')->orderBy('course_id')->orderBy('sort_order')->get(),
            'programmes' => AdmissionProgramme::query()->orderBy('name')->get(),
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'batches' => AcademicBatch::query()->with(['programme', 'session'])->orderBy('name')->get(),
            'offerings' => CourseOffering::query()->with(['course', 'batch'])->orderBy('starts_on')->get(),
            'instructors' => User::query()
                ->where('status', 'active')
                ->whereHas('roles', fn ($query) => $query->whereIn('name', ['Instructor', 'Super Admin']))
                ->orderBy('name')
                ->get(),
            'classrooms' => Classroom::query()->where('status', 'active')->orderBy('name')->get(),
            'assessmentComponents' => AssessmentComponent::query()
                ->with('offering.course')
                ->orderBy('course_offering_id')
                ->orderBy('sort_order')
                ->get(),
            'studentEnrolments' => StudentEnrolment::query()->with(['programme', 'session', 'student'])->orderByDesc('created_at')->get(),
        ]);
    }
}
