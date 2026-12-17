<?php

namespace App\Livewire\Shared;

use App\Models\CommunicationDelivery;
use Livewire\Component;
use Livewire\WithPagination;

class NotificationsInbox extends Component
{
    use WithPagination;

    public function markRead(int $deliveryId): void
    {
        CommunicationDelivery::query()
            ->whereKey($deliveryId)
            ->where('user_id', auth()->id())
            ->where('channel', 'in_app')
            ->where('status', 'delivered')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function render()
    {
        abort_unless(auth()->check(), 403);

        return view('livewire.shared.notifications-inbox', [
            'deliveries' => CommunicationDelivery::query()
                ->with([
                    'announcement:id,title,body,message_format,published_at',
                    'announcement.attachments',
                ])
                ->where('user_id', auth()->id())
                ->where('channel', 'in_app')
                ->where('status', 'delivered')
                ->latest('id')
                ->paginate(15),
        ]);
    }
}
