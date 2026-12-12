<?php

namespace Tests\Feature;

use App\Domain\Admissions\Actions\ConvertApplicationToStudent;
use App\Domain\Admissions\Actions\TransitionApplication;
use App\Livewire\Public\ApplicationForm;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AdmissionProgrammeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AdmissionsTest extends TestCase
{
    use RefreshDatabase;

    protected AdmissionProgramme $programme;

    protected AcademicSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(AdmissionProgrammeSeeder::class);

        $this->programme = AdmissionProgramme::query()->firstOrFail();
        $this->session = AcademicSession::query()->create([
            'name' => '2026/2027',
            'code' => '2026-2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'is_current' => true,
            'status' => 'active',
        ]);
    }

    private function admissionsUser(): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('Admissions Officer');

        return $user;
    }

    public function test_public_application_submission_creates_submitted_application(): void
    {
        Storage::fake('private');

        Livewire::test(ApplicationForm::class)
            ->set('form.first_name', 'Ada')
            ->set('form.last_name', 'Lovelace')
            ->set('form.email', 'ada@example.com')
            ->set('form.phone', '08000000000')
            ->set('form.date_of_birth', '2000-01-01')
            ->set('programme_id', $this->programme->id)
            ->set('academic_session_id', $this->session->id)
            ->set('document', UploadedFile::fake()->create('certificate.pdf', 100, 'application/pdf'))
            ->call('submit')
            ->assertHasNoErrors();

        $application = Application::where('reference', 'like', 'KBA-%')->firstOrFail();
        $this->assertSame('Submitted', $application->status);
        $this->assertNotNull($application->submitted_at);
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'to_status' => 'Submitted',
        ]);
        $this->assertCount(1, $application->documents);
    }

    public function test_duplicate_application_is_not_created(): void
    {
        Livewire::test(ApplicationForm::class)
            ->set('form.first_name', 'Grace')
            ->set('form.last_name', 'Hopper')
            ->set('form.email', 'grace@example.com')
            ->set('form.phone', '08000000001')
            ->set('programme_id', $this->programme->id)
            ->set('academic_session_id', $this->session->id)
            ->call('submit');

        Livewire::test(ApplicationForm::class)
            ->set('form.first_name', 'Grace')
            ->set('form.last_name', 'Hopper')
            ->set('form.email', 'grace@example.com')
            ->set('form.phone', '08000000001')
            ->set('programme_id', $this->programme->id)
            ->set('academic_session_id', $this->session->id)
            ->call('submit');

        $this->assertSame(1, Application::count());
    }

    public function test_applicant_email_is_unique_in_the_database(): void
    {
        $applicant = $this->makeApplication()->applicant;

        $this->expectException(QueryException::class);
        ApplicantProfile::query()->create([
            'first_name' => 'Duplicate',
            'last_name' => 'Applicant',
            'email' => $applicant->email,
            'phone' => '08000000009',
        ]);
    }

    public function test_public_submission_cannot_modify_an_existing_applicant_or_reveal_their_reference(): void
    {
        $application = $this->makeApplication();
        $applicant = $application->applicant;
        $originalName = $applicant->first_name;

        Livewire::test(ApplicationForm::class)
            ->set('form.first_name', 'Changed')
            ->set('form.last_name', 'Profile')
            ->set('form.email', strtoupper($applicant->email))
            ->set('form.phone', '08000000009')
            ->set('programme_id', $this->programme->id)
            ->set('academic_session_id', $this->session->id)
            ->call('submit')
            ->assertHasErrors(['form.email'])
            ->assertDontSee($application->reference);

        $this->assertSame($originalName, $applicant->refresh()->first_name);
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_application_status_tracking_is_public(): void
    {
        $application = $this->makeApplication();

        $this->get(route('admissions.application-status', $application->reference))
            ->assertOk()
            ->assertSee($application->status);
    }

    public function test_admissions_user_cannot_directly_access_approval_route_for_review_permission(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');

        $this->actingAs($student)
            ->get(route('admin.admissions'))
            ->assertForbidden();
    }

    public function test_application_workflow_and_conversion_create_one_student(): void
    {
        $actor = $this->admissionsUser();
        $application = $this->makeApplication();
        $transition = app(TransitionApplication::class);
        $convert = app(ConvertApplicationToStudent::class);

        $transition->execute($actor, $application, 'Under Review');
        $transition->execute($actor, $application, 'Approved', 'Registration requirements satisfied');

        $student = $convert->execute($actor, $application);
        $duplicate = $convert->execute($actor, $application);

        $this->assertSame($student->id, $duplicate->id);
        $this->assertSame(1, Student::count());
        $this->assertDatabaseHas('student_enrolments', [
            'student_id' => $student->id,
            'admission_programme_id' => $this->programme->id,
            'academic_session_id' => $this->session->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $student->user_id,
            'email' => $application->applicant->email,
        ]);
    }

    public function test_conversion_of_unapproved_application_is_rejected(): void
    {
        $actor = $this->admissionsUser();
        $application = $this->makeApplication();

        $this->expectException(ValidationException::class);
        app(ConvertApplicationToStudent::class)->execute($actor, $application);
    }

    public function test_unauthorized_user_cannot_convert_application(): void
    {
        $actor = User::factory()->create(['status' => 'active']);
        $actor->assignRole('Student');
        $application = $this->makeApplication();
        app(TransitionApplication::class)->execute(
            $this->admissionsUser(),
            $application,
            'Under Review',
        );
        app(TransitionApplication::class)->execute(
            $this->admissionsUser(),
            $application,
            'Approved',
            'Approved',
        );

        $this->expectException(AuthorizationException::class);
        app(ConvertApplicationToStudent::class)->execute($actor, $application);
    }

    public function test_private_document_download_requires_permission(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('admissions/documents/test.pdf', 'private');

        $application = $this->makeApplication();
        $document = ApplicationDocument::query()->create([
            'application_id' => $application->id,
            'document_type' => 'Supporting document',
            'disk' => 'private',
            'path' => 'admissions/documents/test.pdf',
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'size' => 7,
            'uploaded_at' => now(),
        ]);

        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');

        $this->actingAs($student)
            ->get(route('admissions.documents.download', $document))
            ->assertForbidden();
    }

    private function makeApplication(): Application
    {
        $applicant = ApplicantProfile::query()->create([
            'first_name' => 'Test',
            'last_name' => 'Applicant',
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08000000000',
        ]);

        return Application::query()->create([
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $this->programme->id,
            'academic_session_id' => $this->session->id,
            'reference' => 'KBA-TEST-'.fake()->unique()->lexify('????'),
            'status' => 'Submitted',
            'submitted_at' => now(),
        ]);
    }
}
