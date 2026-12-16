<?php

namespace App\Domain\Communication\Actions;

use App\Domain\Communication\SmsPhoneNumber;
use App\Jobs\Communication\DeliverAnnouncementEmail;
use App\Jobs\Communication\DeliverAnnouncementSms;
use App\Models\Announcement;
use App\Models\CommunicationDelivery;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PublishAnnouncement
{
    public function execute(User $actor, Announcement $announcement): Announcement
    {
        if (! $actor->hasPermissionTo('communication.announcements.manage')) {
            throw new AuthorizationException;
        }

        if ($announcement->published_at !== null) {
            throw ValidationException::withMessages([
                'announcement' => 'This announcement has already been published.',
            ]);
        }

        validator($announcement->only('title', 'body', 'audience_type', 'audience_value', 'delivery_channel'), [
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:10000'],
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
        ])->validate();

        if ($announcement->delivery_channel === 'sms') {
            $this->assertSmsProviderConfigured();
        }

        return DB::transaction(function () use ($announcement): Announcement {
            $lockedAnnouncement = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);
            if ($lockedAnnouncement->published_at !== null) {
                throw ValidationException::withMessages([
                    'announcement' => 'This announcement has already been published.',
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

            $lockedAnnouncement->update(['sms_unreachable_count' => $smsUnreachableCount]);

            return $lockedAnnouncement->refresh();
        });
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
            ->select(['users.id', 'users.name', 'users.email'])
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
