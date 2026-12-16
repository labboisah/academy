<?php

namespace App\Domain\Communication\Providers;

use App\Domain\Communication\Contracts\SmsProvider;
use App\Domain\Communication\Data\SmsDeliveryResult;
use App\Domain\Communication\Exceptions\SmsProviderException;
use App\Domain\Communication\SmsMessage;
use App\Domain\Communication\SmsPhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BulkSmsNigeriaProvider implements SmsProvider
{
    public function send(string $phoneNumber, string $message, ?string $gateway = null): SmsDeliveryResult
    {
        $recipient = SmsPhoneNumber::normalize($phoneNumber);
        $smsMessage = new SmsMessage(
            $message,
            $gateway ?? (string) config('services.bulksms_nigeria.gateway', 'direct-refund'),
        );
        $senderId = config('services.bulksms_nigeria.sender_id');

        if (! is_string($senderId) || ! preg_match('/^[A-Za-z0-9]{3,11}$/', $senderId)) {
            throw new RuntimeException('BulkSMS Nigeria sender ID is missing or invalid.');
        }

        if (config('services.bulksms_nigeria.dry_run')) {
            return SmsDeliveryResult::simulated($smsMessage->gateway);
        }

        $apiToken = config('services.bulksms_nigeria.api_token');
        if (! is_string($apiToken) || $apiToken === '') {
            throw new RuntimeException('BulkSMS Nigeria API token is not configured.');
        }

        $baseUrl = rtrim((string) config('services.bulksms_nigeria.base_url'), '/');
        $urlParts = parse_url($baseUrl);
        if (! is_array($urlParts)
            || ($urlParts['scheme'] ?? null) !== 'https'
            || ! is_string($urlParts['host'] ?? null)
            || isset($urlParts['user'])
            || isset($urlParts['pass'])
            || isset($urlParts['query'])
            || isset($urlParts['fragment'])) {
            throw new RuntimeException('BulkSMS Nigeria API URL must be a valid HTTPS base URL.');
        }

        $endpoint = str_ends_with($baseUrl, '/sms') ? $baseUrl : $baseUrl.'/sms';
        try {
            $response = Http::acceptJson()
                ->withToken($apiToken)
                ->connectTimeout(3)
                ->timeout(15)
                ->post($endpoint, [
                    'from' => $senderId,
                    'to' => $recipient,
                    'body' => $smsMessage->body,
                    'gateway' => $smsMessage->gateway,
                ]);
        } catch (ConnectionException) {
            throw new SmsProviderException(
                'The SMS provider connection failed. Delivery could not be confirmed; check the provider delivery status before manually retrying.',
                null,
                null,
            );
        }

        $payload = $response->json();
        $data = is_array($payload) && is_array($payload['data'] ?? null)
            ? $payload['data']
            : [];
        $messageId = $data['message_id'] ?? $data['id'] ?? null;
        if (is_int($messageId)) {
            $messageId = (string) $messageId;
        }

        if (! $response->successful()
            || ! is_array($payload)
            || ($payload['status'] ?? null) !== 'success'
            || ! is_string($messageId)
            || $messageId === '') {
            $providerCode = is_array($payload) && is_string($payload['code'] ?? null)
                ? $payload['code']
                : null;
            if ($providerCode !== null && ! preg_match('/^[A-Za-z0-9._-]{1,64}$/', $providerCode)) {
                $providerCode = null;
            }
            $errorCode = $providerCode ?? 'invalid_response';

            throw new SmsProviderException(
                'BulkSMS Nigeria did not accept the SMS (HTTP '.$response->status().', code '.$errorCode.').',
                $response->status(),
                $providerCode,
            );
        }

        $usedGateway = $data['gateway_used'] ?? $smsMessage->gateway;

        return SmsDeliveryResult::accepted(
            $messageId,
            is_string($usedGateway) ? $usedGateway : $smsMessage->gateway,
        );
    }
}
