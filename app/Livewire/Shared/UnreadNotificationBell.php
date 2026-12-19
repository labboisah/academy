<?php

namespace App\Livewire\Shared;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class UnreadNotificationBell extends Component
{
    #[On('in-app-notifications-updated')]
    public function refreshCount(): void {}

    public function render(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return view('livewire.shared.unread-notification-bell', [
            'unreadCount' => $user->unreadInAppNotifications()->count(),
        ]);
    }
}
