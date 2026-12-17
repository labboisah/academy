<?php

namespace App\Livewire\Admin;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\AdmissionDocumentTemplate;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class AdmissionDocumentTemplates extends Component
{
    /** @var array<string, array{title: string, body_text: string}> */
    public array $templateDrafts = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);

        foreach (AdmissionDocumentTemplate::DOCUMENTS as $documentKey => $label) {
            $template = AdmissionDocumentTemplate::query()
                ->where('document_key', $documentKey)
                ->firstOrFail();

            $this->templateDrafts[$documentKey] = [
                'title' => $template->title,
                'body_text' => $template->body_text,
            ];
        }
    }

    public function save(string $documentKey, RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);
        abort_unless(array_key_exists($documentKey, AdmissionDocumentTemplate::DOCUMENTS), 404);

        $maximumBodyLength = $documentKey === 'payment-evidence' ? 500 : 10000;
        $validated = $this->validate([
            "templateDrafts.{$documentKey}.title" => ['required', 'string', 'max:160'],
            "templateDrafts.{$documentKey}.body_text" => ['required', 'string', 'max:'.$maximumBodyLength],
        ]);
        $draft = $validated['templateDrafts'][$documentKey];
        $template = AdmissionDocumentTemplate::query()
            ->where('document_key', $documentKey)
            ->firstOrFail();
        $template->update([
            'title' => $draft['title'],
            'body_text' => $draft['body_text'],
            'updated_by' => auth()->id(),
        ]);

        $activity->execute(auth()->user(), 'admission_document_template.updated', $template, [
            'document_key' => $documentKey,
        ]);

        session()->flash('status', AdmissionDocumentTemplate::DOCUMENTS[$documentKey].' template saved.');
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);

        return view('livewire.admin.admission-document-templates', [
            'documentTypes' => AdmissionDocumentTemplate::DOCUMENTS,
        ]);
    }
}
