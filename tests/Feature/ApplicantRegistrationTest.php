<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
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
            ->assertRedirect(route('admissions.apply'));

        $user = User::query()->where('email', 'ada@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Ada Lovelace', $user->name);
        $this->assertSame('active', $user->status);
        $this->assertTrue($user->hasRole('Applicant'));
        Notification::assertSentTo($user, VerifyEmail::class);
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
