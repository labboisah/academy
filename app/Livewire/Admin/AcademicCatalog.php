<?php

namespace App\Livewire\Admin;

use App\Domain\Academics\Actions\CreateCourseOffering;
use App\Domain\Academics\Actions\CreateCourseSchedule;
use App\Domain\Assessments\Actions\CreateAssessmentComponent;
use App\Domain\Identity\Actions\RecordActivity;
use App\Models\AcademicBatch;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\Application;
use App\Models\AssessmentComponent;
use App\Models\CertificateTemplate;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\CourseOffering;
use App\Models\CourseSchedule;
use App\Models\FeeStructure;
use App\Models\ProgrammeCourse;
use App\Models\ProgrammeFamily;
use App\Models\ProgrammeSkill;
use App\Models\StudentEnrolment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class AcademicCatalog extends Component
{
    private const SECTIONS = [
        'programmes',
        'courses',
        'modules',
        'skills',
        'batches',
        'programme-courses',
        'offerings',
        'schedules',
        'assessments',
    ];

    public string $section = '';

    public bool $showForm = false;

    public ?int $recordId = null;

    public array $programme = [];

    public array $course = [];

    public array $module = [];

    public array $skill = [];

    public array $batch = [];

    public array $mapping = [];

    public array $offering = [];

    public array $schedule = [];

    public array $assessment = [];

    public function mount(string $section): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        abort_unless(in_array($section, self::SECTIONS, true), 404);

        $this->section = $section;
        $this->resetForm();
    }

    public function startCreate(): void
    {
        $this->authorizeManagement();
        $this->resetForm();
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->authorizeManagement();
        $this->showForm = false;
        $this->resetForm();
    }

    public function editRecord(int $recordId): void
    {
        $this->authorizeManagement();
        $this->recordId = $recordId;

        match ($this->section) {
            'programmes' => $this->programme = AdmissionProgramme::query()
                ->findOrFail($recordId)
                ->only(['programme_family_id', 'name', 'code', 'summary', 'duration_months', 'fee_amount', 'fee_currency', 'skills_mode', 'status']),
            'courses' => $this->course = Course::query()
                ->findOrFail($recordId)
                ->only(['name', 'code', 'description', 'status']),
            'modules' => $this->module = CourseModule::query()
                ->findOrFail($recordId)
                ->only(['course_id', 'title', 'description', 'sort_order', 'status']),
            'skills' => $this->skill = ProgrammeSkill::query()
                ->findOrFail($recordId)
                ->only(['admission_programme_id', 'name', 'description', 'fee_amount', 'duration_weeks', 'status']),
            'batches' => $this->batch = AcademicBatch::query()
                ->findOrFail($recordId)
                ->only(['admission_programme_id', 'academic_session_id', 'name', 'code', 'capacity', 'status']),
            'programme-courses' => $this->mapping = ProgrammeCourse::query()
                ->findOrFail($recordId)
                ->only(['admission_programme_id', 'course_id', 'sequence', 'is_mandatory']),
            'offerings' => $this->offering = $this->offeringValues(
                CourseOffering::query()->findOrFail($recordId),
            ),
            'schedules' => $this->schedule = $this->scheduleValues(
                CourseSchedule::query()->findOrFail($recordId),
            ),
            'assessments' => $this->assessment = AssessmentComponent::query()
                ->findOrFail($recordId)
                ->only(['course_offering_id', 'name', 'component_type', 'weight', 'maximum_score']),
        };

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(
        CreateCourseSchedule $saveSchedule,
        CreateCourseOffering $saveOffering,
        CreateAssessmentComponent $saveAssessment,
        RecordActivity $activity,
    ): void {
        $this->authorizeManagement();

        match ($this->section) {
            'programmes' => $this->saveProgramme($activity),
            'courses' => $this->saveCourse($activity),
            'modules' => $this->saveModule($activity),
            'skills' => $this->saveSkill($activity),
            'batches' => $this->saveBatch($activity),
            'programme-courses' => $this->saveMapping($activity),
            'offerings' => $this->saveOffering($saveOffering, $activity),
            'schedules' => $this->saveSchedule($saveSchedule, $activity),
            'assessments' => $this->saveAssessment($saveAssessment, $activity),
        };

        $this->showForm = false;
        $this->resetForm();
        session()->flash('status', 'The record was saved.');
    }

    public function deleteRecord(int $recordId, RecordActivity $activity): void
    {
        $this->authorizeManagement();

        if ($this->section === 'offerings') {
            $deleted = DB::transaction(function () use ($recordId, $activity): bool {
                $record = CourseOffering::query()->lockForUpdate()->findOrFail($recordId);

                if ($record->hasAcademicRecords()) {
                    return false;
                }

                $record->delete();
                $activity->execute(auth()->user(), 'academic.offerings.deleted', $record);

                return true;
            });

            if (! $deleted) {
                $this->addError('delete', 'This offering has schedules, enrolments, assignments, assessments, exams, or attendance records and cannot be deleted.');

                return;
            }

            session()->flash('status', 'The record was deleted.');

            return;
        }

        [$record, $hasDependents, $message] = match ($this->section) {
            'programmes' => $this->programmeForDeletion($recordId),
            'courses' => $this->courseForDeletion($recordId),
            'modules' => $this->moduleForDeletion($recordId),
            'skills' => $this->skillForDeletion($recordId),
            'batches' => $this->batchForDeletion($recordId),
            'programme-courses' => $this->mappingForDeletion($recordId),
            'schedules' => [CourseSchedule::query()->findOrFail($recordId), false, ''],
            'assessments' => $this->assessmentForDeletion($recordId),
        };

        if ($hasDependents) {
            $this->addError('delete', $message);

            return;
        }

        DB::transaction(function () use ($record, $activity): void {
            $record->delete();
            $activity->execute(auth()->user(), 'academic.'.$this->section.'.deleted', $record);
        });

        session()->flash('status', 'The record was deleted.');
    }

    public function render(): View
    {
        $this->authorizeManagement();

        $records = match ($this->section) {
            'programmes' => AdmissionProgramme::query()->with('family')->orderBy('name')->paginate(15),
            'courses' => Course::query()->orderBy('name')->paginate(15),
            'modules' => CourseModule::query()->with('course')->orderBy('course_id')->orderBy('sort_order')->paginate(15),
            'skills' => ProgrammeSkill::query()->with('programme')->orderBy('admission_programme_id')->orderBy('name')->paginate(15),
            'batches' => AcademicBatch::query()->with(['programme', 'session'])->orderBy('name')->paginate(15),
            'programme-courses' => ProgrammeCourse::query()
                ->with(['programme', 'course'])
                ->orderBy('admission_programme_id')
                ->orderBy('sequence')
                ->paginate(15),
            'offerings' => CourseOffering::query()
                ->with(['course', 'batch', 'instructor'])
                ->orderByDesc('starts_on')
                ->paginate(15),
            'schedules' => CourseSchedule::query()
                ->with(['offering.course', 'offering.batch', 'classroom'])
                ->orderBy('day_of_week')
                ->orderBy('starts_at')
                ->paginate(15),
            'assessments' => AssessmentComponent::query()
                ->with(['offering.course', 'offering.batch'])
                ->orderBy('course_offering_id')
                ->orderBy('sort_order')
                ->paginate(15),
        };

        return view('livewire.admin.academic-catalog', [
            'records' => $records,
            'heading' => [
                'programmes' => 'Programmes',
                'courses' => 'Courses',
                'modules' => 'Modules',
                'skills' => 'Programme skills',
                'batches' => 'Batches',
                'programme-courses' => 'Programme–course mappings',
                'offerings' => 'Course offerings',
                'schedules' => 'Course schedules',
                'assessments' => 'Assessments',
            ][$this->section],
            'singular' => [
                'programmes' => 'programme',
                'courses' => 'course',
                'modules' => 'module',
                'skills' => 'programme skill',
                'batches' => 'batch',
                'programme-courses' => 'programme–course mapping',
                'offerings' => 'course offering',
                'schedules' => 'course schedule',
                'assessments' => 'assessment',
            ][$this->section],
            'families' => ProgrammeFamily::query()->orderBy('name')->get(),
            'programmes' => AdmissionProgramme::query()->orderBy('name')->get(),
            'courses' => Course::query()->orderBy('name')->get(),
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'batches' => AcademicBatch::query()->with('programme')->orderBy('name')->get(),
            'offerings' => CourseOffering::query()
                ->with(['course', 'batch'])
                ->where('status', 'active')
                ->orderBy('id')
                ->get(),
            'instructors' => User::query()
                ->where('status', 'active')
                ->whereHas('roles', fn ($query) => $query->whereIn('name', ['Instructor', 'Super Admin']))
                ->orderBy('name')
                ->get(),
            'classrooms' => Classroom::query()->where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    private function saveProgramme(RecordActivity $activity): void
    {
        $data = $this->validate([
            'programme.programme_family_id' => ['nullable', 'integer', 'exists:programme_families,id'],
            'programme.name' => ['required', 'string', 'max:255'],
            'programme.code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('admission_programmes', 'code')->ignore($this->recordId),
            ],
            'programme.summary' => ['nullable', 'string', 'max:5000'],
            'programme.duration_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'programme.fee_currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'programme.skills_mode' => ['required', Rule::in(['general', 'specific'])],
            'programme.fee_amount' => [
                ($this->programme['skills_mode'] ?? 'general') === 'general' ? 'required' : 'nullable',
                'numeric',
                'min:0',
                'regex:/^\d+(?:\.\d{1,2})?$/',
            ],
            'programme.status' => ['required', Rule::in(['active', 'inactive', 'draft', 'archived'])],
        ])['programme'];

        if ($data['skills_mode'] === 'specific') {
            $data['fee_amount'] = null;
        }

        $record = $this->recordId
            ? AdmissionProgramme::query()->findOrFail($this->recordId)
            : new AdmissionProgramme;
        $record->fill($data)->save();
        $activity->execute(auth()->user(), 'admission_programme.saved', $record);
    }

    private function saveCourse(RecordActivity $activity): void
    {
        $data = $this->validate([
            'course.name' => ['required', 'string', 'max:255'],
            'course.code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('courses', 'code')->ignore($this->recordId),
            ],
            'course.description' => ['nullable', 'string', 'max:2000'],
            'course.status' => ['required', Rule::in(['active', 'inactive', 'draft', 'archived'])],
        ])['course'];

        $record = $this->recordId
            ? Course::query()->findOrFail($this->recordId)
            : new Course;
        $record->fill($data)->save();
        $activity->execute(auth()->user(), 'course.saved', $record);
    }

    private function saveModule(RecordActivity $activity): void
    {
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
                    ->ignore($this->recordId),
            ],
            'module.status' => ['required', Rule::in(['active', 'draft', 'archived'])],
        ])['module'];

        $record = $this->recordId
            ? CourseModule::query()->findOrFail($this->recordId)
            : new CourseModule;
        $record->fill($data)->save();
        $activity->execute(auth()->user(), 'course_module.saved', $record);
    }

    private function saveSkill(RecordActivity $activity): void
    {
        $data = $this->validate([
            'skill.admission_programme_id' => ['required', 'integer', 'exists:admission_programmes,id'],
            'skill.name' => ['required', 'string', 'max:255'],
            'skill.description' => ['nullable', 'string', 'max:2000'],
            'skill.fee_amount' => ['required', 'numeric', 'min:0', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'skill.duration_weeks' => ['required', 'integer', 'min:1'],
            'skill.status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
        ])['skill'];

        $record = $this->recordId ? ProgrammeSkill::query()->findOrFail($this->recordId) : null;

        if ($record
            && $record->admission_programme_id !== (int) $data['admission_programme_id']
            && $record->applications()->exists()) {
            throw ValidationException::withMessages([
                'skill.admission_programme_id' => 'A skill selected on an application cannot be moved to another programme.',
            ]);
        }

        $record ??= new ProgrammeSkill;
        $record->fill($data)->save();
        $activity->execute(auth()->user(), 'programme_skill.saved', $record);
    }

    private function saveBatch(RecordActivity $activity): void
    {
        $data = $this->validate([
            'batch.admission_programme_id' => ['required', 'integer', 'exists:admission_programmes,id'],
            'batch.academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'batch.name' => ['required', 'string', 'max:255'],
            'batch.code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('academic_batches', 'code')
                    ->where(fn ($query) => $query->where('academic_session_id', $this->batch['academic_session_id']))
                    ->ignore($this->recordId),
            ],
            'batch.capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'batch.status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
        ])['batch'];

        $record = $this->recordId
            ? AcademicBatch::query()->findOrFail($this->recordId)
            : new AcademicBatch;
        $record->fill($data)->save();
        $activity->execute(auth()->user(), 'academic_batch.saved', $record);
    }

    private function saveSchedule(CreateCourseSchedule $saveSchedule, RecordActivity $activity): void
    {
        $data = $this->validate([
            'schedule.course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'schedule.classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'schedule.day_of_week' => ['required', 'integer', 'between:0,6'],
            'schedule.starts_at' => ['required', 'date_format:H:i'],
            'schedule.ends_at' => ['required', 'date_format:H:i', 'after:schedule.starts_at'],
            'schedule.meeting_url' => ['nullable', 'url', 'max:2048'],
        ])['schedule'];
        $record = $saveSchedule->execute(
            $data,
            $this->recordId ? CourseSchedule::query()->findOrFail($this->recordId) : null,
        );
        $activity->execute(auth()->user(), 'course_schedule.saved', $record);
    }

    private function saveMapping(RecordActivity $activity): void
    {
        $data = $this->validate([
            'mapping.admission_programme_id' => ['required', 'integer', 'exists:admission_programmes,id'],
            'mapping.sequence' => [
                'required',
                'integer',
                'min:1',
                'max:999',
            ],
            'mapping.course_id' => [
                'required',
                'integer',
                'exists:courses,id',
                Rule::unique('programme_courses', 'course_id')
                    ->where(fn ($query) => $query->where('admission_programme_id', $this->mapping['admission_programme_id']))
                    ->ignore($this->recordId),
            ],
            'mapping.is_mandatory' => ['required', 'boolean'],
        ], [
            'mapping.course_id.unique' => 'This course is already mapped to the selected programme.',
        ])['mapping'];

        $record = $this->recordId
            ? ProgrammeCourse::query()->findOrFail($this->recordId)
            : new ProgrammeCourse;
        $record->fill($data)->save();
        $activity->execute(auth()->user(), 'programme_course.saved', $record);
    }

    private function saveOffering(CreateCourseOffering $saveOffering, RecordActivity $activity): void
    {
        $data = $this->validate([
            'offering.course_id' => ['required', 'integer', 'exists:courses,id'],
            'offering.academic_batch_id' => ['required', 'integer', 'exists:academic_batches,id'],
            'offering.instructor_id' => ['nullable', 'integer', 'exists:users,id'],
            'offering.delivery_mode' => ['required', Rule::in(['physical', 'online', 'hybrid'])],
            'offering.starts_on' => ['required', 'date'],
            'offering.ends_on' => ['required', 'date', 'after:offering.starts_on'],
        ])['offering'];

        $record = $this->recordId
            ? CourseOffering::query()->findOrFail($this->recordId)
            : null;
        $record = $saveOffering->execute($data, $record);
        $activity->execute(auth()->user(), 'course_offering.saved', $record);
    }

    private function saveAssessment(
        CreateAssessmentComponent $saveAssessment,
        RecordActivity $activity,
    ): void {
        $data = $this->validate([
            'assessment.course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'assessment.name' => ['required', 'string', 'max:255'],
            'assessment.component_type' => ['required', 'string', 'max:30'],
            'assessment.weight' => ['required', 'numeric', 'gt:0', 'lte:100', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'assessment.maximum_score' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ])['assessment'];
        $record = $saveAssessment->execute(
            auth()->user(),
            CourseOffering::query()->findOrFail($data['course_offering_id']),
            $data['name'],
            $data['component_type'],
            $data['weight'],
            $data['maximum_score'],
            $this->recordId ? AssessmentComponent::query()->findOrFail($this->recordId) : null,
        );
        $activity->execute(auth()->user(), 'assessment_component.saved', $record);
    }

    private function programmeForDeletion(int $recordId): array
    {
        $record = AdmissionProgramme::query()->findOrFail($recordId);
        $hasDependents = Application::query()->where('admission_programme_id', $recordId)->exists()
            || AcademicBatch::query()->where('admission_programme_id', $recordId)->exists()
            || ProgrammeCourse::query()->where('admission_programme_id', $recordId)->exists()
            || $record->skills()->exists()
            || StudentEnrolment::query()->where('admission_programme_id', $recordId)->exists()
            || FeeStructure::query()->where('admission_programme_id', $recordId)->exists()
            || CertificateTemplate::query()->where('admission_programme_id', $recordId)->exists();

        return [$record, $hasDependents, 'This programme is in use by applications, batches, or course mappings and cannot be deleted.'];
    }

    private function courseForDeletion(int $recordId): array
    {
        $record = Course::query()->findOrFail($recordId);
        $hasDependents = $record->modules()->exists()
            || ProgrammeCourse::query()->where('course_id', $recordId)->exists()
            || CourseOffering::query()->where('course_id', $recordId)->exists();

        return [$record, $hasDependents, 'This course is in use by modules, programme mappings, or offerings and cannot be deleted.'];
    }

    private function moduleForDeletion(int $recordId): array
    {
        $record = CourseModule::query()->findOrFail($recordId);
        $hasDependents = $record->lessons()->exists()
            || Application::query()->whereHas('modules', fn ($query) => $query->whereKey($recordId))->exists();

        return [$record, $hasDependents, 'This module is in use by lessons or applications and cannot be deleted.'];
    }

    private function skillForDeletion(int $recordId): array
    {
        $record = ProgrammeSkill::query()->findOrFail($recordId);
        $hasDependents = Application::query()
            ->whereHas('skills', fn ($query) => $query->whereKey($recordId))
            ->exists();

        return [$record, $hasDependents, 'This skill is selected on an application and cannot be deleted.'];
    }

    private function batchForDeletion(int $recordId): array
    {
        $record = AcademicBatch::query()->findOrFail($recordId);
        $hasDependents = $record->offerings()->exists();

        return [$record, $hasDependents, 'This batch has course offerings and cannot be deleted.'];
    }

    private function mappingForDeletion(int $recordId): array
    {
        $record = ProgrammeCourse::query()->findOrFail($recordId);
        $hasDependents = Application::query()
            ->where('admission_programme_id', $record->admission_programme_id)
            ->whereHas('modules', fn ($query) => $query->where('course_id', $record->course_id))
            ->exists();

        return [$record, $hasDependents, 'This mapping is used by an application with selected modules and cannot be deleted.'];
    }

    private function assessmentForDeletion(int $recordId): array
    {
        $record = AssessmentComponent::query()->findOrFail($recordId);
        $hasDependents = $record->scores()->exists();

        return [$record, $hasDependents, 'This assessment has recorded scores and cannot be deleted.'];
    }

    private function scheduleValues(CourseSchedule $schedule): array
    {
        return [
            'course_offering_id' => $schedule->course_offering_id,
            'classroom_id' => $schedule->classroom_id,
            'day_of_week' => $schedule->day_of_week,
            'starts_at' => substr((string) $schedule->starts_at, 0, 5),
            'ends_at' => substr((string) $schedule->ends_at, 0, 5),
            'meeting_url' => $schedule->meeting_url,
        ];
    }

    private function offeringValues(CourseOffering $offering): array
    {
        return [
            'course_id' => $offering->course_id,
            'academic_batch_id' => $offering->academic_batch_id,
            'instructor_id' => $offering->instructor_id,
            'delivery_mode' => $offering->delivery_mode,
            'starts_on' => $offering->starts_on?->format('Y-m-d'),
            'ends_on' => $offering->ends_on?->format('Y-m-d'),
        ];
    }

    private function resetForm(): void
    {
        $this->recordId = null;
        $this->programme = [
            'programme_family_id' => '',
            'name' => '',
            'code' => '',
            'summary' => '',
            'duration_months' => '',
            'fee_amount' => '',
            'fee_currency' => 'NGN',
            'skills_mode' => 'general',
            'status' => 'active',
        ];
        $this->course = ['name' => '', 'code' => '', 'description' => '', 'status' => 'active'];
        $this->module = [
            'course_id' => '',
            'title' => '',
            'description' => '',
            'sort_order' => 1,
            'status' => 'active',
        ];
        $this->skill = [
            'admission_programme_id' => '',
            'name' => '',
            'description' => '',
            'fee_amount' => '',
            'duration_weeks' => '',
            'status' => 'active',
        ];
        $this->batch = [
            'admission_programme_id' => '',
            'academic_session_id' => '',
            'name' => '',
            'code' => '',
            'capacity' => '',
            'status' => 'active',
        ];
        $this->mapping = [
            'admission_programme_id' => '',
            'course_id' => '',
            'sequence' => 1,
            'is_mandatory' => true,
        ];
        $this->offering = [
            'course_id' => '',
            'academic_batch_id' => '',
            'instructor_id' => '',
            'delivery_mode' => 'physical',
            'starts_on' => '',
            'ends_on' => '',
        ];
        $this->schedule = [
            'course_offering_id' => '',
            'classroom_id' => '',
            'day_of_week' => '',
            'starts_at' => '',
            'ends_at' => '',
            'meeting_url' => '',
        ];
        $this->assessment = [
            'course_offering_id' => '',
            'name' => '',
            'component_type' => '',
            'weight' => '',
            'maximum_score' => '100',
        ];
        $this->resetValidation();
    }

    private function authorizeManagement(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.structure.manage'), 403);
        abort_unless(in_array($this->section, self::SECTIONS, true), 404);
    }
}
