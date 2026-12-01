<?php

namespace Tests\Feature;

use App\Models\MpesaTransaction;
use App\Models\PaystackTransaction;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Services\MpesaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaystackPaymentSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_paystack_simulation_endpoint_is_not_registered(): void
    {
        $this->postJson('/payments/paystack/simulate-success', [
            'reference' => 'untrusted-reference',
        ])->assertNotFound();
    }

    public function test_mpesa_simulation_endpoints_are_not_registered(): void
    {
        $this->postJson('/payments/mpesa/simulate-success')->assertNotFound();
        $this->postJson('/payments/mpesa/simulate-failure')->assertNotFound();
        $this->postJson('/api/mpesa/simulate-success')->assertNotFound();
    }

    public function test_payment_initialization_fails_closed_without_provider_credentials(): void
    {
        $client = $this->createClient();
        $booking = $this->createBooking($client);
        config(['paystack.secret_key' => '']);

        $this->actingAs($client)
            ->postJson('/payments/paystack/initialize', [
                'staffing_request_id' => $booking->id,
                'amount' => 1,
                'email' => $client->email,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('paystack_transactions', 0);
    }

    public function test_only_the_booking_owner_can_initialize_its_payment(): void
    {
        $owner = $this->createClient('owner@example.test');
        $otherClient = $this->createClient('other@example.test');
        $booking = $this->createBooking($owner);

        $this->actingAs($otherClient)
            ->postJson('/payments/paystack/initialize', [
                'staffing_request_id' => $booking->id,
                'amount' => 1,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('paystack_transactions', 0);
    }

    public function test_payment_amount_is_derived_from_booking_budget(): void
    {
        $client = $this->createClient();
        $booking = $this->createBooking($client, ['budget' => 10000, 'currency' => 'KES']);
        config([
            'paystack.secret_key' => 'test-secret',
            'paystack.payment_url' => 'https://api.paystack.co',
        ]);
        Http::fake([
            '*paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'access_code' => 'test-access-code',
                    'authorization_url' => 'https://checkout.paystack.com/test',
                ],
            ]),
        ]);

        $this->actingAs($client)
            ->postJson('/payments/paystack/initialize', [
                'staffing_request_id' => $booking->id,
                'amount' => 1,
                'currency' => 'USD',
                'email' => $client->email,
            ])
            ->assertOk()
            ->assertJsonPath('amount', 5000)
            ->assertJsonPath('currency', 'KES');

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://api.paystack.co/transaction/initialize'
            && $request['amount'] === 500000
            && $request['currency'] === 'KES'
        );

        $this->assertDatabaseHas('paystack_transactions', [
            'staffing_request_id' => $booking->id,
            'user_id' => $client->id,
            'amount' => 5000,
            'currency' => 'KES',
        ]);
    }

    public function test_provider_amount_mismatch_does_not_mark_booking_as_paid(): void
    {
        $client = $this->createClient();
        $booking = $this->createBooking($client, ['budget' => 10000, 'currency' => 'KES']);
        $reference = 'AFR_PSTK_TEST_REFERENCE';
        PaystackTransaction::create([
            'staffing_request_id' => $booking->id,
            'user_id' => $client->id,
            'reference' => $reference,
            'amount' => 5000,
            'currency' => 'KES',
            'status' => 'pending',
            'customer_email' => $client->email,
        ]);
        config([
            'paystack.secret_key' => 'test-secret',
            'paystack.payment_url' => 'https://api.paystack.co',
        ]);
        Http::fake([
            '*paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => $reference,
                    'status' => 'success',
                    'amount' => 1000,
                    'currency' => 'KES',
                    'paid_at' => now()->toIso8601String(),
                ],
            ]),
        ]);

        $this->actingAs($client)
            ->getJson("/payments/paystack/status/{$reference}")
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('is_paid', false);

        $this->assertDatabaseHas('paystack_transactions', [
            'reference' => $reference,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('staffing_requests', [
            'id' => $booking->id,
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_unverified_mpesa_callback_does_not_mark_booking_as_paid(): void
    {
        $client = $this->createClient();
        $booking = $this->createBooking($client);
        $checkoutRequestId = 'ws_CO_UNVERIFIED_TEST';
        MpesaTransaction::create([
            'staffing_request_id' => $booking->id,
            'user_id' => $client->id,
            'merchant_request_id' => 'merchant-test-id',
            'checkout_request_id' => $checkoutRequestId,
            'phone_number' => '+254700000000',
            'amount' => 5000,
            'status' => 'pending',
        ]);
        config([
            'mpesa.env' => 'sandbox',
            'mpesa.consumer_key' => '',
            'mpesa.consumer_secret' => '',
        ]);

        $this->postJson('/api/mpesa/stk-callback', [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'merchant-test-id',
                    'CheckoutRequestID' => $checkoutRequestId,
                    'ResultCode' => 0,
                    'ResultDesc' => 'Successful payment',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => 5000],
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'TEST123'],
                        ],
                    ],
                ],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('mpesa_transactions', [
            'checkout_request_id' => $checkoutRequestId,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('staffing_requests', [
            'id' => $booking->id,
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_verified_mpesa_callback_replay_does_not_process_payment_twice(): void
    {
        Mail::fake();
        $client = $this->createClient();
        $booking = $this->createBooking($client);
        $checkoutRequestId = 'ws_CO_VERIFIED_TEST';
        MpesaTransaction::create([
            'staffing_request_id' => $booking->id,
            'user_id' => $client->id,
            'merchant_request_id' => 'merchant-test-id',
            'checkout_request_id' => $checkoutRequestId,
            'phone_number' => '+254700000000',
            'amount' => 5000,
            'status' => 'pending',
        ]);
        Cache::forget('mpesa_access_token_sandbox');
        config([
            'mpesa.env' => 'sandbox',
            'mpesa.consumer_key' => 'test-consumer-key',
            'mpesa.consumer_secret' => 'test-consumer-secret',
            'mpesa.sandbox_url' => 'https://sandbox.safaricom.co.ke',
        ]);
        Http::fake([
            '*oauth/v1/generate*' => Http::response(['access_token' => 'test-access-token'], 200),
            '*mpesa/stkpushquery/v1/query' => Http::response([
                'ResultCode' => 0,
                'ResultDesc' => 'The service request is processed successfully.',
            ], 200),
        ]);

        $payload = [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'merchant-test-id',
                    'CheckoutRequestID' => $checkoutRequestId,
                    'ResultCode' => 0,
                    'ResultDesc' => 'Successful payment',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => 5000],
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'TEST123'],
                        ],
                    ],
                ],
            ],
        ];

        $service = app(MpesaService::class);
        $this->assertSame('completed', $service->handleStkCallback($payload)['status']);
        $this->assertSame('completed', $service->handleStkCallback($payload)['status']);

        $this->assertDatabaseHas('mpesa_transactions', [
            'checkout_request_id' => $checkoutRequestId,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('staffing_requests', [
            'id' => $booking->id,
            'payment_status' => 'paid_to_admin',
            'payment_amount' => 5000,
        ]);
    }

    private function createClient(string $email = 'client@example.test'): User
    {
        return User::create([
            'name' => 'Test Client',
            'email' => $email,
            'password' => 'SecurePassword123!',
            'role' => 'client',
        ]);
    }

    private function createBooking(User $client, array $overrides = []): StaffingRequest
    {
        return StaffingRequest::create(array_merge([
            'user_id' => $client->id,
            'full_name' => 'Test Client',
            'email' => $client->email,
            'phone' => '+254700000000',
            'event_name' => 'Test Event',
            'category' => 'Ushers',
            'staff_count' => 1,
            'event_date' => now()->addWeek()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'location' => 'Nairobi',
            'budget' => 10000,
            'currency' => 'KES',
        ], $overrides));
    }
}
