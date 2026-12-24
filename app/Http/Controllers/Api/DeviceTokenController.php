<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\Professional;
use App\Models\User;
use App\Services\FirebasePushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeviceTokenController extends Controller
{
    public function __construct(private readonly FirebasePushService $pushService)
    {
    }

    public function registerClientToken(Request $request): JsonResponse
    {
        $client = $this->resolveClient($request);
        if (!$client) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        return $this->storeToken($request, 'client', $client->id);
    }

    public function removeClientToken(Request $request): JsonResponse
    {
        $client = $this->resolveClient($request);
        if (!$client) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        return $this->deleteToken($request, 'client', $client->id);
    }

    public function testClientPush(Request $request): JsonResponse
    {
        $client = $this->resolveClient($request);
        if (!$client) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        return $this->sendTestPush($request, 'client', $client->id);
    }

    public function registerCrewToken(Request $request): JsonResponse
    {
        $crew = $this->resolveCrew($request);
        if (!$crew) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        return $this->storeToken($request, 'crew', $crew->id);
    }

    public function removeCrewToken(Request $request): JsonResponse
    {
        $crew = $this->resolveCrew($request);
        if (!$crew) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        return $this->deleteToken($request, 'crew', $crew->id);
    }

    public function testCrewPush(Request $request): JsonResponse
    {
        $crew = $this->resolveCrew($request);
        if (!$crew) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        return $this->sendTestPush($request, 'crew', $crew->id);
    }

    private function storeToken(Request $request, string $ownerType, int $ownerId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'fcm_token' => ['required', 'string', 'max:512'],
            'platform' => ['nullable', 'string', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation errors occurred.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $record = DeviceToken::updateOrCreate(
            ['token' => trim($request->input('fcm_token'))],
            [
                'owner_type' => $ownerType,
                'owner_id' => $ownerId,
                'platform' => $request->input('platform', 'android'),
                'device_name' => $request->input('device_name'),
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Device FCM token registered successfully.',
            'device_token_id' => $record->id,
            'firebase_configured' => $this->pushService->isConfigured(),
        ]);
    }

    private function deleteToken(Request $request, string $ownerType, int $ownerId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'fcm_token' => ['required', 'string', 'max:512'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation errors occurred.',
                'errors' => $validator->errors(),
            ], 422);
        }

        DeviceToken::where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->where('token', trim($request->input('fcm_token')))
            ->update(['is_active' => false]);

        return response()->json([
            'status' => true,
            'message' => 'Device FCM token unregistered.',
        ]);
    }

    private function sendTestPush(Request $request, string $ownerType, int $ownerId): JsonResponse
    {
        $title = (string) $request->input('title', 'AfriCrew Test Notification');
        $body = (string) $request->input('body', 'Firebase Cloud Messaging is connected!');

        $result = $this->pushService->sendNowToOwner($ownerType, $ownerId, $title, $body, [
            'type' => 'test_push',
            'owner_type' => $ownerType,
        ]);

        return response()->json([
            'status' => $result['sent'] > 0,
            'result' => $result,
        ], $result['sent'] > 0 ? 200 : ($result['skipped'] ? 422 : 502));
    }

    private function resolveClient(Request $request): ?User
    {
        $token = $request->bearerToken() ?: $request->header('X-API-TOKEN') ?: $request->input('api_token');
        if (!$token) {
            return null;
        }

        $user = User::where('api_token', hash('sha256', $token))->first();
        return $user && $user->role === 'client' && !$user->is_admin ? $user : null;
    }

    private function resolveCrew(Request $request): ?Professional
    {
        $token = $request->bearerToken() ?: $request->header('X-API-TOKEN') ?: $request->input('api_token');
        if (!$token) {
            return null;
        }

        return Professional::where('api_token', hash('sha256', $token))->first();
    }
}
