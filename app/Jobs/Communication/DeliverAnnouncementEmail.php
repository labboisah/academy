<?php

namespace App\Jobs\Communication;

use App\Mail\Communication\AnnouncementMail;
use App\Models\CommunicationDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DeliverAnnouncementEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [60, 300, 900, 1800];

    public function __construct(public readonly int $deliveryId) {}

    public function handle(): void
    {
        $delivery = CommunicationDelivery::query()
            ->with(['announcement.attachments', 'user'])
            ->findOrFail($this->deliveryId);
        if ($delivery->channel !== 'email' || $delivery->status === 'delivered') {
            return;
        }

        $delivery->update([
            'status' => 'processing',
            'attempts' => max($delivery->attempts + 1, $this->attempts()),
            'last_error' => null,
        ]);
        Mail::to($delivery->user->email)->send(new AnnouncementMail($delivery->announcement));
        $delivery->update([
            'status' => 'delivered',
            'delivered_at' => now(),
            'last_error' => null,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        CommunicationDelivery::query()
            ->whereKey($this->deliveryId)
            ->where('status', '!=', 'delivered')
            ->update([
                'status' => 'failed',
                'last_error' => $exception ? class_basename($exception) : 'Delivery failed',
            ]);
    }
}
