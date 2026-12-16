<?php

namespace App\Livewire\Admin;

use App\Domain\Communication\Actions\PublishAnnouncement;
use App\Domain\Communication\Actions\RetryCommunicationDelivery;
use App\Models\AdmissionProgramme;
use App\Models\Announcement;
use App\Models\CommunicationDelivery;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class CommunicationManager extends Component
{
    public string $title = '';

    public string $body = '';

    public string $audienceType = 'all';

    public ?string $audienceValue = null;

    public string $deliveryChannel = 'email';

    public string $recipientSearch = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('communication.announcements.manage'), 403);
    }

    public function publish(PublishAnnouncement $publish): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('communication.announcements.manage'), 403);
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:10000'],
            'audienceType' => ['required', Rule::in(['all', 'students', 'instructors', 'role', 'programme', 'user'])],
            'deliveryChannel' => ['required', Rule::in(['email', 'sms'])],
            'audienceValue' => [
                Rule::requiredIf(in_array($this->audienceType, ['role', 'programme', 'user'], true)),
                'nullable',
                'string',
                'max:100',
                Rule::when($this->audienceType === 'programme', ['exists:admission_programmes,id']),
                Rule::when($this->audienceType === 'role', ['exists:roles,name']),
                Rule::when(
                    $this->audienceType === 'user',
                    [Rule::exists('users', 'id')->where('status', 'active')],
                ),
            ],
        ]);

        $announcement = DB::transaction(function () use ($validated, $publish): Announcement {
            $announcement = Announcement::query()->create([
                'author_id' => auth()->id(),
                'title' => $validated['title'],
                'body' => $validated['body'],
                'audience_type' => $validated['audienceType'],
                'audience_value' => $validated['audienceValue'],
                'delivery_channel' => $validated['deliveryChannel'],
            ]);

            return $publish->execute(auth()->user(), $announcement);
        });

        $this->reset(['title', 'body', 'audienceValue', 'recipientSearch']);
        $this->audienceType = 'all';
        $recipientCount = $announcement->deliveries()
            ->where('channel', $announcement->delivery_channel)
            ->where('status', '!=', 'skipped')
            ->count();
        $recipientLabel = $recipientCount === 1 ? 'user' : 'users';
        $unreachableLabel = $announcement->sms_unreachable_count === 1 ? 'user' : 'users';

        session()->flash(
            'status',
            $announcement->delivery_channel === 'sms'
                ? "Announcement published; SMS delivery was queued or attempted for {$recipientCount} {$recipientLabel}. In-app notifications were also created for the full audience; {$announcement->sms_unreachable_count} {$unreachableLabel} had no valid SMS number."
                : "Announcement published; email queued for {$recipientCount} {$recipientLabel} and in-app notifications were created for the full audience.",
        );
        $this->deliveryChannel = 'email';
    }

    public function retry(int $deliveryId, RetryCommunicationDelivery $retry): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('communication.announcements.manage'), 403);
        $retry->execute(
            auth()->user(),
            CommunicationDelivery::query()->findOrFail($deliveryId),
        );
        session()->flash('status', 'Email delivery queued for retry.');
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasPermissionTo('communication.announcements.manage'), 403);

        return view('livewire.admin.communication-manager', [
            'announcements' => Announcement::query()
                ->withCount([
                    'deliveries as email_deliveries_count' => fn ($query) => $query
                        ->where('channel', 'email')
                        ->where('status', 'delivered'),
                    'deliveries as accepted_sms_deliveries_count' => fn ($query) => $query
                        ->where('channel', 'sms')
                        ->where('status', 'accepted'),
                    'deliveries as simulated_sms_deliveries_count' => fn ($query) => $query
                        ->where('channel', 'sms')
                        ->where('status', 'simulated'),
                    'deliveries as failed_external_deliveries_count' => fn ($query) => $query
                        ->whereIn('channel', ['email', 'sms'])
                        ->where('status', 'failed'),
                ])
                ->with('recipientUser:id,name,email')
                ->latest('id')
                ->paginate(15),
            'failedDeliveries' => CommunicationDelivery::query()
                ->with(['announcement:id,title', 'user:id,name,email'])
                ->whereIn('channel', ['email', 'sms'])
                ->where('status', 'failed')
                ->latest('id')
                ->paginate(15, pageName: 'failed-deliveries-page'),
            'programmes' => AdmissionProgramme::query()->where('status', 'active')->orderBy('name')->get(),
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->get(),
            'recipientMatches' => $this->recipientMatches(),
            'selectedRecipient' => $this->audienceType === 'user' && $this->audienceValue !== null
                ? User::query()->select(['id', 'name', 'email'])->whereKey($this->audienceValue)->first()
                : null,
        ]);
    }

    private function recipientMatches(): Collection
    {
        $search = substr(trim($this->recipientSearch), 0, 100);
        if (mb_strlen($search) < 2) {
            return collect();
        }

        return User::query()
            ->select(['id', 'name', 'email'])
            ->where('status', 'active')
            ->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"))
            ->orderBy('name')
            ->limit(20)
            ->get();
    }
}
