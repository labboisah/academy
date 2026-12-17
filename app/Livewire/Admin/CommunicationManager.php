<?php

namespace App\Livewire\Admin;

use App\Domain\Communication\Actions\ManageAnnouncementTemplate;
use App\Domain\Communication\Actions\PublishAnnouncement;
use App\Domain\Communication\Actions\RetryCommunicationDelivery;
use App\Domain\Communication\Services\AnnouncementMessageFormatter;
use App\Models\AdmissionProgramme;
use App\Models\Announcement;
use App\Models\AnnouncementTemplate;
use App\Models\CommunicationDelivery;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Spatie\Permission\Models\Role;

class CommunicationManager extends Component
{
    use WithFileUploads;

    public string $title = '';

    public string $body = '';

    public array $attachments = [];

    public string $audienceType = 'all';

    public ?string $audienceValue = null;

    public string $deliveryChannel = 'email';

    public string $recipientSearch = '';

    public string $templateName = '';

    public ?int $selectedTemplateId = null;

    public function mount(): void
    {
        $this->authorizeManagement();
    }

    public function publish(PublishAnnouncement $publish): void
    {
        $this->authorizeManagement();
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:30000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['required', 'file', 'mimes:pdf,txt,jpg,jpeg,png,webp', 'max:10240'],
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

        $announcement = $publish->execute(
            auth()->user(),
            new Announcement([
                'title' => $validated['title'],
                'body' => $validated['body'],
                'message_format' => 'html',
                'audience_type' => $validated['audienceType'],
                'audience_value' => $validated['audienceValue'],
                'delivery_channel' => $validated['deliveryChannel'],
            ]),
            $validated['attachments'] ?? [],
        );

        $this->reset(['title', 'body', 'attachments', 'audienceValue', 'recipientSearch']);
        $this->audienceType = 'all';
        $this->dispatch('announcement-body-updated', body: '');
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

    public function loadTemplate(AnnouncementMessageFormatter $formatter): void
    {
        $this->authorizeManagement();
        $validated = $this->validate([
            'selectedTemplateId' => ['required', 'integer', 'exists:announcement_templates,id'],
        ]);
        $template = AnnouncementTemplate::query()->findOrFail($validated['selectedTemplateId']);

        $this->title = $template->title;
        $this->body = $formatter->sanitize($template->body, $template->message_format);
        $this->templateName = $template->name;
        $this->dispatch('announcement-body-updated', body: $this->body);
    }

    public function saveTemplate(ManageAnnouncementTemplate $manage): void
    {
        $this->authorizeManagement();
        $template = $manage->save(
            auth()->user(),
            null,
            $this->templateName,
            $this->title,
            $this->body,
        );
        $this->selectedTemplateId = $template->id;
        session()->flash('status', 'Announcement template saved.');
    }

    public function updateTemplate(ManageAnnouncementTemplate $manage): void
    {
        $this->authorizeManagement();
        $validated = $this->validate([
            'selectedTemplateId' => ['required', 'integer', 'exists:announcement_templates,id'],
        ]);
        $template = AnnouncementTemplate::query()->findOrFail($validated['selectedTemplateId']);

        $template = $manage->save(
            auth()->user(),
            $template,
            $this->templateName,
            $this->title,
            $this->body,
        );
        $this->selectedTemplateId = $template->id;
        session()->flash('status', 'Announcement template updated.');
    }

    public function deleteTemplate(ManageAnnouncementTemplate $manage): void
    {
        $this->authorizeManagement();
        $validated = $this->validate([
            'selectedTemplateId' => ['required', 'integer', 'exists:announcement_templates,id'],
        ]);
        $template = AnnouncementTemplate::query()->findOrFail($validated['selectedTemplateId']);

        $manage->delete(auth()->user(), $template);
        $this->reset(['selectedTemplateId', 'templateName']);
        session()->flash('status', 'Announcement template deleted.');
    }

    public function retry(int $deliveryId, RetryCommunicationDelivery $retry): void
    {
        $this->authorizeManagement();
        $retry->execute(
            auth()->user(),
            CommunicationDelivery::query()->findOrFail($deliveryId),
        );
        session()->flash('status', 'Email delivery queued for retry.');
    }

    public function render()
    {
        $this->authorizeManagement();

        return view('livewire.admin.communication-manager', [
            'templates' => AnnouncementTemplate::query()
                ->orderBy('name')
                ->get(['id', 'name', 'title', 'message_format']),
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

    private function authorizeManagement(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('communication.announcements.manage'), 403);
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
