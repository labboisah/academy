<?php

namespace Tests\Feature;

use App\Domain\Identity\Actions\UpdateAccountStatus;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Models\ActivityAuditLog;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class IdentityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_login_success_redirects_by_role(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('Student');

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_dashboard_route_redirects_each_role_to_its_dashboard(): void
    {
        $roles = [
            'Student' => 'student.dashboard',
            'Instructor' => 'instructor.dashboard',
            'Super Admin' => 'admin.dashboard',
            'Applicant' => 'admissions.applications',
        ];

        foreach ($roles as $role => $routeName) {
            $user = User::factory()->create(['status' => 'active']);
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertRedirect(route($routeName));
        }
    }

    public function test_authenticated_sidebar_replaces_home_and_explore_with_dashboard(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('Applicant');

        $this->actingAs($user)
            ->get(route('admissions.applications'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSeeText('My applications')
            ->assertDontSeeText('Students')
            ->assertDontSee('Explore');
    }

    public function test_invalid_login_is_rejected(): void
    {
        Livewire::test(Login::class)
            ->set('email', 'missing@example.com')
            ->set('password', 'incorrect')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_login_or_use_an_active_session(): void
    {
        $user = User::factory()->create(['status' => 'suspended']);
        $user->assignRole('Student');

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors(['email']);

        $user->update(['status' => 'active']);
        $this->actingAs($user);
        $user->update(['status' => 'suspended']);
        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
    }

    public function test_role_protection_blocks_direct_url_access(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');

        $this->actingAs($student)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('instructor.dashboard'))
            ->assertForbidden();
    }

    public function test_status_change_is_transactional_and_audited(): void
    {
        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->assignRole('Super Admin');

        $target = User::factory()->create(['status' => 'active']);
        $target->assignRole('Student');

        app(UpdateAccountStatus::class)->execute(
            $superAdmin,
            $target,
            'suspended',
            'Policy violation',
        );

        $this->assertSame('suspended', $target->refresh()->status);
        $this->assertDatabaseHas('activity_audit_logs', [
            'actor_id' => $superAdmin->id,
            'action' => 'account.status_changed',
            'subject_type' => User::class,
            'subject_id' => $target->id,
        ]);
    }

    public function test_non_admin_cannot_change_account_status(): void
    {
        $actor = User::factory()->create(['status' => 'active']);
        $actor->assignRole('Student');
        $target = User::factory()->create(['status' => 'active']);

        $this->expectException(AuthorizationException::class);
        app(UpdateAccountStatus::class)->execute($actor, $target, 'suspended');
    }

    public function test_audit_log_view_requires_permission(): void
    {
        ActivityAuditLog::query()->create([
            'action' => 'test.event',
            'subject_type' => null,
            'subject_id' => null,
            'metadata' => [],
        ]);

        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');

        $this->actingAs($student)
            ->get(route('admin.audit'))
            ->assertForbidden();
    }

    public function test_password_reset_view_is_available(): void
    {
        $this->get(route('password.request'))->assertOk();
    }

    public function test_password_reset_request_does_not_disclose_unknown_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $status = 'If an account exists for that email, a password reset link has been sent.';

        $knownEmailRequest = Livewire::test(ForgotPassword::class)
            ->set('email', $user->email)
            ->call('sendResetLink')
            ->assertSet('status', $status);
        $unknownEmailRequest = Livewire::test(ForgotPassword::class)
            ->set('email', 'missing@example.com')
            ->call('sendResetLink')
            ->assertSet('status', $status);

        $this->assertSame($knownEmailRequest->get('status'), $unknownEmailRequest->get('status'));
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_requests_are_rate_limited_per_email_and_ip(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            Livewire::test(ForgotPassword::class)
                ->set('email', $user->email)
                ->call('sendResetLink');
        }

        Livewire::test(ForgotPassword::class)
            ->set('email', $user->email)
            ->call('sendResetLink')
            ->assertHasErrors(['email']);
    }

    public function test_password_reset_requests_are_rate_limited_per_ip(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            Livewire::test(ForgotPassword::class)
                ->set('email', "missing{$attempt}@example.com")
                ->call('sendResetLink');
        }

        Livewire::test(ForgotPassword::class)
            ->set('email', 'another-missing@example.com')
            ->call('sendResetLink')
            ->assertHasErrors(['email']);
    }
}
