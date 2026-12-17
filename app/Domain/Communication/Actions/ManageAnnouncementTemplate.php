<?php

namespace App\Domain\Communication\Actions;

use App\Domain\Communication\Services\AnnouncementMessageFormatter;
use App\Models\AnnouncementTemplate;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ManageAnnouncementTemplate
{
    public function __construct(
        private readonly AnnouncementMessageFormatter $formatter,
    ) {}

    public function save(
        User $actor,
        ?AnnouncementTemplate $template,
        string $name,
        string $title,
        string $body,
    ): AnnouncementTemplate {
        if (! $actor->hasPermissionTo('communication.announcements.manage')) {
            throw new AuthorizationException;
        }

        $validated = validator([
            'templateName' => $name,
            'title' => $title,
            'body' => $body,
        ], [
            'templateName' => [
                'required',
                'string',
                'max:120',
                $template === null
                    ? Rule::unique('announcement_templates', 'name')
                    : Rule::unique('announcement_templates', 'name')->ignore($template->id),
            ],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:30000'],
        ])->validate();
        $validated['body'] = $this->formatter->sanitize($validated['body'], 'html');

        return DB::transaction(function () use ($actor, $template, $validated): AnnouncementTemplate {
            if ($template === null) {
                return AnnouncementTemplate::query()->create([
                    'created_by' => $actor->id,
                    'name' => $validated['templateName'],
                    'title' => $validated['title'],
                    'body' => $validated['body'],
                    'message_format' => 'html',
                ]);
            }

            $template->update([
                'name' => $validated['templateName'],
                'title' => $validated['title'],
                'body' => $validated['body'],
                'message_format' => 'html',
            ]);

            return $template->refresh();
        });
    }

    public function delete(User $actor, AnnouncementTemplate $template): void
    {
        if (! $actor->hasPermissionTo('communication.announcements.manage')) {
            throw new AuthorizationException;
        }

        DB::transaction(fn () => $template->delete());
    }
}
