<?php

namespace App\Http\Controllers;

use App\Models\PaystackTransaction;
use App\Models\StaffingRequest;
use App\Services\PaystackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PaystackController extends Controller
{
    protected PaystackService $paystackService;

    public function __construct(PaystackService $paystackService)
    {
        $this->paystackService = $paystackService;
    }

    /**
     * Initialize Paystack Checkout Transaction.
     */
    public function initialize(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'staffing_request_id' => ['required', 'integer', 'exists:staffing_requests,id'],
            'email' => ['nullable', 'email'],
        ]);

        $user = Auth::user();
        $staffingRequest = StaffingRequest::findOrFail($validated['staffing_request_id']);

        if (
            !$user
            || (!$user->is_admin && (
                $user->role !== 'client'
                || (int) $staffingRequest->user_id !== (int) $user->id
            ))
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action on this booking request.',
            ], 403);
        }

        if (in_array($staffingRequest->payment_status, ['paid', 'paid_to_admin', 'released_to_crew'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This booking has already been paid.',
            ], 409);
        }

        $bookingCurrency = strtoupper((string) ($staffingRequest->currency ?: 'KES'));
        if (!in_array($bookingCurrency, ['KES', 'USD'], true) || (float) $staffingRequest->budget <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'This booking does not have a payable budget.',
            ], 422);
        }

        $kesBudget = (int) round((float) $staffingRequest->budget * ($bookingCurrency === 'USD' ? 130 : 1));
        $amount = (float) round($kesBudget * 0.5);
        $currency = 'KES';
        $email = $validated['email'] ?? $staffingRequest->email;

        $result = $this->paystackService->initializePayment(
            email: $email,
            amount: $amount,
            currency: $currency,
            staffingRequestId: $staffingRequest->id,
            userId: $staffingRequest->user_id
        );

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'reference' => $result['reference'],
                'access_code' => $result['access_code'] ?? null,
                'authorization_url' => $result['authorization_url'] ?? null,
                'amount' => $amount,
                'currency' => $currency,
                'message' => $result['message'] ?? 'Payment initialized successfully.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message'] ?? 'Failed to initialize payment with Paystack.',
        ], 422);
    }

    /**
     * Paystack Callback Route (after client completes payment on Paystack).
     */
    public function callback(Request $request): RedirectResponse
    {
        $reference = $request->query('reference') ?: $request->query('trxref');

        if (!$reference) {
            return redirect()->route('client.dashboard')
                ->with('error', 'Paystack payment reference was missing from callback.');
        }

        $result = $this->paystackService->verifyPayment($reference);

        if ($result['success'] && ($result['is_paid'] ?? false)) {
            $tx = $result['transaction'] ?? null;
            $amtStr = $tx ? number_format((float) $tx->amount, 2) . ' ' . $tx->currency : 'deposit';

            return redirect()->route('client.dashboard')
                ->with('success', "Payment of {$amtStr} verified via Paystack! 50% Escrow deposit secured.");
        }

        return redirect()->route('client.dashboard')
            ->with('error', $result['message'] ?? 'Paystack payment could not be confirmed. If charged, status will update shortly.');
    }

    /**
     * Check Transaction Status via JSON polling.
     */
    public function status(string $reference): JsonResponse
    {
        $transaction = PaystackTransaction::where('reference', $reference)->first();

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'status' => 'not_found',
                'message' => 'Transaction not found.',
            ], 404);
        }

        $user = Auth::user();
        if (!$user || (!$user->is_admin && (int) $transaction->user_id !== (int) $user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this transaction.',
            ], 403);
        }

        // If pending, verify live with Paystack
        if ($transaction->status === 'pending' && config('paystack.secret_key')) {
            $this->paystackService->verifyPayment($reference);
            $transaction->refresh();
        }

        return response()->json([
            'success' => true,
            'status' => $transaction->status,
            'is_paid' => $transaction->status === 'success',
            'amount' => $transaction->amount,
            'currency' => $transaction->currency,
            'channel' => $transaction->channel,
            'paid_at' => $transaction->paid_at?->toIso8601String(),
        ]);
    }

    /**
     * Webhook receiver for Paystack events.
     */
    public function webhook(Request $request): JsonResponse
    {
        $signature = $request->header('x-paystack-signature');
        $payload = $request->all();

        Log::info('Incoming Paystack Webhook Event', [
            'event' => $payload['event'] ?? 'unknown',
            'signature' => $signature ? 'present' : 'none',
        ]);

        $result = $this->paystackService->handleWebhook($payload, $signature);

        if (!($result['success'] ?? false)) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message'] ?? 'Paystack webhook could not be verified.',
            ], 401);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Webhook received and processed',
        ]);
    }
}
