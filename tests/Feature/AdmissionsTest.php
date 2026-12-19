<?php

namespace Tests\Feature;

use App\Domain\Admissions\Actions\ConvertApplicationToStudent;
use App\Domain\Admissions\Actions\TransitionApplication;
use App\Livewire\Admin\AdmissionsReview;
use App\Livewire\Public\ApplicationForm;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ProgrammeFamily;
use App\Models\Student;
use App\Models\User;
use App\Notifications\Admissions\ApplicationApprovedNotification;
use Database\Seeders\AdmissionProgrammeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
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

    public function test_guest_must_create_or_sign_in_to_start_an_application(): void
    {
        Livewire::test(ApplicationForm::class)
            ->assertSee('Sign in to apply')
            ->assertSee('Create an account');

        $this->get(route('admissions.apply'))
            ->assertRedirect(route('login'));
    }

    public function test_active_academic_session_is_available_in_the_application_initiation_form(): void
    {
        $family = ProgrammeFamily::factory()->create([
            'application_fee' => '5000.00',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ]);
        $programme = AdmissionProgramme::query()->create([
            'name' => 'Computer Studies',
            'code' => 'CS-SESSION',
            'programme_family_id' => $family->id,
            'status' => 'active',
        ]);
        $session = AcademicSession::query()->create([
            'name' => '2027/2028',
            'code' => 'SESSION-2027-28',
            'starts_on' => '2027-09-01',
            'ends_on' => '2028-07-31',
            'is_current' => true,
            'status' => 'active',
        ]);
        $user = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($user)
            ->test(ApplicationForm::class)
            ->assertSee('2027/2028')
            ->assertSee($family->name)
            ->set('programmeFamilyId', $family->id)
            ->assertSee($programme->name);

        $this->assertModelExists($session);
    }

    public function test_candidate_status_is_only_visible_to_the_owning_account(): void
    {
        $application = $this->makeApplication();

        $this->get(route('admissions.application-status', $application->reference))
            ->assertRedirect(route('login'));

        $this->actingAs($application->user)
            ->get(route('admissions.application-status', $application->reference))
            ->assertOk()
            ->assertSee($application->status);

        $otherUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($otherUser)
            ->get(route('admissions.application-status', $application->reference))
            ->assertNotFound();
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

    public function test_a_candidate_cannot_open_another_applicants_application_form(): void
    {
        $application = $this->makeApplication();
        $application->update(['status' => 'In Progress']);
        $otherUser = User::factory()->create(['status' => 'active']);

        $this->actingAs($otherUser)
            ->get(route('admissions.application.edit', $application))
            ->assertNotFound();
    }

    public function test_application_status_tracking_requires_the_owning_account(): void
    {
        $application = $this->makeApplication();

        $this->get(route('admissions.application-status', $application->reference))
            ->assertRedirect(route('login'));

        $this->actingAs($application->user)
            ->get(route('admissions.application-status', $application->reference))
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

    public function test_admissions_officer_can_view_and_update_an_application_from_review_screen(): void
    {
        Notification::fake();
        $actor = $this->admissionsUser();
        $application = $this->makeApplication();

        $this->actingAs($actor)
            ->get(route('admin.admissions'))
            ->assertOk()
            ->assertSeeText($application->reference);

        Livewire::actingAs($actor)
            ->test(AdmissionsReview::class)
            ->assertSeeText('View')
            ->call('viewApplication', $application->id)
            ->assertSet('applicationId', $application->id)
            ->assertSeeText('Personal information')
            ->assertSeeText('Test Applicant')
            ->set('actionStatus', 'Under Review')
            ->call('updateApplicationStatus')
            ->assertHasNoErrors()
            ->assertSeeText('Application status updated.')
            ->assertSeeText('Under Review')
            ->assertSet('applicationId', $application->id)
            ->set('actionStatus', 'Approved')
            ->set('reason', 'Application meets admission requirements')
            ->call('updateApplicationStatus')
            ->assertHasNoErrors()
            ->assertSeeText('Application status updated.')
            ->assertSeeText('Approved');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'Approved',
            'reviewed_by' => $actor->id,
        ]);
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'from_status' => 'Submitted',
            'to_status' => 'Under Review',
            'actor_id' => $actor->id,
        ]);
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'from_status' => 'Under Review',
            'to_status' => 'Approved',
            'reason' => 'Application meets admission requirements',
            'actor_id' => $actor->id,
        ]);
    }

    public function test_direct_approval_from_submitted_status_shows_transition_error(): void
    {
        $actor = $this->admissionsUser();
        $application = $this->makeApplication();

        Livewire::actingAs($actor)
            ->test(AdmissionsReview::class)
            ->call('viewApplication', $application->id)
            ->set('actionStatus', 'Approved')
            ->set('reason', 'Application meets admission requirements')
            ->call('updateApplicationStatus')
            ->assertHasErrors('status')
            ->assertSeeText('Cannot transition from Submitted to Approved.');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'Submitted',
        ]);
    }

    public function test_admin_can_convert_an_approved_application_from_the_review_page(): void
    {
        Notification::fake();
        $actor = $this->admissionsUser();
        $application = $this->makeApplication();
        app(TransitionApplication::class)->execute($actor, $application, 'Under Review');
        app(TransitionApplication::class)->execute($actor, $application, 'Approved', 'Approved');

        Livewire::actingAs($actor)
            ->test(AdmissionsReview::class)
            ->call('viewApplication', $application->id)
            ->assertSeeText('Convert to student')
            ->call('convertApplicationToStudent')
            ->assertHasNoErrors()
            ->assertSeeText('registered.')
            ->assertSeeText('Registered as');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'Approved',
        ]);
        $this->assertDatabaseHas('students', [
            'application_id' => $application->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('student_enrolments', [
            'admission_programme_id' => $this->programme->id,
            'academic_session_id' => $this->session->id,
            'status' => 'active',
        ]);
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
            'phone' => $application->applicant->phone,
        ]);
    }

    public function test_approval_dispatches_email_and_sms_admission_notice(): void
    {
        Notification::fake();
        $actor = $this->admissionsUser();
        $application = $this->makeApplication();
        $application->update([
            'status' => 'Under Review',
            'training_duration_weeks' => 12,
        ]);

        app(TransitionApplication::class)->execute(
            $actor,
            $application,
            'Approved',
            'Registration requirements satisfied',
        );

        Notification::assertSentOnDemand(
            ApplicationApprovedNotification::class,
            fn (
                ApplicationApprovedNotification $notification,
                array $channels,
                AnonymousNotifiable $notifiable,
            ): bool => $notification->application->is($application)
                && $channels === ['mail', 'sms']
                && $notifiable->routes['mail'] === $application->applicant->email
                && $notifiable->routes['sms'] === $application->applicant->phone,
        );

        $notification = new ApplicationApprovedNotification($application->refresh());
        $mail = $notification->toMail(new AnonymousNotifiable);
        $sms = $notification->toSms(new AnonymousNotifiable);

        $this->assertStringContainsString('Admission Approved', $mail->subject);
        $this->assertStringContainsString($this->programme->name, implode(' ', $mail->introLines));
        $this->assertStringContainsString('12 weeks', implode(' ', $mail->introLines));
        $this->assertStringContainsString('make the required payment', implode(' ', $mail->introLines));
        $this->assertStringContainsString('download the required documents', implode(' ', $mail->introLines));
        $this->assertStringContainsString('Proceed to accept admission, make payment', $sms);
    }

    public function test_approval_sms_uses_the_user_phone_when_the_applicant_phone_is_blank(): void
    {
        Notification::fake();
        $actor = $this->admissionsUser();
        $application = $this->makeApplication();
        $application->applicant->update(['phone' => '']);
        $application->user->update(['phone' => '0816 246 3010']);
        $application->update(['status' => 'Under Review']);

        app(TransitionApplication::class)->execute(
            $actor,
            $application,
            'Approved',
            'Registration requirements satisfied',
        );

        Notification::assertSentOnDemand(
            ApplicationApprovedNotification::class,
            fn (
                ApplicationApprovedNotification $notification,
                array $channels,
                AnonymousNotifiable $notifiable,
            ): bool => $notification->application->is($application)
                && $notifiable->routes['sms'] === '0816 246 3010'
                && in_array('sms', $channels, true),
        );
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
        $user = User::factory()->create(['status' => 'active']);
        $applicant = ApplicantProfile::query()->create([
            'first_name' => 'Test',
            'last_name' => 'Applicant',
            'email' => $user->email,
            'phone' => '08000000000',
            'user_id' => $user->id,
        ]);

        return Application::query()->create([
            'user_id' => $user->id,
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $this->programme->id,
            'academic_session_id' => $this->session->id,
            'reference' => 'KBA-TEST-'.fake()->unique()->lexify('????'),
            'status' => 'Submitted',
            'submitted_at' => now(),
        ]);
    }
}
