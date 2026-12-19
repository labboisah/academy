<?php

namespace Tests\Feature;

use App\Domain\Communication\Actions\ManageAnnouncementTemplate;
use App\Domain\Communication\Actions\PublishAnnouncement;
use App\Domain\Communication\Actions\RetryCommunicationDelivery;
use App\Domain\Communication\Actions\SendSms;
use App\Domain\Communication\Data\SmsDeliveryResult;
use App\Domain\Communication\Services\AnnouncementMessageFormatter;
use App\Jobs\Communication\DeliverAnnouncementEmail;
use App\Jobs\Communication\DeliverAnnouncementSms;
use App\Livewire\Admin\CommunicationManager;
use App\Livewire\Shared\NotificationsInbox;
use App\Livewire\Shared\UnreadNotificationBell;
use App\Mail\Communication\AnnouncementMail;
use App\Models\Announcement;
use App\Models\AnnouncementTemplate;
use App\Models\ApplicantProfile;
use App\Models\CommunicationDelivery;
use App\Models\User;
use App\Models\UserProfile;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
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

    public function test_rich_announcement_content_is_sanitized_before_email_and_in_app_rendering(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $recipient = User::factory()->create(['status' => 'active']);
        Queue::fake();

        Livewire::actingAs($admin)
            ->test(CommunicationManager::class)
            ->set('title', 'Formatted notice')
            ->set('body', '<p>Welcome <strong>team</strong>.</p><p><a href="javascript:alert(1)">Unsafe link</a></p><script>alert("bad")</script>')
            ->set('audienceType', 'user')
            ->set('audienceValue', (string) $recipient->id)
            ->call('publish')
            ->assertHasNoErrors();

        $announcement = Announcement::query()->where('title', 'Formatted notice')->firstOrFail();
        $this->assertSame('html', $announcement->message_format);
        $this->assertStringContainsString('<strong>team</strong>', $announcement->body);
        $this->assertStringNotContainsString('<script', $announcement->body);
        $this->assertStringNotContainsString('javascript:', $announcement->body);

        $renderedEmail = (new AnnouncementMail($announcement))->render();
        $this->assertStringContainsString('<strong>team</strong>', $renderedEmail);
        $this->assertStringNotContainsString('<script', $renderedEmail);
        $this->assertStringNotContainsString('javascript:', $renderedEmail);

        $this->actingAs($recipient)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('<strong>team</strong>', false)
            ->assertDontSee('javascript:');
    }

    public function test_announcement_templates_can_be_saved_sanitized_loaded_updated_and_deleted(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $composer = Livewire::actingAs($admin)->test(CommunicationManager::class)
            ->set('templateName', 'Welcome')
            ->set('title', 'Welcome to the academy')
            ->set('body', '<p>Read <strong>this</strong>.</p><script>alert("bad")</script>')
            ->call('saveTemplate')
            ->assertHasNoErrors();

        $template = AnnouncementTemplate::query()->firstOrFail();
        $this->assertSame('html', $template->message_format);
        $this->assertStringContainsString('<strong>this</strong>', $template->body);
        $this->assertStringNotContainsString('<script', $template->body);

        $composer->set('title', 'Updated title')
            ->set('body', '<p>Updated message.</p>')
            ->call('updateTemplate')
            ->assertHasNoErrors();

        $this->assertSame('Updated title', $template->fresh()->title);

        $composer->set('title', '')
            ->set('body', '')
            ->call('loadTemplate')
            ->assertHasNoErrors()
            ->assertSet('title', 'Updated title')
            ->assertSet('body', '<p>Updated message.</p>');

        $composer->set('title', 'Duplicate template')
            ->call('saveTemplate')
            ->assertHasErrors('templateName');
        $this->assertDatabaseCount('announcement_templates', 1);

        $composer->call('deleteTemplate')->assertHasNoErrors();
        $this->assertDatabaseCount('announcement_templates', 0);
    }

    public function test_announcement_attachments_are_emailed_and_only_recipients_or_managers_can_download_them(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('private');
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $recipient = User::factory()->create(['status' => 'active']);
        $otherUser = User::factory()->create(['status' => 'active']);
        Queue::fake();
        Mail::fake();

        Livewire::actingAs($admin)
            ->test(CommunicationManager::class)
            ->set('title', 'Attachment notice')
            ->set('body', '<p>See the attached notice.</p>')
            ->set('audienceType', 'user')
            ->set('audienceValue', (string) $recipient->id)
            ->set('attachments', [UploadedFile::fake()->createWithContent('notice.txt', 'private notice')])
            ->call('publish')
            ->assertHasNoErrors();

        $announcement = Announcement::query()
            ->with('attachments')
            ->where('title', 'Attachment notice')
            ->firstOrFail();
        $attachment = $announcement->attachments->sole();
        Storage::disk('private')->assertExists($attachment->path);

        $delivery = CommunicationDelivery::query()
            ->where('announcement_id', $announcement->id)
            ->where('user_id', $recipient->id)
            ->where('channel', 'email')
            ->firstOrFail();
        (new DeliverAnnouncementEmail($delivery->id))->handle();
        Mail::assertSent(
            AnnouncementMail::class,
            fn (AnnouncementMail $mail): bool => count($mail->attachments()) === 1,
        );

        $this->actingAs($recipient)
            ->get(route('communications.attachments.download', $attachment->uuid))
            ->assertDownload('notice.txt');
        $this->actingAs($otherUser)
            ->get(route('communications.attachments.download', $attachment->uuid))
            ->assertNotFound();
        $this->actingAs($admin)
            ->get(route('communications.attachments.download', $attachment->uuid))
            ->assertDownload('notice.txt');
        Auth::logout();
        $this->get(route('communications.attachments.download', $attachment->uuid))
            ->assertRedirect(route('login'));
    }

    public function test_announcement_uploads_reject_unsupported_and_oversized_attachments(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $composer = Livewire::actingAs($admin)->test(CommunicationManager::class)
            ->set('title', 'Invalid attachments')
            ->set('body', '<p>Test upload validation.</p>')
            ->set('attachments', [UploadedFile::fake()->create('archive.zip', 2, 'application/zip')])
            ->call('publish')
            ->assertHasErrors('attachments.0');

        $composer->set('attachments', [UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf')])
            ->call('publish')
            ->assertHasErrors('attachments.0');
        $this->assertDatabaseCount('announcements', 0);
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

    public function test_notification_bell_counts_only_unread_in_app_deliveries_and_refreshes_after_reading(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $otherUser = User::factory()->create(['status' => 'active']);
        $announcement = Announcement::query()->create([
            'author_id' => $owner->id,
            'title' => 'Unread notice',
            'body' => 'Read this announcement.',
            'audience_type' => 'all',
            'published_at' => now(),
        ]);
        $unreadDelivery = CommunicationDelivery::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $owner->id,
            'channel' => 'in_app',
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);
        $readAnnouncement = Announcement::query()->create([
            'author_id' => $owner->id,
            'title' => 'Read notice',
            'body' => 'This announcement was already read.',
            'audience_type' => 'all',
            'published_at' => now(),
        ]);
        CommunicationDelivery::query()->create([
            'announcement_id' => $readAnnouncement->id,
            'user_id' => $owner->id,
            'channel' => 'in_app',
            'status' => 'delivered',
            'delivered_at' => now(),
            'read_at' => now(),
        ]);
        CommunicationDelivery::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $otherUser->id,
            'channel' => 'in_app',
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);
        CommunicationDelivery::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $owner->id,
            'channel' => 'sms',
            'status' => 'pending',
        ]);

        Livewire::actingAs($owner)
            ->test(UnreadNotificationBell::class)
            ->assertSee('Notifications, 1 unread');

        Livewire::actingAs($owner)
            ->test(NotificationsInbox::class)
            ->call('markRead', $unreadDelivery->id)
            ->assertDispatched('in-app-notifications-updated');

        $this->assertNotNull($unreadDelivery->refresh()->read_at);
        Livewire::actingAs($owner)
            ->test(UnreadNotificationBell::class)
            ->assertSee('Notifications, 0 unread')
            ->assertDontSee('99+');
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

    public function test_individual_sms_announcement_targets_only_the_selected_active_user(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $recipient = User::factory()->create([
            'name' => 'Individual Recipient',
            'status' => 'active',
        ]);
        UserProfile::query()->create([
            'user_id' => $recipient->id,
            'phone' => '0816 246 3010',
        ]);
        $anotherRecipient = User::factory()->create([
            'name' => 'Another Recipient',
            'status' => 'active',
        ]);
        UserProfile::query()->create([
            'user_id' => $anotherRecipient->id,
            'phone' => '0803 000 0000',
        ]);
        $inactiveUser = User::factory()->create([
            'name' => 'Individual Recipient Suspended',
            'status' => 'suspended',
        ]);
        Queue::fake();
        $this->configureSms();

        Livewire::actingAs($admin)
            ->test(CommunicationManager::class)
            ->set('audienceType', 'user')
            ->set('recipientSearch', 'Individual Recipient')
            ->assertSee($recipient->email)
            ->assertDontSee($inactiveUser->email)
            ->set('audienceValue', (string) $recipient->id)
            ->set('title', 'Individual SMS')
            ->set('body', 'A private announcement.')
            ->set('deliveryChannel', 'sms')
            ->call('publish')
            ->assertHasNoErrors()
            ->assertSee('SMS delivery was queued or attempted for 1 user.');

        $announcement = Announcement::query()->where('title', 'Individual SMS')->firstOrFail();
        $this->assertSame('user', $announcement->audience_type);
        $this->assertSame((string) $recipient->id, $announcement->audience_value);
        $this->assertDatabaseHas('communication_deliveries', [
            'announcement_id' => $announcement->id,
            'user_id' => $recipient->id,
            'channel' => 'in_app',
            'status' => 'delivered',
        ]);
        $this->assertDatabaseHas('communication_deliveries', [
            'announcement_id' => $announcement->id,
            'user_id' => $recipient->id,
            'channel' => 'sms',
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('communication_deliveries', [
            'announcement_id' => $announcement->id,
            'user_id' => $anotherRecipient->id,
        ]);
        Queue::assertPushedOn(
            'sms',
            DeliverAnnouncementSms::class,
            fn (DeliverAnnouncementSms $job): bool => $job->phoneNumber === '2348162463010'
                && $job->deliveryIds !== []
                && $job instanceof ShouldBeEncrypted
                && $job->tries === 1,
        );
    }

    public function test_bulk_sms_deduplicates_phone_numbers_and_records_unreachable_users(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $firstStudent = User::factory()->create(['status' => 'active']);
        $firstStudent->assignRole('Student');
        $firstStudent->update(['phone' => '0816 246 3010']);
        $secondStudent = User::factory()->create(['status' => 'active']);
        $secondStudent->assignRole('Student');
        ApplicantProfile::query()->create([
            'user_id' => $secondStudent->id,
            'is_managed' => false,
            'first_name' => 'Second',
            'last_name' => 'Student',
            'email' => $secondStudent->email,
            'phone' => '+234 816 246 3010',
        ]);
        $unreachableStudent = User::factory()->create(['status' => 'active']);
        $unreachableStudent->assignRole('Student');
        Queue::fake();
        $this->configureSms();
        $announcement = Announcement::query()->create([
            'author_id' => $admin->id,
            'title' => 'Bulk SMS',
            'body' => 'A bulk SMS announcement.',
            'audience_type' => 'students',
            'delivery_channel' => 'sms',
        ]);

        app(PublishAnnouncement::class)->execute($admin, $announcement);

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'sms_unreachable_count' => 1,
        ]);
        $this->assertDatabaseHas('communication_deliveries', [
            'announcement_id' => $announcement->id,
            'user_id' => $unreachableStudent->id,
            'channel' => 'sms',
            'status' => 'skipped',
            'last_error' => 'missing_or_invalid_phone',
        ]);
        $this->assertSame(3, CommunicationDelivery::query()
            ->where('announcement_id', $announcement->id)
            ->where('channel', 'in_app')
            ->count());
        Queue::assertPushed(DeliverAnnouncementSms::class, 1);
        Queue::assertPushedOn(
            'sms',
            DeliverAnnouncementSms::class,
            fn (DeliverAnnouncementSms $job): bool => $job->phoneNumber === '2348162463010'
                && count($job->deliveryIds) === 2,
        );
    }

    public function test_sms_acceptance_is_tracked_without_marking_the_delivery_confirmed(): void
    {
        $recipient = User::factory()->create(['status' => 'active']);
        $announcement = Announcement::query()->create([
            'author_id' => $recipient->id,
            'title' => 'Accepted SMS',
            'body' => 'Provider acceptance is not a receipt.',
            'audience_type' => 'all',
            'delivery_channel' => 'sms',
            'published_at' => now(),
        ]);
        $delivery = CommunicationDelivery::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $recipient->id,
            'channel' => 'sms',
            'status' => 'pending',
        ]);
        $sendSms = $this->mock(SendSms::class);
        $sendSms->shouldReceive('execute')
            ->once()
            ->with('2348162463010', "Accepted SMS\nProvider acceptance is not a receipt.")
            ->andReturn(SmsDeliveryResult::accepted('provider-123', 'direct-refund'));
        $job = new DeliverAnnouncementSms($announcement->id, '2348162463010', [$delivery->id]);

        $job->handle($sendSms, app(AnnouncementMessageFormatter::class));

        $delivery->refresh();
        $this->assertSame('accepted', $delivery->status);
        $this->assertSame('provider-123', $delivery->provider_message_id);
        $this->assertNotNull($delivery->accepted_at);
        $this->assertNull($delivery->delivered_at);
        $this->assertSame(1, $delivery->attempts);
    }

    public function test_rich_announcement_sms_is_sent_as_plain_text(): void
    {
        $recipient = User::factory()->create(['status' => 'active']);
        $announcement = Announcement::query()->create([
            'author_id' => $recipient->id,
            'title' => 'Orientation',
            'body' => '<p>Welcome <strong>team</strong>.</p><ul><li>First session</li><li>Bring your ID</li></ul>',
            'message_format' => 'html',
            'audience_type' => 'all',
            'delivery_channel' => 'sms',
            'published_at' => now(),
        ]);
        $delivery = CommunicationDelivery::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $recipient->id,
            'channel' => 'sms',
            'status' => 'pending',
        ]);
        $sendSms = $this->mock(SendSms::class);
        $sendSms->shouldReceive('execute')
            ->once()
            ->with('2348162463010', "Orientation\nWelcome team.\nFirst session\nBring your ID")
            ->andReturn(SmsDeliveryResult::accepted('provider-html', 'direct-refund'));

        (new DeliverAnnouncementSms($announcement->id, '2348162463010', [$delivery->id]))
            ->handle($sendSms, app(AnnouncementMessageFormatter::class));

        $this->assertSame('accepted', $delivery->fresh()->status);
    }

    public function test_sms_failure_records_a_safe_failed_state_without_retrying(): void
    {
        $recipient = User::factory()->create(['status' => 'active']);
        $announcement = Announcement::query()->create([
            'author_id' => $recipient->id,
            'title' => 'Failed SMS',
            'body' => 'Provider request failed.',
            'audience_type' => 'all',
            'delivery_channel' => 'sms',
            'published_at' => now(),
        ]);
        $delivery = CommunicationDelivery::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $recipient->id,
            'channel' => 'sms',
            'status' => 'processing',
            'attempts' => 1,
        ]);
        $job = new DeliverAnnouncementSms($announcement->id, '2348162463010', [$delivery->id]);

        $job->failed(new RuntimeException('Sensitive provider response'));

        $delivery->refresh();
        $this->assertSame('failed', $delivery->status);
        $this->assertSame('RuntimeException', $delivery->last_error);
        $this->assertSame(1, $job->tries);
        $this->assertSame(1, $delivery->attempts);
    }

    public function test_sms_without_valid_phones_still_publishes_in_app_and_reports_skips(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');
        $this->configureSms();
        Queue::fake();

        Livewire::actingAs($admin)
            ->test(CommunicationManager::class)
            ->set('title', 'No reachable students')
            ->set('body', 'No valid phone numbers exist.')
            ->set('audienceType', 'students')
            ->set('deliveryChannel', 'sms')
            ->call('publish')
            ->assertHasNoErrors()
            ->assertSee('SMS delivery was queued or attempted for 0 users');

        $announcement = Announcement::query()->where('title', 'No reachable students')->firstOrFail();
        $this->assertDatabaseHas('communication_deliveries', [
            'announcement_id' => $announcement->id,
            'user_id' => $student->id,
            'channel' => 'in_app',
            'status' => 'delivered',
        ]);
        $this->assertDatabaseHas('communication_deliveries', [
            'announcement_id' => $announcement->id,
            'user_id' => $student->id,
            'channel' => 'sms',
            'status' => 'skipped',
        ]);
        Queue::assertNothingPushed();
    }

    public function test_sms_without_provider_configuration_is_rejected_before_publication(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        config([
            'services.bulksms_nigeria.api_token' => null,
            'services.bulksms_nigeria.sender_id' => null,
            'services.bulksms_nigeria.dry_run' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(CommunicationManager::class)
            ->set('title', 'Unconfigured SMS')
            ->set('body', 'This should not publish.')
            ->set('deliveryChannel', 'sms')
            ->call('publish')
            ->assertHasErrors('deliveryChannel');

        $this->assertDatabaseCount('announcements', 0);
        $this->assertDatabaseCount('communication_deliveries', 0);
    }

    public function test_user_without_announcement_permission_cannot_publish(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['status' => 'active']);
        $announcement = Announcement::query()->create([
            'author_id' => $user->id,
            'title' => 'Unauthorized notice',
            'body' => 'This should remain a draft.',
            'audience_type' => 'all',
        ]);

        try {
            app(PublishAnnouncement::class)->execute($user, $announcement);
            $this->fail('A user without the communication permission must not publish announcements.');
        } catch (AuthorizationException) {
            $this->assertNull($announcement->refresh()->published_at);
        }
    }

    public function test_user_without_announcement_permission_cannot_save_templates(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['status' => 'active']);

        try {
            app(ManageAnnouncementTemplate::class)->save(
                $user,
                null,
                'Unauthorized template',
                'Unauthorized title',
                '<p>Unauthorized message.</p>',
            );
            $this->fail('A user without the communication permission must not save templates.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('announcement_templates', 0);
        }
    }

    public function test_sms_dry_run_is_recorded_as_simulated_not_accepted(): void
    {
        $recipient = User::factory()->create(['status' => 'active']);
        $announcement = Announcement::query()->create([
            'author_id' => $recipient->id,
            'title' => 'Simulated SMS',
            'body' => 'No provider request is made.',
            'audience_type' => 'all',
            'delivery_channel' => 'sms',
            'published_at' => now(),
        ]);
        $delivery = CommunicationDelivery::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $recipient->id,
            'channel' => 'sms',
            'status' => 'pending',
        ]);
        $sendSms = $this->mock(SendSms::class);
        $sendSms->shouldReceive('execute')
            ->once()
            ->with('2348162463010', "Simulated SMS\nNo provider request is made.")
            ->andReturn(SmsDeliveryResult::simulated('direct-refund'));
        $job = new DeliverAnnouncementSms($announcement->id, '2348162463010', [$delivery->id]);

        $job->handle($sendSms, app(AnnouncementMessageFormatter::class));

        $delivery->refresh();
        $this->assertSame('simulated', $delivery->status);
        $this->assertNull($delivery->provider_message_id);
        $this->assertNull($delivery->accepted_at);
        $this->assertNull($delivery->delivered_at);
    }

    private function configureSms(): void
    {
        config([
            'services.bulksms_nigeria.api_token' => 'test-api-token',
            'services.bulksms_nigeria.sender_id' => 'Academy',
            'services.bulksms_nigeria.dry_run' => true,
        ]);
    }
}
