<?php

namespace Tests\Feature;

use App\Livewire\Admin\FacilitatorConfiguration;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class FacilitatorConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_create_facilitator_account_and_send_verification_email(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');

        Livewire::actingAs($admin)
            ->test(FacilitatorConfiguration::class)
            ->set('name', 'Facilitator One')
            ->set('email', '  FACILITATOR@example.com ')
            ->call('createFacilitator')
            ->assertHasNoErrors()
            ->assertSee('Facilitator account created.');

        $facilitator = User::query()->where('email', 'facilitator@example.com')->firstOrFail();
        $this->assertSame('active', $facilitator->status);
        $this->assertTrue($facilitator->hasRole('Instructor'));
        $this->assertDatabaseHas('activity_audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'facilitator.created',
            'subject_type' => User::class,
            'subject_id' => $facilitator->id,
        ]);
        Notification::assertSentTo($facilitator, VerifyEmail::class);
    }

    public function test_facilitator_list_excludes_non_instructors(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $facilitator = User::factory()->create(['name' => 'Teaching Facilitator']);
        $facilitator->assignRole('Instructor');
        $student = User::factory()->create(['name' => 'Learner Account']);
        $student->assignRole('Student');

        Livewire::actingAs($admin)
            ->test(FacilitatorConfiguration::class)
            ->assertSeeText('Teaching Facilitator')
            ->assertDontSeeText('Learner Account');
    }

    public function test_duplicate_email_is_rejected_without_creating_facilitator(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $existingUser = User::factory()->create(['email' => 'existing@example.com']);
        $existingUser->assignRole('Applicant');

        Livewire::actingAs($admin)
            ->test(FacilitatorConfiguration::class)
            ->set('name', 'Duplicate Facilitator')
            ->set('email', 'EXISTING@example.com')
            ->call('createFacilitator')
            ->assertHasErrors(['email' => ['unique']]);

        $this->assertDatabaseMissing('users', ['name' => 'Duplicate Facilitator']);
    }

    public function test_user_without_users_manage_permission_cannot_open_facilitator_screen(): void
    {
        $registrar = User::factory()->create(['status' => 'active']);
        $registrar->assignRole('Registrar');

        $this->actingAs($registrar)
            ->get(route('admin.facilitators'))
            ->assertForbidden();
    }
}
