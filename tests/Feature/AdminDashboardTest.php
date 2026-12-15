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
            ->assertSeeText('Academy configuration and management')
            ->assertSee(route('admin.academy.profile'))
            ->assertSee(route('admin.academy.session'))
            ->assertSee(route('admin.academy.payment-charges'))
            ->assertSee(route('admin.academy.grade-scale'))
            ->assertSee(route('admin.departments'))
            ->assertSee(route('admin.classrooms'))
            ->assertSee(route('admin.facilitators'))
            ->assertSee(route('admin.admissions.setup'))
            ->assertSee(route('admin.academics.catalog', ['section' => 'programmes']))
            ->assertSeeText('Academy overview')
            ->assertSee('aria-label="Workspace navigation"', false)
            ->assertDontSee('id="site-footer"', false)
            ->assertSeeText('Administration')
            ->assertSeeText('Configuration')
            ->assertSeeText('Academy Profile')
            ->assertSeeText('Academic Session')
            ->assertSeeText('Payment charges')
            ->assertSeeText('Grade Scale')
            ->assertSeeText('Department')
            ->assertSeeText('Classroom')
            ->assertSeeText('Facilitator')
            ->assertSeeText('Finance')
            ->assertSeeText('Staff')
            ->assertSeeText('Students');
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
            ->assertSee(route('student.finance'))
            ->assertSee(route('admissions.applications'))
            ->assertDontSee(route('admin.dashboard'))
            ->assertDontSee(route('instructor.learning'));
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
}
