<?php

namespace App\Http\Controllers;

use App\Models\AnnouncementAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommunicationAttachmentController extends Controller
{
    public function __invoke(
        Request $request,
        AnnouncementAttachment $attachment,
    ): StreamedResponse {
        $user = $request->user();
        $isCommunicationManager = $user->hasPermissionTo('communication.announcements.manage');
        $isRecipient = $attachment->announcement()
            ->whereHas('deliveries', fn ($query) => $query
                ->where('user_id', $user->id)
                ->where('channel', 'in_app')
                ->where('status', 'delivered'))
            ->exists();

        abort_unless($isCommunicationManager || $isRecipient, 404);

        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
