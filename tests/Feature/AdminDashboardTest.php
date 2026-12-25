<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_open_the_configuration_dashboard(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Academic overview')
            ->assertSee(route('dashboard'))
            ->assertSee(route('admin.reports'))
            ->assertDontSeeText('Administration dashboard')
            ->assertDontSeeText('Academy configuration and management')
            ->assertDontSeeText('People and facilities')
            ->assertDontSeeText('Configuration and settings')
            ->assertDontSeeText('Dashboard and reports')
            ->assertDontSeeText('Apply filters')
            ->assertDontSeeText('Enrolment register')
            ->assertSee('wire:key="report-programmes"', false)
            ->assertSee('wire:key="report-courses"', false)
            ->assertSee('wire:key="report-students"', false)
            ->assertSee('wire:key="report-certificates"', false)
            ->assertSee('wire:key="report-classrooms"', false)
            ->assertSee('wire:key="report-facilitators"', false)
            ->assertSee('wire:key="report-applications"', false)
            ->assertSee('wire:key="report-admissions"', false)
            ->assertDontSee('wire:key="report-enrolments"', false)
            ->assertDontSee('wire:key="report-payments"', false)
            ->assertDontSee('wire:key="report-finance"', false)
            ->assertDontSee('wire:key="report-attendance"', false)
            ->assertDontSee('wire:key="report-assessments"', false)
            ->assertDontSee('wire:key="report-learning"', false)
            ->assertSee('id="workspace-sidebar"', false)
            ->assertSee('aria-controls="workspace-sidebar"', false)
            ->assertSee('aria-label="Toggle navigation"', false)
            ->assertSee('transition-transform', false)
            ->assertSee('class="ml-auto"', false)
            ->assertSee('aria-label="Sign out"', false)
            ->assertSee(route('admin.academy.profile'))
            ->assertSee(route('admin.academy.session'))
            ->assertSee(route('admin.academy.payment-charges'))
            ->assertSee(route('admin.academy.grade-scale'))
            ->assertSee(route('admin.departments'))
            ->assertSee(route('admin.classrooms'))
            ->assertSee(route('admin.facilitators'))
            ->assertSee(route('alignex.admin.dashboard'))
            ->assertSee(route('admin.results'))
            ->assertSee(route('admin.admissions'))
            ->assertSee(route('admin.admissions.setup'))
            ->assertSee(route('admin.academics.catalog', ['section' => 'programmes']))
            ->assertSeeText('Academic overview')
            ->assertSee('aria-label="Workspace navigation"', false)
            ->assertDontSee('id="site-footer"', false)
            ->assertSeeText('Administration')
            ->assertSeeText('Configuration')
            ->assertSeeText('Applications')
            ->assertSeeText('Results')
            ->assertSeeText('Admissions')
            ->assertSeeText('Academy Profile')
            ->assertSeeText('Academic Session')
            ->assertSeeText('Payment charges')
            ->assertSeeText('Grade Scale')
            ->assertSeeText('Department')
            ->assertSeeText('Classroom')
            ->assertSeeText('Facilitator')
            ->assertSeeText('Exam dashboard')
            ->assertSeeText('Finance')
            ->assertSeeText('Attendance')
            ->assertSeeText('Learning management')
            ->assertSee(route('admin.finance.payments'))
            ->assertSee(route('admin.finance.invoices'))
            ->assertDontSeeText('Staff')
            ->assertDontSeeText('Staff reports')
            ->assertSeeText('Students');
    }

    public function test_admin_can_open_detailed_reports_separately_from_academic_overview(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSeeText('Dashboard and reports')
            ->assertSeeText('Apply filters')
            ->assertSee('wire:key="report-payments"', false);
    }

    public function test_student_navigation_shows_finance_and_student_menus_without_staff_or_admin_links(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSeeText('Finance')
            ->assertSeeText('My applications')
            ->assertDontSeeText('Students')
            ->assertDontSeeText('Exam dashboard')
            ->assertDontSee(route('alignex.admin.dashboard'))
            ->assertSee(route('student.finance'))
            ->assertSee(route('admissions.applications'))
            ->assertDontSee(route('admin.dashboard'))
            ->assertDontSee(route('instructor.learning'));
    }

    public function test_instructor_sees_attendance_and_learning_under_administration_without_admin_reports(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $instructor = User::factory()->create(['status' => 'active']);
        $instructor->assignRole('Instructor');

        $this->actingAs($instructor)
            ->get(route('instructor.dashboard'))
            ->assertOk()
            ->assertSeeText('Administration')
            ->assertSeeText('Attendance')
            ->assertSeeText('Learning management')
            ->assertSee(route('instructor.attendance'))
            ->assertSee(route('instructor.learning'))
            ->assertSee(route('instructor.reports'))
            ->assertDontSeeText('Exam dashboard')
            ->assertDontSee(route('alignex.admin.dashboard'))
            ->assertDontSee(route('admin.reports'))
            ->assertDontSeeText('Staff');
    }

    public function test_guest_layout_keeps_the_public_footer(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="site-footer"', false)
            ->assertSee('aria-label="Main navigation"', false)
            ->assertSee(asset('images/kernelbridge-academy-logo.jpg'), false)
            ->assertSee(route('home').'#pathways')
            ->assertSee(route('home').'#experience')
            ->assertSee(route('home').'#about')
            ->assertDontSee('<summary', false);
    }

    public function test_authenticated_welcome_page_keeps_public_layout_without_workspace_sidebar(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSeeText('Build digital skills.')
            ->assertSee('id="site-footer"', false)
            ->assertSee('aria-label="Main navigation"', false)
            ->assertDontSee('<summary', false)
            ->assertSeeText('Notifications')
            ->assertSeeText('Sign out')
            ->assertDontSee('aria-label="Workspace navigation"', false);
    }

    public function test_guest_auth_layout_uses_the_academy_logo_favicon(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(asset('images/kernelbridge-academy-logo.jpg'), false);
    }

    public function test_support_officer_does_not_see_an_empty_students_menu(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $supportOfficer = User::factory()->create(['status' => 'active']);
        $supportOfficer->assignRole('Support Officer');

        $this->actingAs($supportOfficer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSeeText('Students')
            ->assertDontSee(route('admin.admissions'));
    }

    public function test_certificate_screens_have_separate_navigation_and_content(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $registrar = User::factory()->create(['status' => 'active']);
        $registrar->assignRole('Registrar');

        $this->actingAs($registrar)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Certificates')
            ->assertSeeText('Templates')
            ->assertSeeText('Issue')
            ->assertSeeText('Waiver')
            ->assertSeeText('Revoke')
            ->assertSeeText('Register')
            ->assertSee(route('admin.certificates.templates'))
            ->assertSee(route('admin.certificates.issue'))
            ->assertSee(route('admin.certificates.waiver'))
            ->assertSee(route('admin.certificates.revoke'))
            ->assertDontSeeText('Certificate management');

        $pages = [
            ['admin.certificates.templates', 'Create a certificate template', 'Issue certificate'],
            ['admin.certificates.issue', 'Check eligibility and issue', 'Create a certificate template'],
            ['admin.certificates.waiver', 'Record a financial waiver', 'Revoke an issued certificate'],
            ['admin.certificates.revoke', 'Revoke an issued certificate', 'Record a financial waiver'],
            ['admin.certificates', 'Certificate register', 'Check eligibility and issue'],
        ];

        foreach ($pages as [$route, $visibleContent, $hiddenContent]) {
            $this->get(route($route))
                ->assertOk()
                ->assertSeeText($visibleContent)
                ->assertDontSeeText($hiddenContent);
        }
    }

    public function test_certificate_issue_screen_is_available_without_register_or_management_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $financeOfficer = User::factory()->create(['status' => 'active']);
        $financeOfficer->assignRole('Finance Officer');
        $financeOfficer->givePermissionTo('certificates.issue');

        $this->actingAs($financeOfficer)
            ->get(route('admin.certificates.issue'))
            ->assertOk()
            ->assertSeeText('Issue certificate')
            ->assertSee(route('admin.certificates.issue'))
            ->assertDontSee(route('admin.certificates.templates'))
            ->assertDontSee(route('admin.certificates.waiver'))
            ->assertDontSee(route('admin.certificates.revoke'))
            ->assertDontSee('href="'.route('admin.certificates').'"', false)
            ->assertDontSeeText('Register');

        $this->get(route('admin.certificates.templates'))->assertForbidden();
    }
}
