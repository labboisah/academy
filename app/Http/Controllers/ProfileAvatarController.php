<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileAvatarController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $avatarPath = $user->userProfile?->avatar_path;
        abort_unless(
            is_string($avatarPath)
                && $avatarPath !== ''
                && Storage::disk('private')->exists($avatarPath),
            404,
        );

        return Storage::disk('private')->response($avatarPath, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
