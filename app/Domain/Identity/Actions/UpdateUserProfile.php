<?php

namespace App\Domain\Identity\Actions;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class UpdateUserProfile
{
    /**
     * @param  array{name: string, email: string, phone: ?string, password: ?string}  $attributes
     */
    public function execute(User $user, array $attributes, ?UploadedFile $avatar): User
    {
        $previousAvatarPath = $user->userProfile?->avatar_path;
        $newAvatarPath = $avatar?->store('user-avatars/'.$user->id, 'private');
        if ($avatar !== null && ! is_string($newAvatarPath)) {
            throw new RuntimeException('Unable to store the profile photo.');
        }

        $emailChanged = $user->email !== $attributes['email'];
        $phoneChanged = $user->phone !== $attributes['phone'];

        try {
            DB::transaction(function () use ($user, $attributes, $emailChanged, $phoneChanged, $newAvatarPath): void {
                $user->fill([
                    'name' => $attributes['name'],
                    'email' => $attributes['email'],
                    'phone' => $attributes['phone'],
                ]);
                if ($emailChanged) {
                    $user->forceFill(['email_verified_at' => null]);
                }
                if (filled($attributes['password'])) {
                    $user->password = $attributes['password'];
                }
                $user->save();

                if (is_string($newAvatarPath) || $phoneChanged) {
                    $profile = $user->userProfile()->firstOrNew();
                    if ($phoneChanged || ! $profile->exists) {
                        $profile->phone = $attributes['phone'];
                    }
                    if (is_string($newAvatarPath)) {
                        $profile->avatar_path = $newAvatarPath;
                    }
                    $profile->save();
                }
            });
        } catch (Throwable $exception) {
            if (is_string($newAvatarPath)) {
                try {
                    if (! Storage::disk('private')->delete($newAvatarPath)) {
                        report(new RuntimeException('Unable to remove a rolled-back profile photo.'));
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }

        if (is_string($newAvatarPath)
            && is_string($previousAvatarPath)
            && $previousAvatarPath !== ''
            && $previousAvatarPath !== $newAvatarPath) {
            try {
                if (! Storage::disk('private')->delete($previousAvatarPath)) {
                    report(new RuntimeException('Unable to remove a replaced profile photo.'));
                }
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }
        }

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return $user->refresh();
    }
}
