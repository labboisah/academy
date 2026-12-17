<?php

namespace App\Mail\Communication;

use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AnnouncementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Announcement $announcement) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->announcement->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.announcements.published',
            with: ['announcement' => $this->announcement],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return $this->announcement->attachments
            ->map(fn (AnnouncementAttachment $attachment): Attachment => Attachment::fromStorageDisk(
                $attachment->disk,
                $attachment->path,
            )
                ->as($attachment->original_name)
                ->withMime($attachment->mime_type))
            ->all();
    }
}
