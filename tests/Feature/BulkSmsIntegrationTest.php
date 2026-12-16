<?php

namespace Tests\Feature;

use App\Domain\Communication\Actions\SendBulkSms;
use App\Domain\Communication\Actions\SendSms;
use App\Domain\Communication\Exceptions\SmsProviderException;
use App\Domain\Communication\SmsPhoneNumber;
use App\Jobs\Communication\DeliverSms;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Tests\TestCase;

class BulkSmsIntegrationTest extends TestCase
{
    public function test_single_sms_normalizes_a_nigerian_number_and_returns_provider_acceptance(): void
    {
        $this->configureSms();
        Http::fake([
            'https://www.bulksmsnigeria.com/api/v2/sms' => Http::response([
                'status' => 'success',
                'data' => [
                    'message_id' => 'sms-message-123',
                    'gateway_used' => 'direct-refund',
                ],
            ]),
        ]);

        $result = app(SendSms::class)->execute('(0816) 246-3010', 'Application received.');

        $this->assertSame('accepted', $result->status);
        $this->assertSame('sms-message-123', $result->providerMessageId);
        $this->assertSame('direct-refund', $result->gateway);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://www.bulksmsnigeria.com/api/v2/sms'
            && $request->hasHeader('Authorization', 'Bearer test-api-token')
            && $request['to'] === '2348162463010'
            && $request['from'] === 'Academy'
            && $request['body'] === 'Application received.'
            && $request['gateway'] === 'direct-refund');
    }

    public function test_dry_run_returns_simulated_result_without_calling_the_provider(): void
    {
        $this->configureSms(dryRun: true);
        Http::fake();

        $result = app(SendSms::class)->execute('08162463010', 'Test message.');

        $this->assertSame('simulated', $result->status);
        $this->assertNull($result->providerMessageId);
        Http::assertNothingSent();
    }

    public function test_provider_rejection_does_not_expose_provider_response_text(): void
    {
        $this->configureSms();
        Http::fake([
            '*' => Http::response([
                'status' => 'error',
                'code' => 'rejected',
                'message' => 'Sensitive provider response text',
                'data' => 'Malformed provider data',
            ], 422),
        ]);

        try {
            app(SendSms::class)->execute('08162463010', 'Test message.');
            $this->fail('A rejected provider response should throw an exception.');
        } catch (SmsProviderException $exception) {
            $this->assertSame(422, $exception->httpStatus);
            $this->assertSame('rejected', $exception->providerCode);
            $this->assertStringNotContainsString('Sensitive provider response text', $exception->getMessage());
        }
    }

    public function test_sms_connection_failure_returns_actionable_network_feedback(): void
    {
        $this->configureSms();
        Http::fake([
            '*' => Http::failedConnection(),
        ]);

        try {
            app(SendSms::class)->execute('08162463010', 'Test message.');
            $this->fail('A failed provider connection should throw an SMS provider exception.');
        } catch (SmsProviderException $exception) {
            $this->assertNull($exception->httpStatus);
            $this->assertStringContainsString('provider connection failed', $exception->getMessage());
            $this->assertStringContainsString('check the provider delivery status', $exception->getMessage());
            $this->assertStringNotContainsString('test-api-token', $exception->getMessage());
        }
    }

    public function test_bulk_sms_deduplicates_normalized_recipients_and_queues_encrypted_jobs(): void
    {
        $this->configureSms();
        Queue::fake();

        $count = app(SendBulkSms::class)->execute(
            ['08162463010', '+234 816 246 3010', '08030000000'],
            'Application received.',
        );

        $this->assertSame(2, $count);
        Queue::assertPushed(DeliverSms::class, 2);
        Queue::assertPushedOn(
            'sms',
            DeliverSms::class,
            fn (DeliverSms $job): bool => $job->phoneNumber === '2348162463010'
                && $job->message === 'Application received.'
                && $job instanceof ShouldBeEncrypted,
        );
        Queue::assertPushedOn(
            'sms',
            DeliverSms::class,
            fn (DeliverSms $job): bool => $job->phoneNumber === '2348030000000',
        );
    }

    public function test_invalid_recipient_is_rejected_before_delivery(): void
    {
        $this->expectException(InvalidArgumentException::class);

        SmsPhoneNumber::normalize('not-a-phone-number');
    }

    private function configureSms(bool $dryRun = false): void
    {
        config([
            'services.bulksms_nigeria.api_token' => 'test-api-token',
            'services.bulksms_nigeria.sender_id' => 'Academy',
            'services.bulksms_nigeria.base_url' => 'https://www.bulksmsnigeria.com/api/v2',
            'services.bulksms_nigeria.gateway' => 'direct-refund',
            'services.bulksms_nigeria.dry_run' => $dryRun,
        ]);
    }
}
