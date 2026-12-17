<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Professional;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class LinkedInMobileAuthController extends Controller
{
    public function client(Request $request): JsonResponse
    {
        $profile = $this->resolveLinkedInProfile($request);
        if ($profile instanceof JsonResponse) {
            return $profile;
        }

        $email = strtolower(trim($profile['email']));
        $user = User::where('email', $email)->first();

        if (!$user) {
            $user = User::create([
                'name' => $profile['name'] ?: explode('@', $email)[0],
                'email' => $email,
                'password' => Hash::make(Str::random(24)),
                'is_admin' => false,
            ]);
        }

        $token = $user->createToken('africrew-client-linkedin')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Client signed in with LinkedIn.',
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function crew(Request $request): JsonResponse
    {
        $profile = $this->resolveLinkedInProfile($request);
        if ($profile instanceof JsonResponse) {
            return $profile;
        }

        $email = strtolower(trim($profile['email']));
        $crew = Professional::where('email', $email)->first();

        if (!$crew) {
            $crew = Professional::create([
                'name' => $profile['name'] ?: explode('@', $email)[0],
                'email' => $email,
                'password' => Hash::make(Str::random(24)),
                'status' => 'pending',
                'is_active' => true,
            ]);
        }

        $token = $crew->createToken('africrew-crew-linkedin')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Crew signed in with LinkedIn.',
            'token' => $token,
            'crew' => $crew,
        ]);
    }

    private function resolveLinkedInProfile(Request $request): array|JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required_without:access_token', 'nullable', 'string'],
            'redirect_uri' => ['required_with:code', 'nullable', 'string'],
            'access_token' => ['required_without:code', 'nullable', 'string'],
        ]);

        $accessToken = $validated['access_token'] ?? null;

        if (!$accessToken) {
            $clientId = env('LINKEDIN_CLIENT_ID');
            $clientSecret = env('LINKEDIN_CLIENT_SECRET');

            if (!$clientId || !$clientSecret) {
                return response()->json([
                    'success' => false,
                    'message' => 'LinkedIn OAuth is not configured on the server.',
                ], 500);
            }

            $tokenRes = Http::asForm()->post('https://www.linkedin.com/oauth/v2/accessToken', [
                'grant_type' => 'authorization_code',
                'code' => $validated['code'],
                'redirect_uri' => $validated['redirect_uri'],
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
            ]);

            if (!$tokenRes->successful() || empty($tokenRes->json('access_token'))) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to exchange LinkedIn authorization code.',
                ], 401);
            }

            $accessToken = $tokenRes->json('access_token');
        }

        $userInfoRes = Http::withToken($accessToken)->get('https://api.linkedin.com/v2/userinfo');
        if (!$userInfoRes->successful()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch LinkedIn user profile.',
            ], 401);
        }

        $data = $userInfoRes->json();
        if (empty($data['email'])) {
            return response()->json([
                'success' => false,
                'message' => 'LinkedIn account did not return an email address.',
            ], 422);
        }

        return [
            'sub' => $data['sub'] ?? null,
            'name' => $data['name'] ?? trim(($data['given_name'] ?? '') . ' ' . ($data['family_name'] ?? '')),
            'email' => $data['email'],
            'picture' => $data['picture'] ?? null,
        ];
    }
}
