<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Professional;
use App\Models\User;
use App\Services\GoogleIdTokenVerifier;
use App\Services\GoogleTokenVerificationUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class GoogleMobileAuthController extends Controller
{
    public function __construct(private readonly GoogleIdTokenVerifier $googleIdTokenVerifier)
    {
    }

    public function client(Request $request): JsonResponse
    {
        $claims = $this->verifiedClaims($request);
        if ($claims instanceof JsonResponse) {
            return $claims;
        }

        $user = User::where('google_id', $claims['sub'])
            ->orWhere('email', $claims['email'])
            ->first();

        if ($user && ($user->is_admin || $user->role !== 'client')) {
            return response()->json([
                'status' => false,
                'message' => 'This Google account is not permitted to sign in as a client.',
            ], 403);
        }

        if (!$user) {
            $user = User::create([
                'name' => $claims['name'],
                'email' => $claims['email'],
                'password' => Hash::make(Str::random(40)),
                'role' => 'client',
                'google_id' => $claims['sub'],
                'avatar' => $claims['picture'],
                'auth_provider' => 'google',
                'email_verified_at' => now(),
            ]);
        } else {
            $user->update([
                'name' => $claims['name'],
                'google_id' => $claims['sub'],
                'avatar' => $claims['picture'] ?? $user->avatar,
                'auth_provider' => 'google',
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);
        }

        $apiToken = Str::random(60);
        $user->update(['api_token' => hash('sha256', $apiToken)]);

        return response()->json([
            'status' => true,
            'message' => 'Client signed in with Google successfully.',
            'token' => $apiToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'company_name' => $user->company_name,
                'role' => $user->role,
            ],
        ]);
    }

    public function crew(Request $request): JsonResponse
    {
        $claims = $this->verifiedClaims($request);
        if ($claims instanceof JsonResponse) {
            return $claims;
        }

        $professional = Professional::where('google_id', $claims['sub'])
            ->orWhere('email', $claims['email'])
            ->first();

        if ($professional && in_array($professional->status, ['rejected', 'suspended', 'deactivated'], true)) {
            return response()->json([
                'status' => false,
                'message' => 'This crew account is not currently allowed to sign in. Please contact AfriCrew support.',
            ], 403);
        }

        if (!$professional) {
            $baseUsername = Str::slug($claims['name']) ?: 'crew';
            $username = $baseUsername;
            $counter = 1;
            while (Professional::where('username', $username)->exists()) {
                $username = $baseUsername . $counter++;
            }

            $professional = Professional::create([
                'full_name' => $claims['name'],
                'username' => $username,
                'email' => $claims['email'],
                'password' => Hash::make(Str::random(40)),
                'category' => null,
                'country' => null,
                'google_id' => $claims['sub'],
                'auth_provider' => 'google',
                'profile_photo' => $claims['picture'],
                'status' => 'pending',
                'is_onboarded' => false,
                'email_verified_at' => now(),
            ]);
        } else {
            $professional->update([
                'full_name' => $claims['name'],
                'google_id' => $claims['sub'],
                'auth_provider' => 'google',
                'profile_photo' => $claims['picture'] ?? $professional->profile_photo,
                'email_verified_at' => $professional->email_verified_at ?? now(),
            ]);
        }

        $apiToken = Str::random(60);
        $professional->update(['api_token' => hash('sha256', $apiToken)]);

        return response()->json([
            'status' => true,
            'message' => 'Crew member signed in with Google successfully.',
            'token' => $apiToken,
            'token_type' => 'Bearer',
            'crew' => [
                'id' => $professional->id,
                'full_name' => $professional->full_name,
                'username' => $professional->username,
                'email' => $professional->email,
                'phone' => $professional->phone,
                'category' => $professional->category,
                'city' => $professional->city,
                'country' => $professional->country,
                'status' => $professional->status,
                'is_onboarded' => (bool) $professional->is_onboarded,
                'profile_photo_url' => $professional->profile_photo_url,
                'pipeline_status' => $professional->pipeline_status,
                'completion_percentage' => $professional->completion_percentage,
                'next_requirement' => $professional->next_incomplete_requirement,
            ],
        ]);
    }

    /**
     * @return array{sub: string, email: string, name: string, picture: ?string}|JsonResponse
     */
    private function verifiedClaims(Request $request): array|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_token' => ['required', 'string', 'max:8192'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation errors occurred.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $clientId = config('services.google.client_id')
            ?: (env('GOOGLE_CLIENT_ID') ?: '424675817865-rpkoetpcm93tv020vphpopirqa1j2qej.apps.googleusercontent.com');

        if (!is_string($clientId) || $clientId === '') {
            Log::error('Google mobile sign-in is unavailable because GOOGLE_CLIENT_ID is not configured.');

            return response()->json([
                'status' => false,
                'message' => 'Google sign-in is temporarily unavailable.',
            ], 503);
        }

        try {
            $claims = $this->googleIdTokenVerifier->verify($request->string('id_token')->toString(), $clientId);
        } catch (ConnectionException|GoogleTokenVerificationUnavailable $exception) {
            Log::warning('Google mobile token verification request failed.', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Google sign-in is temporarily unavailable. Please try again.',
            ], 503);
        }

        if (!$claims) {
            return response()->json([
                'status' => false,
                'message' => 'The Google ID token is invalid, expired, or not issued for this app.',
            ], 401);
        }

        return $claims;
    }
}
