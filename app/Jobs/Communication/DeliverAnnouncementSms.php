<?php

namespace App\Jobs\Communication;

use App\Domain\Communication\Actions\SendSms;
use App\Domain\Communication\Services\AnnouncementMessageFormatter;
use App\Models\Announcement;
use App\Models\CommunicationDelivery;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class DeliverAnnouncementSms implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    /**
     * @param  list<int>  $deliveryIds
     */
    public function __construct(
        public readonly int $announcementId,
        public readonly string $phoneNumber,
        public readonly array $deliveryIds,
    ) {}

    public function handle(
        SendSms $sendSms,
        AnnouncementMessageFormatter $formatter,
    ): void {
        $deliveryIds = DB::transaction(function (): array {
            $deliveries = CommunicationDelivery::query()
                ->where('announcement_id', $this->announcementId)
                ->whereIn('id', $this->deliveryIds)
                ->where('channel', 'sms')
                ->where('status', 'pending')
                ->lockForUpdate()
                ->get();

            if ($deliveries->isEmpty()) {
                return [];
            }

            if ($deliveries->count() !== count($this->deliveryIds)) {
                throw new RuntimeException('The SMS delivery group is incomplete.');
            }

            $deliveries->each(fn (CommunicationDelivery $delivery) => $delivery->update([
                'status' => 'processing',
                'attempts' => $delivery->attempts + 1,
                'last_error' => null,
            ]));

            return $deliveries->modelKeys();
        });

        if ($deliveryIds === []) {
            return;
        }

        $announcement = Announcement::query()->findOrFail($this->announcementId);
        if ($announcement->delivery_channel !== 'sms') {
            throw new RuntimeException('The announcement is not configured for SMS delivery.');
        }

        $result = $sendSms->execute(
            $this->phoneNumber,
            $announcement->title."\n".$formatter->toPlainText(
                $announcement->body,
                $announcement->message_format,
            ),
        );
        if (! in_array($result->status, ['accepted', 'simulated'], true)) {
            throw new RuntimeException('The SMS provider returned an unsupported delivery status.');
        }

        CommunicationDelivery::query()
            ->whereIn('id', $deliveryIds)
            ->where('status', 'processing')
            ->update([
                'status' => $result->status,
                'provider_message_id' => $result->providerMessageId,
                'accepted_at' => $result->status === 'accepted' ? now() : null,
                'last_error' => null,
            ]);
    }

    public function failed(?Throwable $exception): void
    {
        CommunicationDelivery::query()
            ->where('announcement_id', $this->announcementId)
            ->whereIn('id', $this->deliveryIds)
            ->where('channel', 'sms')
            ->whereIn('status', ['pending', 'processing'])
            ->update([
                'status' => 'failed',
                'last_error' => $exception ? class_basename($exception) : 'Delivery failed',
            ]);
    }
}
