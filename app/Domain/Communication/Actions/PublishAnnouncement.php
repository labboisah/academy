<?php

namespace App\Domain\Communication\Actions;

use App\Domain\Communication\Services\AnnouncementMessageFormatter;
use App\Domain\Communication\SmsPhoneNumber;
use App\Jobs\Communication\DeliverAnnouncementEmail;
use App\Jobs\Communication\DeliverAnnouncementSms;
use App\Models\Announcement;
use App\Models\CommunicationDelivery;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PublishAnnouncement
{
    public function __construct(
        private readonly AnnouncementMessageFormatter $formatter,
    ) {}

    /**
     * @param  list<UploadedFile>  $attachments
     */
    public function execute(
        User $actor,
        Announcement $announcement,
        array $attachments = [],
    ): Announcement {
        if (! $actor->hasPermissionTo('communication.announcements.manage')) {
            throw new AuthorizationException;
        }

        if ($announcement->published_at !== null) {
            throw ValidationException::withMessages([
                'announcement' => 'This announcement has already been published.',
            ]);
        }

        $validated = validator([
            'title' => $announcement->title,
            'body' => $announcement->body,
            'message_format' => $announcement->message_format,
            'audience_type' => $announcement->audience_type,
            'audience_value' => $announcement->audience_value,
            'delivery_channel' => $announcement->delivery_channel,
            'attachments' => $attachments,
        ], [
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:30000'],
            'message_format' => ['required', Rule::in(['plain', 'html'])],
            'audience_type' => ['required', 'in:all,students,instructors,role,programme,user'],
            'delivery_channel' => ['required', 'in:email,sms'],
            'audience_value' => [
                'nullable',
                'required_if:audience_type,role,programme,user',
                'string',
                'max:100',
                Rule::when($announcement->audience_type === 'programme', ['exists:admission_programmes,id']),
                Rule::when($announcement->audience_type === 'role', ['exists:roles,name']),
                Rule::when(
                    $announcement->audience_type === 'user',
                    [Rule::exists('users', 'id')->where('status', 'active')],
                ),
            ],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['required', 'file', 'mimes:pdf,txt,jpg,jpeg,png,webp', 'max:10240'],
        ])->validate();
        $validated['body'] = $this->formatter->sanitize(
            $validated['body'],
            $validated['message_format'],
        );

        if ($validated['delivery_channel'] === 'sms') {
            $this->assertSmsProviderConfigured();
        }

        $storedPaths = [];

        try {
            return DB::transaction(function () use ($actor, $announcement, $validated, &$storedPaths): Announcement {
                $lockedAnnouncement = $announcement->exists
                    ? Announcement::query()->lockForUpdate()->findOrFail($announcement->id)
                    : $announcement;

                if ($lockedAnnouncement->published_at !== null) {
                    throw ValidationException::withMessages([
                        'announcement' => 'This announcement has already been published.',
                    ]);
                }

                if (! $lockedAnnouncement->exists) {
                    $lockedAnnouncement->author_id = $actor->id;
                }

                $lockedAnnouncement->fill([
                    'title' => $validated['title'],
                    'body' => $validated['body'],
                    'message_format' => $validated['message_format'],
                    'audience_type' => $validated['audience_type'],
                    'audience_value' => $validated['audience_value'],
                    'delivery_channel' => $validated['delivery_channel'],
                ]);
                $lockedAnnouncement->save();

                foreach ($validated['attachments'] ?? [] as $file) {
                    $path = $file->store('announcements/'.$lockedAnnouncement->id, 'private');
                    if ($path === false) {
                        throw new RuntimeException('Unable to store an announcement attachment.');
                    }

                    $storedPaths[] = $path;
                    $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                    $name = preg_replace('/[\x00-\x1f\x7f]/', '', $name) ?? '';
                    $lockedAnnouncement->attachments()->create([
                        'disk' => 'private',
                        'path' => $path,
                        'original_name' => Str::limit($name ?: 'attachment', 255, ''),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize(),
                    ]);
                }

                $lockedAnnouncement->update(['published_at' => now()]);
                $recipientCount = 0;
                $smsUnreachableCount = 0;
                $smsDeliveryIdsByPhone = [];
                $this->recipients($lockedAnnouncement)->chunkById(200, function ($recipients) use (
                    $lockedAnnouncement,
                    &$recipientCount,
                    &$smsUnreachableCount,
                    &$smsDeliveryIdsByPhone,
                ): void {
                    foreach ($recipients as $recipient) {
                        $recipientCount++;
                        CommunicationDelivery::query()->firstOrCreate(
                            [
                                'announcement_id' => $lockedAnnouncement->id,
                                'user_id' => $recipient->id,
                                'channel' => 'in_app',
                            ],
                            [
                                'status' => 'delivered',
                                'delivered_at' => now(),
                            ],
                        );

                        if ($lockedAnnouncement->delivery_channel === 'email') {
                            $emailDelivery = CommunicationDelivery::query()->firstOrCreate(
                                [
                                    'announcement_id' => $lockedAnnouncement->id,
                                    'user_id' => $recipient->id,
                                    'channel' => 'email',
                                ],
                                ['status' => 'pending'],
                            );
                            if ($emailDelivery->wasRecentlyCreated) {
                                DeliverAnnouncementEmail::dispatch($emailDelivery->id)->afterCommit();
                            }

                            continue;
                        }

                        $phoneNumber = SmsPhoneNumber::forUser($recipient);
                        if ($phoneNumber === null) {
                            CommunicationDelivery::query()->firstOrCreate(
                                [
                                    'announcement_id' => $lockedAnnouncement->id,
                                    'user_id' => $recipient->id,
                                    'channel' => 'sms',
                                ],
                                [
                                    'status' => 'skipped',
                                    'last_error' => 'missing_or_invalid_phone',
                                ],
                            );
                            $smsUnreachableCount++;

                            continue;
                        }

                        $smsDelivery = CommunicationDelivery::query()->firstOrCreate(
                            [
                                'announcement_id' => $lockedAnnouncement->id,
                                'user_id' => $recipient->id,
                                'channel' => 'sms',
                            ],
                            ['status' => 'pending'],
                        );
                        if ($smsDelivery->wasRecentlyCreated) {
                            $smsDeliveryIdsByPhone[$phoneNumber][] = $smsDelivery->id;
                        }
                    }
                });

                if ($recipientCount === 0) {
                    throw ValidationException::withMessages([
                        'audience' => 'No active users match this announcement audience.',
                    ]);
                }

                foreach ($smsDeliveryIdsByPhone as $phoneNumber => $deliveryIds) {
                    DeliverAnnouncementSms::dispatch(
                        $lockedAnnouncement->id,
                        $phoneNumber,
                        $deliveryIds,
                    )->onQueue('sms')->afterCommit();
                }

                $lockedAnnouncement->update([
                    'sms_unreachable_count' => $smsUnreachableCount,
                ]);

                return $lockedAnnouncement->refresh();
            });
        } catch (Throwable $exception) {
            $wasPublished = $announcement->exists
                && Announcement::query()
                    ->whereKey($announcement->getKey())
                    ->whereNotNull('published_at')
                    ->exists();

            if (! $wasPublished) {
                foreach ($storedPaths as $path) {
                    try {
                        if (! Storage::disk('private')->delete($path)) {
                            report(new RuntimeException('Unable to remove a rolled-back announcement attachment.'));
                        }
                    } catch (Throwable $cleanupException) {
                        report($cleanupException);
                    }
                }
            }

            throw $exception;
        }
    }

    private function assertSmsProviderConfigured(): void
    {
        $senderId = config('services.bulksms_nigeria.sender_id');
        if (! is_string($senderId)
            || ! preg_match('/^[A-Za-z0-9]{3,11}$/', $senderId)) {
            throw ValidationException::withMessages([
                'deliveryChannel' => 'SMS delivery is unavailable until a valid BulkSMS Nigeria sender ID is configured.',
            ]);
        }

        if (config('services.bulksms_nigeria.dry_run')) {
            return;
        }

        $apiToken = config('services.bulksms_nigeria.api_token');
        if (! is_string($apiToken) || $apiToken === '') {
            throw ValidationException::withMessages([
                'deliveryChannel' => 'SMS delivery is unavailable until the BulkSMS Nigeria API token is configured.',
            ]);
        }
    }

    private function recipients(Announcement $announcement): Builder
    {
        return User::query()
            ->select(['users.id', 'users.name', 'users.email', 'users.phone'])
            ->with([
                'applicantProfile:id,user_id,phone',
                'userProfile:id,user_id,phone',
            ])
            ->where('status', 'active')
            ->when($announcement->audience_type === 'students', fn (Builder $query) => $query
                ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Student')))
            ->when($announcement->audience_type === 'instructors', fn (Builder $query) => $query
                ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Instructor')))
            ->when($announcement->audience_type === 'role', fn (Builder $query) => $query
                ->whereHas('roles', fn (Builder $roles) => $roles->where('name', $announcement->audience_value)))
            ->when($announcement->audience_type === 'programme', fn (Builder $query) => $query
                ->whereHas('student.enrolments', fn (Builder $enrolments) => $enrolments
                    ->where('admission_programme_id', $announcement->audience_value)))
            ->when($announcement->audience_type === 'user', fn (Builder $query) => $query
                ->whereKey($announcement->audience_value));
    }
}
