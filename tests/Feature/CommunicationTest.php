<?php

namespace Tests\Feature;

use App\Domain\Communication\Actions\PublishAnnouncement;
use App\Domain\Communication\Actions\RetryCommunicationDelivery;
use App\Jobs\Communication\DeliverAnnouncementEmail;
use App\Livewire\Admin\CommunicationManager;
use App\Livewire\Shared\NotificationsInbox;
use App\Mail\Communication\AnnouncementMail;
use App\Models\Announcement;
use App\Models\CommunicationDelivery;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class CommunicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_audience_creates_in_app_and_email_deliveries_only_for_active_students(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');
        $inactiveStudent = User::factory()->create(['status' => 'suspended']);
        $inactiveStudent->assignRole('Student');
        $instructor = User::factory()->create(['status' => 'active']);
        $instructor->assignRole('Instructor');
        $announcement = Announcement::query()->create([
            'author_id' => $admin->id,
            'title' => 'Student notice',
            'body' => 'A student-only announcement.',
            'audience_type' => 'students',
        ]);
        Queue::fake();

        app(PublishAnnouncement::class)->execute($admin, $announcement);

        $this->assertSame(2, CommunicationDelivery::query()->count());
        $this->assertDatabaseHas('communication_deliveries', [
            'announcement_id' => $announcement->id,
            'user_id' => $student->id,
            'channel' => 'in_app',
            'status' => 'delivered',
        ]);
        $this->assertDatabaseHas('communication_deliveries', [
            'announcement_id' => $announcement->id,
            'user_id' => $student->id,
            'channel' => 'email',
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('communication_deliveries', ['user_id' => $inactiveStudent->id]);
        $this->assertDatabaseMissing('communication_deliveries', ['user_id' => $instructor->id]);
        Queue::assertPushed(
            DeliverAnnouncementEmail::class,
            fn (DeliverAnnouncementEmail $job): bool => CommunicationDelivery::query()
                ->whereKey($job->deliveryId)
                ->where('user_id', $student->id)
                ->where('channel', 'email')
                ->exists(),
        );
    }

    public function test_email_delivery_marks_success_and_manual_retry_resets_failed_state(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $recipient = User::factory()->create(['status' => 'active']);
        $announcement = Announcement::query()->create([
            'author_id' => $admin->id,
            'title' => 'Retry notice',
            'body' => 'Retry this email.',
            'audience_type' => 'all',
            'published_at' => now(),
        ]);
        $delivery = CommunicationDelivery::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $recipient->id,
            'channel' => 'email',
            'status' => 'pending',
        ]);
        Mail::fake();

        (new DeliverAnnouncementEmail($delivery->id))->handle();

        $this->assertDatabaseHas('communication_deliveries', [
            'id' => $delivery->id,
            'status' => 'delivered',
            'attempts' => 1,
        ]);
        Mail::assertSent(AnnouncementMail::class, fn (AnnouncementMail $mail): bool => $mail->announcement->is($announcement));

        $failedRecipient = User::factory()->create(['status' => 'active']);
        $failedDelivery = CommunicationDelivery::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $failedRecipient->id,
            'channel' => 'email',
            'status' => 'processing',
            'attempts' => 5,
        ]);
        (new DeliverAnnouncementEmail($failedDelivery->id))->failed(new RuntimeException('Do not persist this detail'));
        Queue::fake();

        $retried = app(RetryCommunicationDelivery::class)->execute($admin, $failedDelivery->refresh());

        $this->assertSame('pending', $retried->status);
        $this->assertSame(0, $retried->attempts);
        $this->assertNull($retried->last_error);
        Queue::assertPushed(DeliverAnnouncementEmail::class, fn (DeliverAnnouncementEmail $job): bool => $job->deliveryId === $failedDelivery->id);
        $this->assertDatabaseMissing('communication_deliveries', [
            'id' => $failedDelivery->id,
            'last_error' => 'Do not persist this detail',
        ]);
    }

    public function test_announcement_email_escapes_user_supplied_message_content(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $author = User::factory()->create(['status' => 'active']);
        $announcement = Announcement::query()->create([
            'author_id' => $author->id,
            'title' => 'Safe notice',
            'body' => "O'Reilly <script>alert('xss')</script>",
            'audience_type' => 'all',
        ]);

        $rendered = (new AnnouncementMail($announcement))->render();

        $this->assertStringContainsString('&lt;script&gt;', $rendered);
        $this->assertStringNotContainsString("<script>alert('xss')</script>", $rendered);
    }

    public function test_only_delivery_recipient_can_mark_their_announcement_as_read(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $author = User::factory()->create(['status' => 'active']);
        $announcement = Announcement::query()->create([
            'author_id' => $author->id,
            'title' => 'Inbox notice',
            'body' => 'Private to one recipient.',
            'audience_type' => 'all',
            'published_at' => now(),
        ]);
        $owner = User::factory()->create(['status' => 'active']);
        $otherUser = User::factory()->create(['status' => 'active']);
        $delivery = CommunicationDelivery::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $otherUser->id,
            'channel' => 'in_app',
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        Livewire::actingAs($owner)
            ->test(NotificationsInbox::class)
            ->call('markRead', $delivery->id);

        $this->assertNull($delivery->refresh()->read_at);
    }

    public function test_empty_audience_does_not_leave_an_unpublished_announcement(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');

        Livewire::actingAs($admin)
            ->test(CommunicationManager::class)
            ->set('title', 'Empty audience')
            ->set('body', 'No active students are available.')
            ->set('audienceType', 'students')
            ->call('publish')
            ->assertHasErrors('audience');

        $this->assertDatabaseCount('announcements', 0);
        $this->assertDatabaseCount('communication_deliveries', 0);
    }
}
