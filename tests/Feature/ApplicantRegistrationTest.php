<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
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
            ->set('phone', ' 0816 246 3010 ')
            ->set('password', 'correct-horse-battery')
            ->set('passwordConfirmation', 'correct-horse-battery')
            ->call('register')
            ->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'ada@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Ada Lovelace', $user->name);
        $this->assertSame('0816 246 3010', $user->phone);
        $this->assertSame('active', $user->status);
        $this->assertTrue($user->hasRole('Applicant'));
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_rejects_an_invalid_phone_number(): void
    {
        Livewire::test(Register::class)
            ->set('firstName', 'Ada')
            ->set('lastName', 'Lovelace')
            ->set('email', 'ada@example.test')
            ->set('phone', 'not-a-phone-number')
            ->set('password', 'correct-horse-battery')
            ->set('passwordConfirmation', 'correct-horse-battery')
            ->call('register')
            ->assertHasErrors(['phone'])
            ->assertSeeText('Enter a valid phone number');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_requires_a_phone_number(): void
    {
        Livewire::test(Register::class)
            ->set('firstName', 'Ada')
            ->set('lastName', 'Lovelace')
            ->set('email', 'ada@example.test')
            ->set('password', 'correct-horse-battery')
            ->set('passwordConfirmation', 'correct-horse-battery')
            ->call('register')
            ->assertHasErrors(['phone' => 'required']);

        $this->assertDatabaseCount('users', 0);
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
            ->assertSee('Verify your email to continue to your application')
            ->assertDontSee('workspace-sidebar')
            ->assertSee('Sign out');

        $this->get(route('admissions.apply'))
            ->assertRedirect(route('verification.notice'));

        $this->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'));
        Notification::assertSentTo($user, VerifyEmail::class);

        $notification = Notification::sent($user, VerifyEmail::class)->first();
        $this->assertInstanceOf(VerifyEmail::class, $notification);
        $verificationUrl = $notification->toMail($user)->actionUrl;
        $this->assertIsString($verificationUrl);

        $this->get($verificationUrl)
            ->assertRedirect(route('admissions.apply'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get(route('admissions.apply'))->assertOk();
    }

    public function test_email_verification_link_expires_after_24_hours(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Notification::fake();
        $sentAt = now()->startOfSecond();
        $this->travelTo($sentAt);

        $stillValidUser = User::factory()->unverified()->create(['status' => 'active']);
        $expiredUser = User::factory()->unverified()->create(['status' => 'active']);
        $stillValidUser->sendEmailVerificationNotification();
        $expiredUser->sendEmailVerificationNotification();

        $stillValidNotification = Notification::sent($stillValidUser, VerifyEmail::class)->first();
        $expiredNotification = Notification::sent($expiredUser, VerifyEmail::class)->first();
        $this->assertInstanceOf(VerifyEmail::class, $stillValidNotification);
        $this->assertInstanceOf(VerifyEmail::class, $expiredNotification);

        $stillValidUrl = $stillValidNotification->toMail($stillValidUser)->actionUrl;
        $expiredUrl = $expiredNotification->toMail($expiredUser)->actionUrl;
        $this->assertIsString($stillValidUrl);
        $this->assertIsString($expiredUrl);

        $this->travelTo($sentAt->copy()->addHours(23));
        $this->actingAs($stillValidUser)
            ->get($stillValidUrl)
            ->assertRedirect(route('admissions.apply'));
        $this->assertTrue($stillValidUser->fresh()->hasVerifiedEmail());

        $this->travelTo($sentAt->copy()->addHours(25));
        $this->actingAs($expiredUser)
            ->get($expiredUrl)
            ->assertForbidden();
        $this->assertFalse($expiredUser->fresh()->hasVerifiedEmail());
    }

    public function test_verification_resend_returns_json_confirmation_for_the_interactive_form(): void
    {
        $user = User::factory()->unverified()->create(['status' => 'active']);
        Notification::fake();

        $this->actingAs($user)
            ->postJson(route('verification.send'))
            ->assertOk()
            ->assertJsonPath('message', 'A new verification link has been sent to your email address.');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verification_resend_shows_custom_feedback_when_mail_transport_is_unavailable(): void
    {
        $user = User::factory()->unverified()->create(['status' => 'active']);
        $mailer = \Mockery::mock(Mailer::class);
        $mailer->shouldReceive('send')
            ->twice()
            ->andThrow(new TransportException('SMTP connection timed out'));
        $mailFactory = \Mockery::mock(MailFactory::class);
        $mailFactory->shouldReceive('mailer')
            ->twice()
            ->andReturn($mailer);
        $this->app->instance(MailFactory::class, $mailFactory);
        $this->actingAs($user);

        $this->postJson(route('verification.send'))
            ->assertStatus(503)
            ->assertJsonPath(
                'message',
                'A temporary network or mail-service issue prevented the verification email from being sent. Check your connection and try again.',
            );

        $this->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-link-failed');

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('A temporary network or mail-service issue prevented the verification email from being sent.');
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
