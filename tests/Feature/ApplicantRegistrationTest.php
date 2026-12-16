<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_and_signs_in_an_applicant_account(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Notification::fake();
        $this->withSession([]);

        Livewire::test(Register::class)
            ->set('firstName', 'Ada')
            ->set('lastName', 'Lovelace')
            ->set('email', '  ADA@example.com ')
            ->set('password', 'correct-horse-battery')
            ->set('passwordConfirmation', 'correct-horse-battery')
            ->call('register')
            ->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'ada@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Ada Lovelace', $user->name);
        $this->assertSame('active', $user->status);
        $this->assertTrue($user->hasRole('Applicant'));
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_applicant_must_verify_email_before_accessing_admissions_and_can_resume_after_verification(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Notification::fake();
        $user = User::factory()->unverified()->create(['status' => 'active']);
        $this->actingAs($user);

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('Verify your email to continue to your application');

        $this->get(route('admissions.apply'))
            ->assertRedirect(route('verification.notice'));

        $this->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'));
        Notification::assertSentTo($user, VerifyEmail::class);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addHour(),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );

        $this->get($verificationUrl)
            ->assertRedirect(route('admissions.apply'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get(route('admissions.apply'))->assertOk();
    }

    public function test_unverified_applicant_is_sent_to_the_verification_notice_after_login(): void
    {
        $user = User::factory()->unverified()->create(['status' => 'active']);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('verification.notice'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_duplicate_account_email_is_rejected_without_creating_another_user(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['email' => 'existing@example.com']);

        Livewire::test(Register::class)
            ->set('firstName', 'New')
            ->set('lastName', 'Applicant')
            ->set('email', 'EXISTING@example.com')
            ->set('password', 'correct-horse-battery')
            ->set('passwordConfirmation', 'correct-horse-battery')
            ->call('register')
            ->assertHasErrors(['email' => 'unique']);

        $this->assertDatabaseCount('users', 1);
        $this->assertModelExists($user);
    }
}
