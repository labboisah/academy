<?php

namespace Tests\Feature;

use App\Livewire\Shared\ProfileSettings;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_view_profile_navigation_and_name_initials(): void
    {
        $user = User::factory()->create([
            'name' => 'Ada <img src=x onerror=alert(1)> Lovelace',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertOk()
            ->assertSeeText('My profile')
            ->assertSeeText('Profile')
            ->assertSee('Account options for '.e($user->name), false)
            ->assertSee('>AL<', false)
            ->assertSee(e($user->name), false)
            ->assertDontSee($user->name, false)
            ->assertSee(route('notifications.index'))
            ->assertSee(route('logout'));
    }

    public function test_user_can_update_their_name_email_and_phone_and_email_change_requires_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'phone' => '08000000000',
            'status' => 'active',
        ]);
        UserProfile::query()->create([
            'user_id' => $user->id,
            'phone' => '08000000000',
        ]);

        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->set('name', 'Ada Lovelace')
            ->set('email', ' ADA@example.com ')
            ->set('phone', ' 0816 246 3010 ')
            ->set('currentPassword', 'password')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertSame('Ada Lovelace', $user->name);
        $this->assertSame('ada@example.com', $user->email);
        $this->assertSame('0816 246 3010', $user->phone);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('0816 246 3010', $user->userProfile()->value('phone'));
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertSeeText('Check your new email address to verify it.');
    }

    public function test_sensitive_profile_changes_require_the_current_password(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->set('email', 'changed@example.com')
            ->set('currentPassword', 'incorrect-password')
            ->call('save')
            ->assertHasErrors(['currentPassword' => 'current_password'])
            ->assertSeeText('Your current password is incorrect.');

        $this->assertSame($user->email, $user->refresh()->email);
        $this->assertNotNull($user->email_verified_at);
        Notification::assertNothingSent();
    }

    public function test_user_can_change_password_after_confirming_current_password(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->set('currentPassword', 'password')
            ->set('password', 'new-secure-password')
            ->set('passwordConfirmation', 'new-secure-password')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('new-secure-password', $user->refresh()->password));
    }

    public function test_password_change_requires_a_matching_confirmation(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $originalPassword = $user->password;

        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->set('currentPassword', 'password')
            ->set('password', 'new-secure-password')
            ->set('passwordConfirmation', 'different-password')
            ->call('save')
            ->assertHasErrors(['passwordConfirmation' => 'same']);

        $this->assertSame($originalPassword, $user->refresh()->password);
    }

    public function test_invalid_phone_and_profile_photo_are_rejected_without_saving(): void
    {
        Storage::fake('private');
        $user = User::factory()->create([
            'phone' => '0816 246 3010',
            'status' => 'active',
        ]);

        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->set('phone', 'not-a-phone')
            ->set('avatar', UploadedFile::fake()->create('avatar.pdf', 5, 'application/pdf'))
            ->call('save')
            ->assertHasErrors(['phone', 'avatar']);

        $this->assertSame('0816 246 3010', $user->refresh()->phone);
        $this->assertDatabaseMissing('user_profiles', ['user_id' => $user->id]);
        Storage::disk('private')->assertEmpty();
    }

    public function test_user_can_upload_a_private_profile_photo_that_only_they_can_view(): void
    {
        Storage::fake('private');
        $user = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->set('avatar', UploadedFile::fake()->image('profile.png'))
            ->call('save')
            ->assertHasNoErrors();

        $profile = $user->userProfile()->firstOrFail();
        $this->assertStringStartsWith('user-avatars/'.$user->id.'/', $profile->avatar_path);
        Storage::disk('private')->assertExists($profile->avatar_path);
        $this->actingAs($user)->get(route('profile.avatar'))->assertOk();

        $originalAvatarPath = $profile->avatar_path;
        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->set('name', 'Updated Candidate')
            ->call('save')
            ->assertRedirect(route('profile.edit'));

        Storage::disk('private')->assertExists($originalAvatarPath);
        $this->assertSame($originalAvatarPath, $profile->refresh()->avatar_path);

        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->set('avatar', UploadedFile::fake()->image('replacement.png'))
            ->call('save')
            ->assertRedirect(route('profile.edit'));

        $replacementAvatarPath = $profile->refresh()->avatar_path;
        $this->assertNotSame($originalAvatarPath, $replacementAvatarPath);
        $this->assertIsString($replacementAvatarPath);
        Storage::disk('private')->assertMissing($originalAvatarPath);
        Storage::disk('private')->assertExists($replacementAvatarPath);

        $otherUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($otherUser)->get(route('profile.avatar'))->assertNotFound();
    }

    public function test_profile_and_avatar_routes_require_authentication(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->get(route('profile.avatar'))->assertRedirect(route('login'));
    }
}
