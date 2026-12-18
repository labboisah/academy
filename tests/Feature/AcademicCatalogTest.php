<?php

namespace Tests\Feature;

use App\Livewire\Admin\AcademicCatalog;
use App\Livewire\Admin\AdmissionsConfiguration;
use App\Models\AcademicBatch;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\CourseOffering;
use App\Models\CourseSchedule;
use App\Models\ProgrammeCourse;
use App\Models\ProgrammeFamily;
use App\Models\ProgrammeSkill;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AcademicCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_academy_admin_can_open_each_catalog_page_and_students_are_forbidden(): void
    {
        $admin = $this->admin();
        $catalogResponse = $this->actingAs($admin)
            ->get(route('admin.academics.catalog', ['section' => 'courses']));

        $catalogResponse->assertOk()
            ->assertSee('Academic structure')
            ->assertSee('/flux/flux.js', false)
            ->assertSee(route('admin.academics.catalog', ['section' => 'assessments']), false)
            ->assertSeeText('Programme families')
            ->assertSeeText('Programme courses')
            ->assertDontSeeText('Programme–course mappings')
            ->assertDontSeeText('Academic setup')
            ->assertDontSeeText('Academic workspace');

        $this->get('/flux/flux.js')->assertOk();

        $pages = [
            route('admin.academics.programme-families'),
            route('admin.academics.catalog', ['section' => 'programmes']),
            route('admin.academics.catalog', ['section' => 'courses']),
            route('admin.academics.catalog', ['section' => 'modules']),
            route('admin.academics.catalog', ['section' => 'skills']),
            route('admin.academics.catalog', ['section' => 'batches']),
            route('admin.academics.catalog', ['section' => 'programme-courses']),
            route('admin.academics.catalog', ['section' => 'offerings']),
            route('admin.academics.catalog', ['section' => 'schedules']),
            route('admin.academics.catalog', ['section' => 'assessments']),
        ];

        foreach ($pages as $page) {
            $this->actingAs($admin)->get($page)->assertOk();
        }

        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');

        $this->actingAs($student)
            ->get(route('admin.academics.catalog', ['section' => 'courses']))
            ->assertForbidden();
    }

    public function test_admissions_configurer_sees_programme_families_under_academic_structure_only(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('Admissions Officer');
        $user->givePermissionTo('admissions.configure');

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeText('Academic structure')
            ->assertSee(route('admin.academics.programme-families'), false)
            ->assertDontSee(route('admin.academics.catalog', ['section' => 'courses']), false);
    }

    public function test_legacy_academic_setup_and_workspace_routes_are_removed(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/academics')->assertNotFound();
        $this->actingAs($admin)->get('/admin/academics/workspace')->assertNotFound();
    }

    public function test_specific_skills_programme_can_be_created_without_general_tuition_fee(): void
    {
        $admin = $this->admin();
        $family = ProgrammeFamily::query()->create([
            'name' => 'Technology',
            'code' => 'TECH',
            'application_fee' => '3000.00',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ]);

        Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'programmes'])
            ->call('startCreate')
            ->set('programme.programme_family_id', $family->id)
            ->set('programme.name', 'Basic Digital Literacy')
            ->set('programme.code', 'BADIL')
            ->set('programme.summary', 'Essential computer and digital skills')
            ->set('programme.duration_months', 1)
            ->set('programme.skills_mode', 'specific')
            ->set('programme.fee_currency', 'NGN')
            ->set('programme.status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('admission_programmes', [
            'name' => 'Basic Digital Literacy',
            'skills_mode' => 'specific',
            'fee_amount' => null,
        ]);
    }

    public function test_programme_course_module_and_batch_records_can_be_created_edited_and_deleted(): void
    {
        $admin = $this->admin();
        $family = ProgrammeFamily::query()->create([
            'name' => 'Technology',
            'code' => 'TECH',
            'application_fee' => '3000.00',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ]);
        $session = $this->createAcademicSession();

        $programmeForm = Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'programmes'])
            ->assertSet('showForm', false)
            ->assertSee('No programmes yet')
            ->call('startCreate')
            ->assertSet('showForm', true)
            ->set('programme.programme_family_id', $family->id)
            ->set('programme.name', 'Web Development')
            ->set('programme.code', 'WEB-DEV')
            ->set('programme.summary', 'Web development programme')
            ->set('programme.duration_months', 6)
            ->set('programme.fee_amount', '25000.00')
            ->set('programme.fee_currency', 'NGN')
            ->set('programme.status', 'active')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false);
        $programme = AdmissionProgramme::query()->where('code', 'WEB-DEV')->firstOrFail();
        $this->assertSame('general', $programme->skills_mode);

        $programmeForm->call('editRecord', $programme->id)
            ->set('programme.name', 'Advanced Web Development')
            ->set('programme.skills_mode', 'specific')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('admission_programmes', [
            'id' => $programme->id,
            'name' => 'Advanced Web Development',
            'skills_mode' => 'specific',
            'fee_amount' => null,
        ]);

        $skillForm = Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'skills'])
            ->call('startCreate')
            ->set('skill.admission_programme_id', $programme->id)
            ->set('skill.name', 'Frontend Development')
            ->set('skill.description', 'Build accessible web interfaces')
            ->set('skill.fee_amount', '12000.00')
            ->set('skill.duration_weeks', 0)
            ->call('save')
            ->assertHasErrors('skill.duration_weeks')
            ->set('skill.duration_weeks', 8)
            ->set('skill.status', 'active')
            ->call('save')
            ->assertHasNoErrors();
        $skill = ProgrammeSkill::query()->where('name', 'Frontend Development')->firstOrFail();
        $skillForm->call('editRecord', $skill->id)
            ->set('skill.fee_amount', '15000.00')
            ->set('skill.duration_weeks', 12)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('programme_skills', [
            'id' => $skill->id,
            'fee_amount' => '15000.00',
            'duration_weeks' => 12,
        ]);
        $skillForm->call('deleteRecord', $skill->id);
        $this->assertDatabaseMissing('programme_skills', ['id' => $skill->id]);

        $courseForm = Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'courses'])
            ->call('startCreate')
            ->set('course.name', 'Frontend Development')
            ->set('course.code', 'FRONTEND')
            ->set('course.description', 'Frontend foundations')
            ->set('course.status', 'active')
            ->call('save')
            ->assertHasNoErrors();
        $course = Course::query()->where('code', 'FRONTEND')->firstOrFail();
        $courseForm->call('editRecord', $course->id)
            ->set('course.name', 'Frontend Engineering')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Frontend Engineering']);

        $moduleForm = Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'modules'])
            ->call('startCreate')
            ->set('module.course_id', $course->id)
            ->set('module.title', 'HTML Foundations')
            ->set('module.description', 'Markup fundamentals')
            ->set('module.sort_order', 1)
            ->set('module.status', 'active')
            ->assertDontSee('Tuition fee')
            ->call('save')
            ->assertHasNoErrors();
        $module = CourseModule::query()->where('title', 'HTML Foundations')->firstOrFail();
        $moduleForm->call('editRecord', $module->id)
            ->call('save')
            ->assertHasNoErrors();
        $moduleForm->call('deleteRecord', $module->id);
        $this->assertDatabaseMissing('course_modules', ['id' => $module->id]);

        $batchForm = Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'batches'])
            ->call('startCreate')
            ->set('batch.admission_programme_id', $programme->id)
            ->set('batch.academic_session_id', $session->id)
            ->set('batch.name', 'September Cohort')
            ->set('batch.code', 'SEP-26')
            ->set('batch.capacity', 25)
            ->set('batch.status', 'active')
            ->call('save')
            ->assertHasNoErrors();
        $batch = AcademicBatch::query()->where('code', 'SEP-26')->firstOrFail();
        $batchForm->call('editRecord', $batch->id)
            ->set('batch.capacity', 30)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('academic_batches', ['id' => $batch->id, 'capacity' => 30]);

        $batchForm->call('deleteRecord', $batch->id);
        $this->assertDatabaseMissing('academic_batches', ['id' => $batch->id]);
        $programmeForm->call('deleteRecord', $programme->id);
        $this->assertDatabaseMissing('admission_programmes', ['id' => $programme->id]);
        $courseForm->call('deleteRecord', $course->id);
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_course_schedule_and_assessment_records_can_be_edited_and_deleted(): void
    {
        $admin = $this->admin();
        $session = $this->createAcademicSession();
        $programme = AdmissionProgramme::query()->create([
            'name' => 'Computer Studies',
            'code' => 'COMP-STUDY',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ]);
        $batch = AcademicBatch::query()->create([
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'name' => 'Evening Cohort',
            'code' => 'EVE-26',
            'status' => 'active',
        ]);
        $course = Course::query()->create([
            'name' => 'Data Analysis',
            'code' => 'DATA-ANALYSIS',
            'status' => 'active',
        ]);
        $offering = CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $batch->id,
            'delivery_mode' => 'physical',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-01-31',
            'status' => 'active',
        ]);
        $classroom = Classroom::query()->create([
            'name' => 'Lab 1',
            'code' => 'LAB-1',
            'capacity' => 30,
            'status' => 'active',
        ]);

        $scheduleForm = Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'schedules'])
            ->call('startCreate')
            ->set('schedule.course_offering_id', $offering->id)
            ->set('schedule.classroom_id', $classroom->id)
            ->set('schedule.day_of_week', 2)
            ->set('schedule.starts_at', '09:00')
            ->set('schedule.ends_at', '10:00')
            ->set('schedule.meeting_url', '')
            ->call('save')
            ->assertHasNoErrors();
        $schedule = CourseSchedule::query()->firstOrFail();
        $scheduleForm->call('editRecord', $schedule->id)
            ->set('schedule.starts_at', '10:00')
            ->set('schedule.ends_at', '11:00')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('course_schedules', ['id' => $schedule->id, 'starts_at' => '10:00']);
        $scheduleForm->call('deleteRecord', $schedule->id);
        $this->assertDatabaseMissing('course_schedules', ['id' => $schedule->id]);

        $assessmentForm = Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'assessments'])
            ->call('startCreate')
            ->set('assessment.course_offering_id', $offering->id)
            ->set('assessment.name', 'Midterm')
            ->set('assessment.component_type', 'test')
            ->set('assessment.weight', '50.00')
            ->set('assessment.maximum_score', '100.00')
            ->call('save')
            ->assertHasNoErrors();
        $assessment = AssessmentComponent::query()->where('name', 'Midterm')->firstOrFail();
        $assessmentForm->call('editRecord', $assessment->id)
            ->set('assessment.weight', '60.00')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('assessment_components', ['id' => $assessment->id, 'weight' => '60.00']);
        $assessmentForm->call('deleteRecord', $assessment->id);
        $this->assertDatabaseMissing('assessment_components', ['id' => $assessment->id]);
    }

    public function test_programme_course_mappings_can_be_managed_and_protect_applications(): void
    {
        $admin = $this->admin();
        $programme = AdmissionProgramme::query()->create([
            'name' => 'Web Development',
            'code' => 'WEB-DEV',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ]);
        $course = Course::query()->create([
            'name' => 'Frontend Foundations',
            'code' => 'FRONTEND',
            'status' => 'active',
        ]);

        $form = Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'programme-courses'])
            ->assertSet('showForm', false)
            ->call('startCreate')
            ->set('mapping.admission_programme_id', $programme->id)
            ->set('mapping.course_id', $course->id)
            ->set('mapping.sequence', 1)
            ->set('mapping.is_mandatory', true)
            ->call('save')
            ->assertHasNoErrors();
        $mapping = ProgrammeCourse::query()->firstOrFail();

        $form->call('editRecord', $mapping->id)
            ->set('mapping.sequence', 2)
            ->set('mapping.is_mandatory', false)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('programme_courses', [
            'id' => $mapping->id,
            'sequence' => 2,
            'is_mandatory' => false,
        ]);
        $form->call('startCreate')
            ->set('mapping.admission_programme_id', $programme->id)
            ->set('mapping.course_id', $course->id)
            ->set('mapping.sequence', 3)
            ->set('mapping.is_mandatory', true)
            ->call('save')
            ->assertHasErrors('mapping.course_id')
            ->assertSee('This course is already mapped to the selected programme.');
        $form->call('deleteRecord', $mapping->id);
        $this->assertDatabaseMissing('programme_courses', ['id' => $mapping->id]);

        $module = CourseModule::query()->create([
            'course_id' => $course->id,
            'title' => 'HTML Essentials',
            'sort_order' => 1,
            'tuition_fee' => '0.00',
            'status' => 'active',
        ]);
        $mapping = ProgrammeCourse::query()->create([
            'admission_programme_id' => $programme->id,
            'course_id' => $course->id,
            'sequence' => 1,
            'is_mandatory' => true,
        ]);
        $user = User::factory()->create(['status' => 'active']);
        $applicant = ApplicantProfile::query()->create([
            'user_id' => $user->id,
            'first_name' => 'Test',
            'last_name' => 'Applicant',
            'email' => $user->email,
            'phone' => '08000000000',
        ]);
        $application = Application::query()->create([
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $this->createAcademicSession()->id,
            'reference' => 'KBA-MAPPING-'.$user->id,
            'status' => 'Draft',
        ]);
        $application->modules()->attach($module->id, ['tuition_amount' => '0.00']);

        $form->call('deleteRecord', $mapping->id)
            ->assertHasErrors('delete')
            ->assertSee('This mapping is used by an application with selected modules and cannot be deleted.');
        $this->assertDatabaseHas('programme_courses', ['id' => $mapping->id]);

        $skill = ProgrammeSkill::query()->create([
            'admission_programme_id' => $programme->id,
            'name' => 'Web Design',
            'fee_amount' => '1000.00',
            'duration_weeks' => 6,
            'status' => 'active',
        ]);
        $application->skills()->attach($skill->id, ['fee_amount' => '1000.00', 'duration_weeks' => 6]);
        $otherProgramme = AdmissionProgramme::query()->create([
            'name' => 'Other Programme',
            'code' => 'OTHER-MAPPING',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ]);
        Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'skills'])
            ->call('editRecord', $skill->id)
            ->set('skill.admission_programme_id', $otherProgramme->id)
            ->call('save')
            ->assertHasErrors('skill.admission_programme_id')
            ->assertSee('A skill selected on an application cannot be moved to another programme.');

        $this->assertDatabaseHas('programme_skills', [
            'id' => $skill->id,
            'admission_programme_id' => $programme->id,
        ]);
    }

    public function test_course_offerings_can_be_edited_and_cannot_change_identity_or_delete_with_records(): void
    {
        $admin = $this->admin();
        $programme = AdmissionProgramme::query()->create([
            'name' => 'Computer Studies',
            'code' => 'COMP-STUDY',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ]);
        $session = $this->createAcademicSession();
        $batch = AcademicBatch::query()->create([
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'name' => 'September Cohort',
            'code' => 'SEP-26',
            'status' => 'active',
        ]);
        $course = Course::query()->create(['name' => 'Computer Basics', 'code' => 'COMP-BASICS', 'status' => 'active']);
        $otherCourse = Course::query()->create(['name' => 'Data Analysis', 'code' => 'DATA-ANALYSIS', 'status' => 'active']);

        $form = Livewire::actingAs($admin)
            ->test(AcademicCatalog::class, ['section' => 'offerings'])
            ->assertSet('showForm', false)
            ->call('startCreate')
            ->set('offering.course_id', $course->id)
            ->set('offering.academic_batch_id', $batch->id)
            ->set('offering.delivery_mode', 'hybrid')
            ->set('offering.starts_on', '2026-09-01')
            ->set('offering.ends_on', '2027-01-31')
            ->call('save')
            ->assertHasNoErrors();
        $offering = CourseOffering::query()->firstOrFail();

        $form->call('editRecord', $offering->id)
            ->set('offering.delivery_mode', 'online')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('course_offerings', [
            'id' => $offering->id,
            'delivery_mode' => 'online',
        ]);

        CourseSchedule::query()->create([
            'course_offering_id' => $offering->id,
            'day_of_week' => 2,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
        ]);
        $form->call('editRecord', $offering->id)
            ->set('offering.course_id', $otherCourse->id)
            ->call('save')
            ->assertHasErrors('course_id')
            ->assertSee('The course or batch cannot be changed after an offering has academic records.');
        $this->assertDatabaseHas('course_offerings', [
            'id' => $offering->id,
            'course_id' => $course->id,
        ]);

        $form->call('deleteRecord', $offering->id)
            ->assertHasErrors('delete')
            ->assertSee('This offering has schedules, enrolments, assignments, assessments, exams, or attendance records and cannot be deleted.');
        $this->assertDatabaseHas('course_offerings', ['id' => $offering->id]);
    }

    public function test_programme_family_form_is_hidden_until_requested_and_prevents_deleting_a_family_in_use(): void
    {
        $admin = $this->admin();
        $familyForm = Livewire::actingAs($admin)
            ->test(AdmissionsConfiguration::class)
            ->assertSet('showForm', false)
            ->assertSee('No programme families yet')
            ->call('startCreate')
            ->assertSet('showForm', true)
            ->set('family.name', 'Kids Computing')
            ->set('family.code', 'KIDS')
            ->set('family.application_fee', '3000.00')
            ->set('family.fee_currency', 'NGN')
            ->set('family.status', 'active')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false);
        $family = ProgrammeFamily::query()->where('code', 'KIDS')->firstOrFail();
        $familyForm->call('edit', $family->id)
            ->set('family.name', 'Computer for Kids')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('programme_families', ['id' => $family->id, 'name' => 'Computer for Kids']);

        AdmissionProgramme::query()->create([
            'programme_family_id' => $family->id,
            'name' => 'Kids Coding',
            'code' => 'KIDS-CODE',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ]);
        $familyForm->call('delete', $family->id)->assertHasErrors('delete');
        $this->assertDatabaseHas('programme_families', ['id' => $family->id]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');

        return $admin;
    }

    private function createAcademicSession(): AcademicSession
    {
        return AcademicSession::query()->create([
            'name' => '2026/2027',
            'code' => '2026-2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'status' => 'active',
        ]);
    }
}
