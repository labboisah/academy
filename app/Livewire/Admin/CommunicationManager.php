<?php

namespace App\Livewire\Admin;

use App\Domain\Communication\Actions\PublishAnnouncement;
use App\Domain\Communication\Actions\RetryCommunicationDelivery;
use App\Models\AdmissionProgramme;
use App\Models\Announcement;
use App\Models\CommunicationDelivery;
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
            'audienceType' => ['required', Rule::in(['all', 'students', 'instructors', 'role', 'programme'])],
            'audienceValue' => [
                Rule::requiredIf(in_array($this->audienceType, ['role', 'programme'], true)),
                'nullable',
                'string',
                'max:100',
                Rule::when($this->audienceType === 'programme', ['exists:admission_programmes,id']),
                Rule::when($this->audienceType === 'role', ['exists:roles,name']),
            ],
        ]);

        DB::transaction(function () use ($validated, $publish): void {
            $announcement = Announcement::query()->create([
                'author_id' => auth()->id(),
                'title' => $validated['title'],
                'body' => $validated['body'],
                'audience_type' => $validated['audienceType'],
                'audience_value' => $validated['audienceValue'],
            ]);
            $publish->execute(auth()->user(), $announcement);
        });
        $this->reset(['title', 'body', 'audienceValue']);
        $this->audienceType = 'all';
        session()->flash('status', 'Announcement published; email delivery is queued.');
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
                    'deliveries as failed_email_deliveries_count' => fn ($query) => $query
                        ->where('channel', 'email')
                        ->where('status', 'failed'),
                ])
                ->latest('id')
                ->paginate(15),
            'failedDeliveries' => CommunicationDelivery::query()
                ->with(['announcement:id,title', 'user:id,name,email'])
                ->where('channel', 'email')
                ->where('status', 'failed')
                ->latest('id')
                ->paginate(15, pageName: 'failed-deliveries-page'),
            'programmes' => AdmissionProgramme::query()->where('status', 'active')->orderBy('name')->get(),
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->get(),
        ]);
    }
}
