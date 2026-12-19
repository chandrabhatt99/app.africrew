<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Professional;
use App\Models\Review;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileParityController extends Controller
{
    public function getAvailabilityCalendar(Request $request): JsonResponse
    {
        $crew = $request->user();
        if (!$crew instanceof Professional) {
            return response()->json(['success' => false, 'message' => 'Crew authentication required.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'availability' => $crew->availability ?? 'Available',
                'availability_dates' => $crew->availability_dates ?? [],
                'blocked_dates' => $crew->blocked_dates ?? [],
            ],
        ]);
    }

    public function updateAvailabilityCalendar(Request $request): JsonResponse
    {
        $crew = $request->user();
        if (!$crew instanceof Professional) {
            return response()->json(['success' => false, 'message' => 'Crew authentication required.'], 403);
        }

        $validated = $request->validate([
            'availability' => ['nullable', 'in:Available,Busy,Off'],
            'availability_dates' => ['nullable', 'array'],
            'blocked_dates' => ['nullable', 'array'],
            'action' => ['nullable', 'in:available,block,bulk_block,unblock'],
            'dates' => ['nullable', 'array'],
        ]);

        $blocked = is_array($crew->blocked_dates) ? $crew->blocked_dates : [];
        if (!empty($validated['dates']) && !empty($validated['action'])) {
            if (in_array($validated['action'], ['block', 'bulk_block'], true)) {
                $blocked = array_values(array_unique(array_merge($blocked, $validated['dates'])));
            } elseif (in_array($validated['action'], ['available', 'unblock'], true)) {
                $blocked = array_values(array_diff($blocked, $validated['dates']));
            }
        }

        $crew->update([
            'availability' => $validated['availability'] ?? $crew->availability,
            'availability_dates' => $validated['availability_dates'] ?? $crew->availability_dates,
            'blocked_dates' => $validated['blocked_dates'] ?? $blocked,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Availability calendar updated.',
            'data' => [
                'availability' => $crew->availability,
                'availability_dates' => $crew->availability_dates ?? [],
                'blocked_dates' => $crew->blocked_dates ?? [],
            ],
        ]);
    }

    public function signContractPostPayment(Request $request, int $id): JsonResponse
    {
        $contract = Contract::findOrFail($id);
        $user = $request->user();

        $validated = $request->validate([
            'signature' => ['required', 'string'],
            'role' => ['nullable', 'in:client,crew'],
        ]);

        $isCrew = $user instanceof Professional;
        $role = $validated['role'] ?? ($isCrew ? 'crew' : 'client');

        if ($role === 'crew') {
            $contract->professional_signature = $validated['signature'];
            $contract->professional_signed_at = now();
        } else {
            $contract->client_signature = $validated['signature'];
            $contract->client_signed_at = now();
        }

        if ($contract->client_signed_at && $contract->professional_signed_at) {
            $contract->status = 'signed';
        }

        $contract->save();

        return response()->json([
            'success' => true,
            'message' => 'Contract signed successfully.',
            'data' => $contract,
        ]);
    }

    public function respondToReview(Request $request, int $id): JsonResponse
    {
        $crew = $request->user();
        if (!$crew instanceof Professional) {
            return response()->json(['success' => false, 'message' => 'Crew authentication required.'], 403);
        }

        $validated = $request->validate([
            'response' => ['required', 'string', 'max:2000'],
        ]);

        $review = Review::where('id', $id)->where('professional_id', $crew->id)->firstOrFail();
        $review->update([
            'professional_response' => $validated['response'],
            'responded_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review response saved.',
            'data' => $review,
        ]);
    }

    public function reportReview(Request $request, int $id): JsonResponse
    {
        $crew = $request->user();
        if (!$crew instanceof Professional) {
            return response()->json(['success' => false, 'message' => 'Crew authentication required.'], 403);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $review = Review::where('id', $id)->where('professional_id', $crew->id)->firstOrFail();
        $review->update([
            'is_reported' => true,
            'report_reason' => $validated['reason'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review reported to moderation.',
            'data' => $review,
        ]);
    }

    public function messageGroups(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [],
        ]);
    }

    public function messageComplaints(Request $request): JsonResponse
    {
        $user = $request->user();
        $tickets = SupportTicket::query()
            ->when($user instanceof Professional, fn ($q) => $q->where('professional_id', $user->id))
            ->when(!($user instanceof Professional) && $user, fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $tickets,
        ]);
    }
}
