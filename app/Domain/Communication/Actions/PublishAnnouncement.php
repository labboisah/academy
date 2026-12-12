<?php

namespace App\Domain\Communication\Actions;

use App\Jobs\Communication\DeliverAnnouncementEmail;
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

        validator($announcement->only('title', 'body', 'audience_type', 'audience_value'), [
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:10000'],
            'audience_type' => ['required', 'in:all,students,instructors,role,programme'],
            'audience_value' => [
                'nullable',
                'required_if:audience_type,role,programme',
                'string',
                'max:100',
                Rule::when($announcement->audience_type === 'programme', ['exists:admission_programmes,id']),
                Rule::when($announcement->audience_type === 'role', ['exists:roles,name']),
            ],
        ])->validate();

        return DB::transaction(function () use ($announcement): Announcement {
            $lockedAnnouncement = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);
            if ($lockedAnnouncement->published_at !== null) {
                throw ValidationException::withMessages([
                    'announcement' => 'This announcement has already been published.',
                ]);
            }

            $lockedAnnouncement->update(['published_at' => now()]);
            $recipientCount = 0;
            $this->recipients($lockedAnnouncement)->chunkById(200, function ($recipients) use ($lockedAnnouncement, &$recipientCount): void {
                foreach ($recipients as $recipient) {
                    $recipientCount++;
                    $inAppDelivery = CommunicationDelivery::query()->firstOrCreate(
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
                    if ($inAppDelivery->wasRecentlyCreated) {
                        $emailDelivery = CommunicationDelivery::query()->create([
                            'announcement_id' => $lockedAnnouncement->id,
                            'user_id' => $recipient->id,
                            'channel' => 'email',
                            'status' => 'pending',
                        ]);
                        DeliverAnnouncementEmail::dispatch($emailDelivery->id)->afterCommit();
                    }
                }
            });

            if ($recipientCount === 0) {
                throw ValidationException::withMessages([
                    'audience' => 'No active users match this announcement audience.',
                ]);
            }

            return $lockedAnnouncement->refresh();
        });
    }

    private function recipients(Announcement $announcement): Builder
    {
        return User::query()
            ->where('status', 'active')
            ->when($announcement->audience_type === 'students', fn (Builder $query) => $query
                ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Student')))
            ->when($announcement->audience_type === 'instructors', fn (Builder $query) => $query
                ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Instructor')))
            ->when($announcement->audience_type === 'role', fn (Builder $query) => $query
                ->whereHas('roles', fn (Builder $roles) => $roles->where('name', $announcement->audience_value)))
            ->when($announcement->audience_type === 'programme', fn (Builder $query) => $query
                ->whereHas('student.enrolments', fn (Builder $enrolments) => $enrolments
                    ->where('admission_programme_id', $announcement->audience_value)));
    }
}
