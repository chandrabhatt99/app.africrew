<?php

namespace App\Services;

use App\Models\PaystackTransaction;
use App\Models\StaffingRequest;
use App\Services\EmailNotificationService;
use App\Services\SmsNotificationService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaystackService
{
    protected string $secretKey;
    protected string $publicKey;
    protected string $baseUrl;
    protected string $defaultCurrency;

    public function __construct()
    {
        $this->secretKey = (string) config('paystack.secret_key', '');
        $this->publicKey = (string) config('paystack.public_key', '');
        $this->baseUrl = (string) config('paystack.payment_url', 'https://api.paystack.co');
        $this->defaultCurrency = (string) config('paystack.currency', 'KES');
    }

    /**
     * Initialize Paystack Payment (Card, Apple Pay, Mobile Money, Bank Transfer).
     *
     * @param string $email Customer email address
     * @param float $amount Amount in major currency units (e.g. 5000 KES)
     * @param string|null $currency Currency code (KES, USD, NGN, etc.)
     * @param int|null $staffingRequestId Associated booking order ID
     * @param int|null $userId Authenticated client ID
     * @param string|null $callbackUrl Return URL after checkout
     * @param array $extraMetadata Custom metadata tags
     * @return array
     */
    public function initializePayment(
        string $email,
        float $amount,
        ?string $currency = null,
        ?int $staffingRequestId = null,
        ?int $userId = null,
        ?string $callbackUrl = null,
        array $extraMetadata = []
    ): array {
        if ($amount < 1) {
            return [
                'success' => false,
                'message' => 'Payment amount must be greater than zero.',
            ];
        }

        $currency = strtoupper($currency ?: $this->defaultCurrency);
        $reference = 'AFR_PSTK_' . date('YmdHis') . '_' . strtoupper(substr(uniqid(), -6));
        $callbackUrl = $callbackUrl ?: route('payments.paystack.callback');

        // Paystack expects amount in lowest currency subunit (cents / kobo, i.e. amount * 100)
        $amountInSubunits = (int) round($amount * 100);

        $metadata = array_merge([
            'staffing_request_id' => $staffingRequestId,
            'user_id' => $userId,
            'platform' => 'AfriCrew Escrow',
            'custom_fields' => [
                [
                    'display_name' => 'Booking Order',
                    'variable_name' => 'order_id',
                    'value' => $staffingRequestId ? "#{$staffingRequestId}" : 'N/A',
                ],
            ],
        ], $extraMetadata);

        // Never create a payable transaction without provider credentials.
        if (empty($this->secretKey)) {
            return [
                'success' => false,
                'message' => 'Paystack is not configured. Please contact support.',
            ];
        }

        try {
            $response = Http::withToken($this->secretKey)
                ->timeout(20)
                ->post("{$this->baseUrl}/transaction/initialize", [
                    'email' => $email,
                    'amount' => $amountInSubunits,
                    'currency' => $currency,
                    'reference' => $reference,
                    'callback_url' => $callbackUrl,
                    'metadata' => $metadata,
                    'channels' => ['card', 'mobile_money', 'bank_transfer', 'apple_pay', 'ussd'],
                ]);

            $data = $response->json();

            Log::info('Paystack Initialize Response', ['status' => $response->status(), 'data' => $data]);

            if ($response->successful() && ($data['status'] ?? false)) {
                $accessCode = $data['data']['access_code'] ?? null;
                $authUrl = $data['data']['authorization_url'] ?? null;

                $transaction = PaystackTransaction::create([
                    'staffing_request_id' => $staffingRequestId,
                    'user_id' => $userId,
                    'reference' => $reference,
                    'access_code' => $accessCode,
                    'amount' => $amount,
                    'currency' => $currency,
                    'status' => 'pending',
                    'customer_email' => $email,
                    'metadata' => $metadata,
                    'raw_response' => $data,
                ]);

                return [
                    'success' => true,
                    'reference' => $reference,
                    'access_code' => $accessCode,
                    'authorization_url' => $authUrl,
                    'message' => 'Paystack checkout session created.',
                ];
            }

            return [
                'success' => false,
                'message' => $data['message'] ?? 'Failed to initialize Paystack checkout.',
                'raw' => $data,
            ];
        } catch (Exception $e) {
            Log::error('Paystack Initialize Exception: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Error contacting Paystack: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Verify Paystack Transaction Status.
     */
    public function verifyPayment(string $reference): array
    {
        $transaction = PaystackTransaction::where('reference', $reference)->first();

        if (!$transaction) {
            return [
                'success' => false,
                'message' => 'Transaction not found.',
            ];
        }

        if (empty($this->secretKey)) {
            return [
                'success' => false,
                'message' => 'Paystack is not configured. Payment cannot be verified.',
            ];
        }

        try {
            $response = Http::withToken($this->secretKey)
                ->timeout(20)
                ->get("{$this->baseUrl}/transaction/verify/{$reference}");

            $data = $response->json();

            Log::info('Paystack Verify Response', ['status' => $response->status(), 'data' => $data]);

            if ($response->successful() && ($data['status'] ?? false)) {
                $verifiedData = $data['data'] ?? null;
                $status = is_array($verifiedData) ? ($verifiedData['status'] ?? null) : null;
                $paidAmountInSubunits = is_array($verifiedData) ? ($verifiedData['amount'] ?? null) : null;
                $verifiedReference = is_array($verifiedData) ? ($verifiedData['reference'] ?? null) : null;
                $verifiedCurrency = is_array($verifiedData) ? strtoupper((string) ($verifiedData['currency'] ?? '')) : '';

                if (
                    !is_array($verifiedData)
                    || $verifiedReference !== $reference
                    || !is_numeric($paidAmountInSubunits)
                    || (int) $paidAmountInSubunits !== (int) round((float) $transaction->amount * 100)
                    || $verifiedCurrency !== strtoupper((string) $transaction->currency)
                    || !in_array($status, ['success', 'failed', 'abandoned', 'pending', 'ongoing'], true)
                ) {
                    Log::warning('Paystack verification response did not match the local transaction.', [
                        'reference' => $reference,
                    ]);

                    return [
                        'success' => false,
                        'message' => 'Paystack payment details did not match the expected transaction.',
                    ];
                }

                $channel = $verifiedData['channel'] ?? null;
                $paidAtStr = $verifiedData['paid_at'] ?? null;
                $paidAt = $paidAtStr ? Carbon::parse($paidAtStr) : now();
                $paystackId = $verifiedData['id'] ?? null;

                $transaction->update([
                    'status' => $status,
                    'channel' => $channel,
                    'paid_at' => ($status === 'success') ? $paidAt : null,
                    'paystack_transaction_id' => $paystackId,
                    'raw_response' => $data,
                ]);

                if ($status === 'success' && $transaction->staffing_request_id) {
                    $this->markStaffingRequestPaid($transaction);
                }

                return [
                    'success' => true,
                    'is_paid' => ($status === 'success'),
                    'status' => $status,
                    'transaction' => $transaction,
                    'data' => $verifiedData,
                ];
            }

            return [
                'success' => false,
                'message' => $data['message'] ?? 'Could not verify Paystack payment.',
            ];
        } catch (Exception $e) {
            Log::error('Paystack Verify Exception: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Handle incoming Paystack Webhook.
     */
    public function handleWebhook(array $payload, ?string $signature = null): array
    {
        Log::info('Incoming Paystack Webhook Payload', ['payload' => $payload]);

        $webhookSecret = config('paystack.webhook_secret') ?: $this->secretKey;

        if (empty($webhookSecret) || empty($signature)) {
            Log::warning('Paystack webhook rejected because its secret or signature is missing.');
            return ['success' => false, 'message' => 'Webhook signature could not be verified.'];
        }

        $rawBody = request()->getContent();
        $expectedSignature = hash_hmac('sha512', $rawBody, $webhookSecret);

        if (!hash_equals($expectedSignature, $signature)) {
            Log::warning('Paystack Webhook Signature Mismatch');
            return ['success' => false, 'message' => 'Invalid signature'];
        }

        $event = $payload['event'] ?? '';
        $data = $payload['data'] ?? [];

        if ($event === 'charge.success') {
            $reference = $data['reference'] ?? null;
            if ($reference) {
                return $this->verifyPayment($reference);
            }
        }

        return ['success' => true, 'event' => $event];
    }

    /**
     * Mark Staffing Request as paid and allocate escrow to crew.
     */
    public function markStaffingRequestPaid(PaystackTransaction $transaction): void
    {
        $staffingRequest = StaffingRequest::find($transaction->staffing_request_id);

        if (!$staffingRequest) {
            return;
        }

        // Avoid double processing if already marked paid
        if ($staffingRequest->payment_status === 'paid_to_admin') {
            return;
        }

        DB::transaction(function () use ($staffingRequest, $transaction) {
            $staffingRequest->update([
                'payment_status' => 'paid_to_admin',
                'payment_amount' => $transaction->amount,
                'payment_method' => 'paystack',
                'paid_at' => $transaction->paid_at ?: now(),
            ]);

            // Allocate escrow to assigned crew professionals
            $assignments = $staffingRequest->assignments()->with('professional')->get();
            if ($assignments->isNotEmpty()) {
                $assignedCount = $assignments->count();
                $perCrewPayout = round($transaction->amount / $assignedCount, 2);

                foreach ($assignments as $assignment) {
                    $prof = $assignment->professional;
                    if ($prof) {
                        $prof->increment('wallet_pending', $perCrewPayout);
                    }
                }
            }
        });

        // Send official payment receipt and payment confirmation email & SMS to client
        $receiptNo = 'PSTK-' . ($transaction->reference);
        EmailNotificationService::sendReceiptToClient($staffingRequest, $transaction->amount, $receiptNo);
        EmailNotificationService::sendPaymentConfirmedToClient($staffingRequest, $transaction->amount);
        SmsNotificationService::sendPaymentSuccessToClient(
            $staffingRequest,
            (float) $transaction->amount,
            $receiptNo
        );

        // Notify assigned crew that deposit is secured in escrow
        EmailNotificationService::sendDepositSecuredToAllCrew($staffingRequest);

        $pushService = app(FirebasePushService::class);
        if ($staffingRequest->user_id) {
            $pushService->sendToClient(
                (int) $staffingRequest->user_id,
                'Payment Confirmed',
                "KES " . number_format((float) $transaction->amount, 2) . " received for {$staffingRequest->event_name}.",
                ['type' => 'payment_confirmed', 'booking_id' => $staffingRequest->id]
            );
        }

        $assignments = $staffingRequest->assignments()->with('professional')->get();
        if ($assignments->isNotEmpty()) {
            $assignedCount = $assignments->count();
            $perCrewPayout = round($transaction->amount / $assignedCount, 2);
            foreach ($assignments as $assignment) {
                if ($assignment->professional) {
                    SmsNotificationService::sendDepositSecuredToCrew(
                        $assignment->professional,
                        $staffingRequest,
                        $perCrewPayout
                    );
                    $pushService->sendToCrew(
                        (int) $assignment->professional->id,
                        'Deposit Secured in Escrow',
                        "Client deposit secured for {$staffingRequest->event_name}.",
                        ['type' => 'deposit_secured', 'booking_id' => $staffingRequest->id]
                    );
                }
            }
        }

        Log::info('Paystack Escrow Deposit Secured for Staffing Request', [
            'booking_id' => $staffingRequest->id,
            'amount' => $transaction->amount,
            'currency' => $transaction->currency,
            'reference' => $transaction->reference,
        ]);
    }
}
