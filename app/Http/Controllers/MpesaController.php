<?php

namespace App\Http\Controllers;

use App\Models\MpesaTransaction;
use App\Models\StaffingRequest;
use App\Services\MpesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MpesaController extends Controller
{
    protected MpesaService $mpesaService;

    public function __construct(MpesaService $mpesaService)
    {
        $this->mpesaService = $mpesaService;
    }

    /**
     * Initiate Lipa na M-Pesa Online (STK Push) from Client, Admin, or Mobile API.
     */
    public function stkPush(Request $request): JsonResponse
    {
        // Parameter aliases support (phone vs phone_number, booking_id vs staffing_request_id)
        if (!$request->has('phone') && $request->has('phone_number')) {
            $request->merge(['phone' => $request->input('phone_number')]);
        }
        if (!$request->has('staffing_request_id')) {
            if ($request->has('booking_id')) {
                $request->merge(['staffing_request_id' => $request->input('booking_id')]);
            } elseif ($request->has('request_id')) {
                $request->merge(['staffing_request_id' => $request->input('request_id')]);
            }
        }

        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:1'],
            'staffing_request_id' => ['nullable', 'integer', 'exists:staffing_requests,id'],
            'account_reference' => ['nullable', 'string', 'max:12'],
            'transaction_desc' => ['nullable', 'string', 'max:20'],
        ]);

        $staffingRequestId = $validated['staffing_request_id'] ?? null;
        $accountReference = $validated['account_reference'] ?? ($staffingRequestId ? "Order #{$staffingRequestId}" : 'AfriCrew');
        $transactionDesc = $validated['transaction_desc'] ?? 'Escrow Payment';
        $userId = Auth::id();

        // If staffing_request_id is provided, verify client owns it if user is authenticated and not admin
        if ($staffingRequestId && Auth::check() && !Auth::user()->is_admin) {
            $staffingRequest = StaffingRequest::find($staffingRequestId);
            if ($staffingRequest && $staffingRequest->user_id && $staffingRequest->user_id !== $userId && $staffingRequest->email !== Auth::user()->email) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized action on this booking request.',
                ], 403);
            }
        }

        $result = $this->mpesaService->stkPush(
            phoneNumber: $validated['phone'],
            amount: (float) $validated['amount'],
            accountReference: $accountReference,
            transactionDesc: $transactionDesc,
            staffingRequestId: $staffingRequestId,
            userId: $userId
        );

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'checkout_request_id' => $result['checkout_request_id'],
                'message' => $result['customer_message'] ?? 'STK push prompt sent to your mobile phone.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message'] ?? 'Failed to send M-Pesa prompt. Please try again.',
        ], 422);
    }

    /**
     * Webhook receiver for Safaricom STK Push CallBack.
     */
    public function stkCallback(Request $request): JsonResponse
    {
        $payload = $request->all();

        Log::info('Incoming Safaricom STK Push Webhook', ['payload' => $payload]);

        $this->mpesaService->handleStkCallback($payload);

        // Safaricom expects this standard confirmation response
        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Callback received and processed successfully',
        ]);
    }

    /**
     * Check STK Push transaction status (used by front-end polling).
     */
    public function checkStatus(string $checkoutRequestId): JsonResponse
    {
        $transaction = MpesaTransaction::where('checkout_request_id', $checkoutRequestId)->first();

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'status' => 'not_found',
                'message' => 'Transaction not found.',
            ], 404);
        }

        // If still pending, query Safaricom directly to check real-time status
        if ($transaction->status === 'pending' && config('mpesa.consumer_key')) {
            $this->mpesaService->queryStkPushStatus($checkoutRequestId);
            $transaction->refresh();
        }

        return response()->json([
            'success' => true,
            'status' => $transaction->status, // pending, completed, failed, cancelled
            'is_paid' => $transaction->status === 'completed',
            'receipt' => $transaction->mpesa_receipt_number,
            'amount' => $transaction->amount,
            'phone' => $transaction->phone_number,
            'result_desc' => $transaction->result_desc,
        ]);
    }

    /**
     * C2B Validation Webhook.
     */
    public function c2bValidation(Request $request): JsonResponse
    {
        Log::info('C2B Validation Hook', ['payload' => $request->all()]);
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    /**
     * C2B Confirmation Webhook.
     */
    public function c2bConfirmation(Request $request): JsonResponse
    {
        $payload = $request->all();
        Log::info('C2B Confirmation Hook', ['payload' => $payload]);

        $transId = $payload['TransID'] ?? null;
        $amount = (float) ($payload['TransAmount'] ?? 0);
        $phone = (string) ($payload['MSISDN'] ?? '');
        $billRef = (string) ($payload['BillRefNumber'] ?? '');

        if ($transId) {
            MpesaTransaction::create([
                'transaction_type' => 'C2B',
                'mpesa_receipt_number' => $transId,
                'phone_number' => $phone,
                'amount' => $amount,
                'account_reference' => $billRef,
                'status' => 'completed',
                'result_code' => 0,
                'result_desc' => 'Direct C2B Paybill payment completed',
                'transaction_date' => now(),
                'raw_callback_payload' => $payload,
            ]);
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Confirmation received successfully']);
    }
}
