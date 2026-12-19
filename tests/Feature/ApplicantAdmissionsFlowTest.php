<?php

namespace Tests\Feature;

use App\Domain\Admissions\Actions\SaveApplication;
use App\Domain\Admissions\Actions\StartApplication;
use App\Domain\Finance\Actions\GenerateApplicationInvoice;
use App\Livewire\Public\ApplicationForm;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Payment;
use App\Models\ProgrammeFamily;
use App\Models\ProgrammeSkill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicantAdmissionsFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_invoice_includes_gateway_and_academy_vat(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $family->update(['application_fee' => '3000.00', 'fee_currency' => 'NGN']);
        $application = app(StartApplication::class)->execute(
            $user,
            $family->id,
            $programme->id,
            $session->id,
        );

        $invoice = app(GenerateApplicationInvoice::class)->execute($user, $application);

        $this->assertSame('3000.00', $invoice->subtotal);
        $this->assertSame('60.00', $invoice->gateway_charge);
        $this->assertSame('4.50', $invoice->gateway_vat);
        $this->assertSame('64.50', $invoice->transaction_charges);
        $this->assertSame('600.00', $invoice->academy_profit);
        $this->assertSame('45.00', $invoice->academy_vat);
        $this->assertSame('3109.50', $invoice->total);
        $this->assertSame('3109.50', $invoice->balance);
        $this->assertSame('application', $invoice->invoice_type);
        $this->assertSame($application->id, $invoice->application_id);
    }

    public function test_guardian_application_views_and_payment_history_respect_own_and_child_context(): void
    {
        $guardian = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $ownProfile = ApplicantProfile::query()->create([
            'user_id' => $guardian->id,
            'is_managed' => false,
            'first_name' => 'Guardian',
            'last_name' => 'User',
            'email' => $guardian->email,
            'phone' => '08000000000',
        ]);
        $child = ApplicantProfile::query()->create([
            'guardian_user_id' => $guardian->id,
            'is_managed' => true,
            'first_name' => 'Child',
            'last_name' => 'One',
            'email' => 'managed+one@example.test',
            'phone' => '08000000001',
        ]);

        $ownApplication = app(StartApplication::class)->execute(
            $guardian,
            $family->id,
            $programme->id,
            $session->id,
        );
        $ownApplication->update(['applicant_profile_id' => $ownProfile->id]);
        Payment::query()->create([
            'provider' => 'flutterwave',
            'provider_reference' => 'KBA-OWN-PAYMENT',
            'idempotency_key' => 'own-payment',
            'currency' => 'NGN',
            'amount' => '6500.00',
            'status' => 'successful',
            'application_id' => $ownApplication->id,
        ]);

        $childApplication = app(StartApplication::class)->execute(
            $guardian,
            $family->id,
            $programme->id,
            $session->id,
            $child->id,
        );
        Payment::query()->create([
            'provider' => 'flutterwave',
            'provider_reference' => 'KBA-CHILD-PAYMENT',
            'idempotency_key' => 'child-payment',
            'currency' => 'NGN',
            'amount' => '6500.00',
            'status' => 'successful',
            'application_id' => $childApplication->id,
        ]);

        $this->actingAs($guardian)
            ->get(route('admissions.applications'))
            ->assertOk()
            ->assertSee($ownApplication->reference)
            ->assertDontSee($childApplication->reference);

        $this->actingAs($guardian)
            ->get(route('admissions.payments'))
            ->assertOk()
            ->assertSee('KBA-OWN-PAYMENT')
            ->assertDontSee('KBA-CHILD-PAYMENT');

        session(['managed_applicant_profile_id' => $child->id]);

        $this->actingAs($guardian)
            ->get(route('admissions.applications'))
            ->assertOk()
            ->assertSee($childApplication->reference)
            ->assertDontSee($ownApplication->reference);

        $this->actingAs($guardian)
            ->get(route('admissions.payments'))
            ->assertOk()
            ->assertSee('KBA-CHILD-PAYMENT')
            ->assertDontSee('KBA-OWN-PAYMENT');
    }

    public function test_candidate_invoice_pages_are_scoped_to_the_active_applicant(): void
    {
        $guardian = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $ownProfile = ApplicantProfile::query()->create([
            'user_id' => $guardian->id,
            'is_managed' => false,
            'first_name' => 'Guardian',
            'last_name' => 'User',
            'email' => $guardian->email,
            'phone' => '08000000000',
        ]);
        $child = ApplicantProfile::query()->create([
            'guardian_user_id' => $guardian->id,
            'is_managed' => true,
            'first_name' => 'Child',
            'last_name' => 'One',
            'email' => 'managed+invoice@example.test',
            'phone' => '08000000001',
        ]);
        $ownApplication = app(StartApplication::class)->execute(
            $guardian,
            $family->id,
            $programme->id,
            $session->id,
        );
        $ownApplication->update(['applicant_profile_id' => $ownProfile->id]);
        $ownInvoice = app(GenerateApplicationInvoice::class)->execute($guardian, $ownApplication);

        $childApplication = app(StartApplication::class)->execute(
            $guardian,
            $family->id,
            $programme->id,
            $session->id,
            $child->id,
        );
        $childInvoice = app(GenerateApplicationInvoice::class)->execute($guardian, $childApplication);

        session(['managed_applicant_profile_id' => $child->id]);

        $this->actingAs($guardian)
            ->get(route('admissions.invoices'))
            ->assertOk()
            ->assertSee($childInvoice->invoice_number)
            ->assertDontSee($ownInvoice->invoice_number);
        $this->get(route('admissions.invoices.show', $childInvoice))->assertOk();
        $this->get(route('admissions.invoices.download', $childInvoice))->assertOk();
        $this->get(route('admissions.invoices.show', $ownInvoice))->assertNotFound();
        $this->get(route('admissions.invoices.download', $ownInvoice))->assertNotFound();
        $this->post(route('admissions.invoices.payment', $ownInvoice))->assertNotFound();

        session()->forget('managed_applicant_profile_id');

        $this->get(route('admissions.invoices.show', $childInvoice))->assertNotFound();
    }

    public function test_guardian_can_create_the_same_programme_application_for_two_managed_children(): void
    {
        $guardian = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $firstChild = ApplicantProfile::query()->create([
            'guardian_user_id' => $guardian->id,
            'is_managed' => true,
            'first_name' => 'Child',
            'last_name' => 'One',
            'email' => 'managed+one@example.test',
            'phone' => '08000000001',
        ]);
        $secondChild = ApplicantProfile::query()->create([
            'guardian_user_id' => $guardian->id,
            'is_managed' => true,
            'first_name' => 'Child',
            'last_name' => 'Two',
            'email' => 'managed+two@example.test',
            'phone' => '08000000002',
        ]);

        $first = app(StartApplication::class)->execute(
            $guardian,
            $family->id,
            $programme->id,
            $session->id,
            $firstChild->id,
        );
        $second = app(StartApplication::class)->execute(
            $guardian,
            $family->id,
            $programme->id,
            $session->id,
            $secondChild->id,
        );

        $this->assertSame($firstChild->id, $first->applicant_profile_id);
        $this->assertSame($secondChild->id, $second->applicant_profile_id);
        $this->assertNotSame($first->id, $second->id);
        $this->assertDatabaseCount('applications', 2);
    }

    public function test_guardian_can_register_and_switch_to_a_managed_child_profile(): void
    {
        $guardian = User::factory()->create([
            'name' => 'Guardian User',
            'status' => 'active',
        ]);

        Livewire::actingAs($guardian)
            ->test('guardian.children-manager')
            ->set('child.first_name', 'Kid')
            ->set('child.last_name', 'One')
            ->set('child.date_of_birth', '2012-01-01')
            ->set('child.phone', '08000000000')
            ->set('child.address', 'Lagos, Nigeria')
            ->call('registerChild')
            ->assertHasNoErrors();

        $child = ApplicantProfile::query()
            ->where('guardian_user_id', $guardian->id)
            ->where('is_managed', true)
            ->firstOrFail();

        Livewire::actingAs($guardian)
            ->test('guardian.children-manager')
            ->call('switchChild', $child->id)
            ->assertRedirect(route('admissions.applications'));

        Livewire::actingAs($guardian)
            ->test(ApplicationForm::class)
            ->assertSet('personal.first_name', 'Kid')
            ->assertSet('personal.last_name', 'One')
            ->assertSet('personal.date_of_birth', '2012-01-01');
    }

    public function test_application_form_prefills_editable_user_and_applicant_profile_information(): void
    {
        $user = User::factory()->create([
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.test',
            'status' => 'active',
        ]);
        ApplicantProfile::query()->create([
            'user_id' => $user->id,
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => $user->email,
            'phone' => '08000000000',
            'date_of_birth' => '2010-01-01',
            'address' => 'Lagos, Nigeria',
        ]);

        Livewire::actingAs($user)
            ->test(ApplicationForm::class)
            ->assertSet('personal.first_name', 'Ada')
            ->assertSet('personal.last_name', 'Lovelace')
            ->assertSet('personal.date_of_birth', '2010-01-01')
            ->assertSet('contact.phone', '08000000000')
            ->assertSet('contact.address', 'Lagos, Nigeria')
            ->set('personal.first_name', 'Augusta')
            ->assertSet('personal.first_name', 'Augusta');
    }

    public function test_state_selection_limits_lgas_to_the_selected_state(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $application = $this->makeApplicationDraft($user, $family, $programme, $session);
        $application->update(['status' => 'In Progress', 'paid_at' => now()]);

        Livewire::actingAs($user)
            ->test(ApplicationForm::class, ['applicationId' => $application->id])
            ->set('currentStep', 2)
            ->set('contact.state', 'Lagos')
            ->assertSet('contact.local_government_area', '')
            ->assertSee('Ikeja')
            ->set('contact.local_government_area', 'Ikeja')
            ->call('nextStep')
            ->assertSet('currentStep', 3);
    }

    public function test_application_form_shows_one_section_and_supports_save_and_continue_navigation(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $application = $this->makeApplicationDraft($user, $family, $programme, $session);
        $application->update(['status' => 'In Progress', 'paid_at' => now()]);

        Livewire::actingAs($user)
            ->test(ApplicationForm::class, ['applicationId' => $application->id])
            ->assertSet('currentStep', 1)
            ->assertSee('1. Personal information')
            ->assertDontSee('2. Contact information')
            ->set('personal.first_name', 'Ada')
            ->set('personal.last_name', 'Lovelace')
            ->set('personal.date_of_birth', '2010-01-01')
            ->set('personal.gender', 'Female')
            ->set('personal.nationality', 'Nigerian')
            ->call('saveAndContinue')
            ->assertSet('currentStep', 2)
            ->assertSee('2. Contact information')
            ->assertDontSee('1. Personal information')
            ->call('previousStep')
            ->assertSet('currentStep', 1)
            ->assertSee('Previous')
            ->assertSee('Save draft')
            ->assertSee('Save and continue')
            ->assertSee('Next');
    }

    public function test_one_account_can_apply_for_another_programme_but_reuses_its_own_draft(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $family = ProgrammeFamily::factory()->create(['application_fee' => '6500.00']);
        $firstProgramme = $this->createProgramme($family, 'Certificate in Computing', 'CERT-COMP');
        $secondProgramme = $this->createProgramme($family, 'Diploma in Computing', 'DIP-COMP');
        $session = $this->createSession();
        $startApplication = app(StartApplication::class);

        $first = $startApplication->execute($user, $family->id, $firstProgramme->id, $session->id);
        $resumed = $startApplication->execute($user, $family->id, $firstProgramme->id, $session->id);
        $second = $startApplication->execute($user, $family->id, $secondProgramme->id, $session->id);
        $family->update(['application_fee' => '8000.00']);

        $this->assertSame($first->id, $resumed->id);
        $this->assertSame('6500.00', $first->refresh()->application_fee);
        $this->assertSame($user->id, $second->user_id);
        $this->assertSame($secondProgramme->id, $second->admission_programme_id);
        $this->assertDatabaseCount('applications', 2);
    }

    public function test_paid_candidate_can_save_and_resume_an_incomplete_application_draft(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $application = $this->makeApplicationDraft($user, $family, $programme, $session);
        $application->update(['status' => 'In Progress', 'paid_at' => now()]);
        $legacyCourse = Course::query()->create([
            'name' => 'Legacy Course',
            'code' => 'LEGACY-COURSE',
            'status' => 'active',
        ]);
        $legacyModule = CourseModule::query()->create([
            'course_id' => $legacyCourse->id,
            'title' => 'Legacy Module',
            'status' => 'active',
        ]);
        $application->modules()->attach($legacyModule->id, ['tuition_amount' => '500.00']);

        $this->actingAs($user);
        Livewire::test(ApplicationForm::class, ['applicationId' => $application->id])
            ->set('personal.first_name', 'Ada')
            ->call('saveDraft')
            ->assertHasNoErrors();

        Livewire::test(ApplicationForm::class, ['applicationId' => $application->id])
            ->assertSet('personal.first_name', 'Ada');

        $this->assertSame('Ada', $application->refresh()->personal_information['first_name']);
        $this->assertNull($application->applicant_profile_id);
        $this->assertDatabaseCount('application_modules', 0);
    }

    public function test_submitting_custom_skills_snapshots_only_the_selected_fee_and_private_documents(): void
    {
        Storage::fake('private');
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $programme->update(['skills_mode' => 'specific']);
        $application = $this->makeApplicationDraft($user, $family, $programme, $session);
        $application->update(['status' => 'In Progress', 'paid_at' => now()]);

        $selectedSkill = ProgrammeSkill::query()->create([
            'admission_programme_id' => $programme->id,
            'name' => 'HTML and CSS',
            'fee_amount' => '125.50',
            'duration_weeks' => 7,
            'status' => 'active',
        ]);
        $unselectedSkill = ProgrammeSkill::query()->create([
            'admission_programme_id' => $programme->id,
            'name' => 'JavaScript',
            'fee_amount' => '300.00',
            'duration_weeks' => 4,
            'status' => 'active',
        ]);

        $this->actingAs($user);
        Livewire::test(ApplicationForm::class, ['applicationId' => $application->id])
            ->set('currentStep', 5)
            ->set('personal.first_name', 'Ada')
            ->set('personal.middle_name', '')
            ->set('personal.last_name', 'Lovelace')
            ->set('personal.date_of_birth', '2010-01-01')
            ->set('personal.gender', 'Female')
            ->set('personal.nationality', 'Nigerian')
            ->set('contact.phone', '08000000000')
            ->set('contact.alternate_phone', '')
            ->set('contact.address', 'Lagos, Nigeria')
            ->set('contact.state', 'Lagos')
            ->set('contact.local_government_area', 'Ikeja')
            ->set('education.highest_qualification', 'Senior Secondary Certificate')
            ->set('education.institution', 'Example Secondary School')
            ->set('education.graduation_year', '2018')
            ->set('education.qualification_details', '')
            ->set('experience.experience', '')
            ->set('experience.interests', 'Software development')
            ->set('experience.expected_outcome', 'Build practical web applications')
            ->set('guardian.name', 'Grace Lovelace')
            ->set('guardian.relationship', 'Parent')
            ->set('guardian.phone', '08000000001')
            ->set('guardianConsent', true)
            ->set('skillSelectionMode', 'custom')
            ->set('selectedSkillIds', [$selectedSkill->id])
            ->assertSee('7 weeks')
            ->set('studentConsent', true)
            ->set('photo', UploadedFile::fake()->image('photo.png'))
            ->set('ninDocument', UploadedFile::fake()->create('nin.pdf', 100, 'application/pdf'))
            ->set('indigeneDocument', UploadedFile::fake()->create('indigene.pdf', 100, 'application/pdf'))
            ->set('birthCertificate', UploadedFile::fake()->create('birth.pdf', 100, 'application/pdf'))
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admissions.applications'));

        $application->refresh();
        $this->assertSame('Under Review', $application->status);
        $this->assertSame('125.50', $application->tuition_total);
        $this->assertSame($user->id, $application->applicant->user_id);
        $this->assertTrue($application->student_consent);
        $this->assertTrue($application->guardian_consent);
        $this->assertSame('Grace Lovelace', $application->guardian_information['name']);
        $this->assertNotNull($application->consented_at);
        $this->assertSame('NGN', $application->tuition_currency);
        $this->assertSame(7, $application->training_duration_weeks);
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'from_status' => 'In Progress',
            'to_status' => 'Under Review',
            'actor_id' => $user->id,
        ]);
        $this->assertDatabaseHas('application_skills', [
            'application_id' => $application->id,
            'programme_skill_id' => $selectedSkill->id,
            'fee_amount' => '125.50',
            'duration_weeks' => 7,
        ]);
        $acknowledgement = view('admissions.acknowledgement', [
            'application' => $application->load(['family', 'programme', 'session', 'skills']),
        ])->render();
        $this->assertStringContainsString('HTML and CSS', $acknowledgement);
        $this->assertStringContainsString('125.50', $acknowledgement);
        $this->assertStringContainsString('7 weeks', $acknowledgement);
        $this->assertDatabaseMissing('application_skills', [
            'application_id' => $application->id,
            'programme_skill_id' => $unselectedSkill->id,
        ]);
        $selectedSkill->update(['fee_amount' => '500.00', 'duration_weeks' => 10]);
        $this->assertDatabaseHas('application_skills', [
            'application_id' => $application->id,
            'programme_skill_id' => $selectedSkill->id,
            'fee_amount' => '125.50',
            'duration_weeks' => 7,
        ]);
        $this->assertDatabaseCount('application_documents', 4);

        foreach ($application->documents as $document) {
            $this->assertSame('private', $document->disk);
            Storage::disk('private')->assertExists($document->path);
        }
    }

    public function test_general_skills_application_uses_programme_tuition_without_a_skills_step(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $programme->update([
            'skills_mode' => 'general',
            'fee_amount' => '18000.00',
            'fee_currency' => 'USD',
        ]);
        $application = $this->makeApplicationDraft($user, $family, $programme, $session);
        $application->update(['status' => 'In Progress', 'paid_at' => now()]);

        $this->actingAs($user);
        Livewire::test(ApplicationForm::class, ['applicationId' => $application->id])
            ->assertDontSee('Skills selection and programme tuition')
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->set('currentStep', 4)
            ->call('nextStep')
            ->assertSet('currentStep', 6)
            ->call('previousStep')
            ->assertSet('currentStep', 4);

        $this->assertSame('18000.00', $application->refresh()->tuition_total);
        $this->assertSame('USD', $application->tuition_currency);
        $this->assertNull($application->training_duration_weeks);
        $this->assertDatabaseCount('application_skills', 0);
        $this->assertDatabaseCount('application_modules', 0);
    }

    public function test_specific_skills_all_selection_sums_every_active_skill(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $programme->update(['skills_mode' => 'specific']);
        $application = $this->makeApplicationDraft($user, $family, $programme, $session);
        $application->update(['status' => 'In Progress', 'paid_at' => now()]);
        ProgrammeSkill::query()->create([
            'admission_programme_id' => $programme->id,
            'name' => 'Skill One',
            'fee_amount' => '10.25',
            'duration_weeks' => 6,
            'status' => 'active',
        ]);
        ProgrammeSkill::query()->create([
            'admission_programme_id' => $programme->id,
            'name' => 'Skill Two',
            'fee_amount' => '30.75',
            'duration_weeks' => 8,
            'status' => 'active',
        ]);

        $this->actingAs($user);
        Livewire::test(ApplicationForm::class, ['applicationId' => $application->id])
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertSame('41.00', $application->refresh()->tuition_total);
        $this->assertSame(14, $application->training_duration_weeks);
        $this->assertDatabaseCount('application_skills', 2);
        $this->assertDatabaseHas('application_skills', [
            'application_id' => $application->id,
            'duration_weeks' => 6,
        ]);
    }

    public function test_specific_skills_submission_requires_a_duration_for_every_selected_skill(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $programme->update(['skills_mode' => 'specific']);
        $application = $this->makeApplicationDraft($user, $family, $programme, $session);
        $application->update(['status' => 'In Progress', 'paid_at' => now()]);
        $skill = ProgrammeSkill::query()->create([
            'admission_programme_id' => $programme->id,
            'name' => 'Duration pending',
            'fee_amount' => '10.25',
            'duration_weeks' => null,
            'status' => 'active',
        ]);

        try {
            app(SaveApplication::class)->execute($user, $application, [
                'skill_selection_mode' => 'custom',
                'selected_skill_ids' => [$skill->id],
            ], [], true);
            $this->fail('Submission without a configured skill duration should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Configure a training duration for every selected skill before submission.'],
                $exception->errors()['selectedSkillIds'],
            );
        }

        $this->assertSame('In Progress', $application->refresh()->status);
        $this->assertDatabaseCount('application_skills', 0);
    }

    public function test_specific_skills_application_requires_a_selection_before_submission(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $programme->update(['skills_mode' => 'specific']);
        $application = $this->makeApplicationDraft($user, $family, $programme, $session);
        $application->update(['status' => 'In Progress', 'paid_at' => now()]);
        ProgrammeSkill::query()->create([
            'admission_programme_id' => $programme->id,
            'name' => 'Skill One',
            'fee_amount' => '10.25',
            'status' => 'active',
        ]);

        try {
            app(SaveApplication::class)->execute($user, $application, [
                'skill_selection_mode' => 'custom',
                'selected_skill_ids' => [],
            ], [], true);
            $this->fail('Submission without a selected skill should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Select at least one skill or choose all skills.'],
                $exception->errors()['selectedSkillIds'],
            );
        }

        $this->assertSame('In Progress', $application->refresh()->status);
        $this->assertDatabaseCount('application_skills', 0);
    }

    public function test_specific_skills_application_rejects_a_skill_from_another_programme(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $programme->update(['skills_mode' => 'specific']);
        $otherProgramme = AdmissionProgramme::query()->create([
            'name' => 'Other Programme',
            'code' => 'OTHER-PROGRAMME',
            'programme_family_id' => $family->id,
            'status' => 'active',
        ]);
        $foreignSkill = ProgrammeSkill::query()->create([
            'admission_programme_id' => $otherProgramme->id,
            'name' => 'Foreign skill',
            'fee_amount' => '500.00',
            'status' => 'active',
        ]);
        $application = $this->makeApplicationDraft($user, $family, $programme, $session);
        $application->update(['status' => 'In Progress', 'paid_at' => now()]);

        $this->actingAs($user);
        Livewire::test(ApplicationForm::class, ['applicationId' => $application->id])
            ->set('skillSelectionMode', 'custom')
            ->set('selectedSkillIds', [$foreignSkill->id])
            ->call('saveDraft')
            ->assertHasErrors('selectedSkillIds');

        $this->assertDatabaseCount('application_skills', 0);
        $this->assertNull($application->refresh()->tuition_total);
    }

    public function test_submitted_candidate_can_download_acknowledgement_but_another_account_cannot(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        [$family, $programme, $session] = $this->applicationSetup();
        $application = $this->makeApplicationDraft($user, $family, $programme, $session);
        $profile = ApplicantProfile::query()->create([
            'user_id' => $user->id,
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => $user->email,
            'phone' => '08000000000',
        ]);
        $application->update([
            'applicant_profile_id' => $profile->id,
            'personal_information' => [
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
            ],
            'status' => 'Submitted',
            'submitted_at' => now(),
            'application_fee' => '6500.00',
            'fee_currency' => 'NGN',
        ]);

        $this->actingAs($user)
            ->get(route('admissions.application.acknowledgement', $application))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="acknowledgement-'.$application->reference.'.pdf"');

        $otherUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($otherUser)
            ->get(route('admissions.application.acknowledgement', $application))
            ->assertNotFound();
    }

    /**
     * @return array{ProgrammeFamily, AdmissionProgramme, AcademicSession}
     */
    private function applicationSetup(): array
    {
        $family = ProgrammeFamily::factory()->create([
            'application_fee' => '6500.00',
            'fee_currency' => 'NGN',
        ]);
        $programme = $this->createProgramme($family, 'Certificate in Computing', 'CERT-BASE');
        $session = $this->createSession();

        return [$family, $programme, $session];
    }

    private function createProgramme(
        ProgrammeFamily $family,
        string $name,
        string $code,
    ): AdmissionProgramme {
        return AdmissionProgramme::query()->create([
            'name' => $name,
            'code' => $code,
            'programme_family_id' => $family->id,
            'status' => 'active',
        ]);
    }

    private function createSession(): AcademicSession
    {
        return AcademicSession::query()->create([
            'name' => '2026/2027',
            'code' => 'APP-'.fake()->unique()->numerify('####'),
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'is_current' => true,
            'status' => 'active',
        ]);
    }

    private function makeApplicationDraft(
        User $user,
        ProgrammeFamily $family,
        AdmissionProgramme $programme,
        AcademicSession $session,
    ): Application {
        return app(StartApplication::class)->execute(
            $user,
            $family->id,
            $programme->id,
            $session->id,
        );
    }
}
