<?php

namespace Tests\Feature;

use App\Domain\Admissions\Actions\StartApplication;
use App\Domain\Finance\Actions\StartApplicationPayment;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\Application;
use App\Models\Payment;
use App\Models\ProgrammeFamily;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApplicationPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_flutterwave_webhook_verifies_and_records_the_application_fee_once(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $application = $this->makeApplicationDraft($user);
        Config::set('services.flutterwave.secret', 'test-flutterwave-secret');
        Config::set('services.flutterwave.webhook_secret', 'test-webhook-secret');
        $providerReference = null;
        Http::preventStrayRequests();
        Http::fake([
            'https://api.flutterwave.com/v3/payments' => function (ClientRequest $request) use (&$providerReference) {
                $providerReference = $request['tx_ref'];

                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'link' => 'https://checkout.example.test/application',
                        'tx_ref' => $providerReference,
                    ],
                ]);
            },
            'https://api.flutterwave.com/v3/transactions/123456/verify' => function () use (&$providerReference) {
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'status' => 'successful',
                        'amount' => '5000.00',
                        'currency' => 'NGN',
                        'tx_ref' => $providerReference,
                    ],
                ]);
            },
        ]);

        $checkoutUrl = app(StartApplicationPayment::class)->execute($user, $application);
        $payment = Payment::query()->where('application_id', $application->id)->firstOrFail();
        $payload = [
            'event' => 'charge.completed',
            'data' => [
                'tx_ref' => $payment->provider_reference,
                'id' => 123456,
            ],
        ];

        $this->postJson(route('webhooks.flutterwave'), $payload, ['verif-hash' => 'test-webhook-secret'])
            ->assertOk()
            ->assertJson(['status' => 'successful']);

        $this->postJson(route('webhooks.flutterwave'), $payload, ['verif-hash' => 'test-webhook-secret'])
            ->assertOk()
            ->assertJson(['status' => 'successful']);

        $application->refresh();
        $payment->refresh();
        $this->assertSame('https://checkout.example.test/application', $checkoutUrl);
        $this->assertSame('successful', $payment->status);
        $this->assertSame('NGN', $payment->currency);
        $this->assertSame('5000.00', $payment->amount);
        $this->assertNull($payment->student_enrolment_id);
        $this->assertSame('In Progress', $application->status);
        $this->assertNotNull($application->paid_at);
        $this->assertDatabaseCount('payment_allocations', 0);
        Http::assertSentCount(2);
    }

    public function test_flutterwave_amount_mismatch_does_not_unlock_the_application_form(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $application = $this->makeApplicationDraft($user);
        Config::set('services.flutterwave.secret', 'test-flutterwave-secret');
        $providerReference = null;
        Http::preventStrayRequests();
        Http::fake([
            'https://api.flutterwave.com/v3/payments' => function (ClientRequest $request) use (&$providerReference) {
                $providerReference = $request['tx_ref'];

                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'link' => 'https://checkout.example.test/application',
                        'tx_ref' => $providerReference,
                    ],
                ]);
            },
            'https://api.flutterwave.com/v3/transactions/789/verify' => function () use (&$providerReference) {
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'status' => 'successful',
                        'amount' => '4999.00',
                        'currency' => 'NGN',
                        'tx_ref' => $providerReference,
                    ],
                ]);
            },
        ]);

        app(StartApplicationPayment::class)->execute($user, $application);
        $payment = Payment::query()->where('application_id', $application->id)->firstOrFail();

        $this->actingAs($user)
            ->from(route('admissions.applications'))
            ->get(route('admissions.application-payments.return', [
                'payment' => $payment,
                'transaction_id' => '789',
            ]))
            ->assertRedirect(route('admissions.applications'))
            ->assertSessionHasErrors('payment');

        $this->assertSame('pending', $payment->refresh()->status);
        $this->assertSame('Awaiting Payment', $application->refresh()->status);
    }

    private function makeApplicationDraft(User $user): Application
    {
        $family = ProgrammeFamily::factory()->create([
            'application_fee' => '5000.00',
            'fee_currency' => 'NGN',
        ]);
        $programme = AdmissionProgramme::query()->create([
            'name' => 'Computer Studies',
            'code' => 'CS-APP',
            'programme_family_id' => $family->id,
            'status' => 'active',
        ]);
        $session = AcademicSession::query()->create([
            'name' => '2026/2027',
            'code' => 'APP-2026-27',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'is_current' => true,
            'status' => 'active',
        ]);

        return app(StartApplication::class)->execute(
            $user,
            $family->id,
            $programme->id,
            $session->id,
        );
    }
}
