<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Professional;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CrewApiController extends Controller
{
    /**
     * Register a new Crew Member / Professional for Mobile App.
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'full_name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', 'unique:professionals,username'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:professionals,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols(), 'confirmed'],
            'category' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'in:Male,Female,Other'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation errors occurred.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $apiToken = Str::random(60);

        $fullNameClean = ucwords(mb_strtolower(trim($request->full_name)));
        $nameParts = explode(' ', $fullNameClean, 2);
        $firstName = $nameParts[0] ?? '';
        $lastName = $nameParts[1] ?? '';

        $professional = Professional::create([
            'full_name' => $fullNameClean,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'username' => trim($request->username),
            'email' => strtolower(trim($request->email)),
            'phone' => trim($request->phone),
            'category' => trim($request->category),
            'gender' => $request->gender ?? null,
            'city' => $request->city ?: 'Nairobi',
            'country' => $request->country ?: 'Kenya',
            'password' => Hash::make($request->password),
            'email_verified_at' => now(),
            'is_onboarded' => true,
            'status' => 'approved',
            'api_token' => hash('sha256', $apiToken),
            'verification_token' => Str::random(40),
        ]);

        try {
            \App\Services\EmailNotificationService::sendApplicationReceivedToCrew($professional);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Registration mail dispatch error: ' . $e->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Crew member registered successfully.',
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
                'is_onboarded' => (bool)$professional->is_onboarded,
                'profile_photo_url' => $professional->profile_photo_url,
                'created_at' => $professional->created_at->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Login Crew Member / Professional for Mobile App.
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'login' => ['required', 'string'], // Accepts Email or Username or Phone
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation errors occurred.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $loginInput = trim($request->login);

        $professional = Professional::where('email', strtolower($loginInput))
            ->orWhere('username', $loginInput)
            ->orWhere('phone', $loginInput)
            ->first();

        if (!$professional || !Hash::check($request->password, $professional->password)) {
            return response()->json([
                'status' => false,
                'message' => 'The provided credentials do not match our crew records.',
            ], 401);
        }

        if ($professional->status === 'suspended' || $professional->status === 'rejected') {
            return response()->json([
                'status' => false,
                'message' => 'Your crew account is currently suspended or not approved.',
            ], 403);
        }

        $apiToken = Str::random(60);
        $professional->update([
            'api_token' => hash('sha256', $apiToken),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Crew member logged in successfully.',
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
                'is_onboarded' => (bool)$professional->is_onboarded,
                'profile_photo_url' => $professional->profile_photo_url,
                'average_rating' => (float)$professional->average_rating,
                'reviews_count' => $professional->reviews_count,
                'wallet_balance' => (float)$professional->wallet_balance,
                'wallet_pending' => (float)$professional->wallet_pending,
            ],
        ], 200);
    }

    /**
     * Get Authenticated Crew Profile.
     */
    public function profile(Request $request): JsonResponse
    {
        $professional = $this->getAuthenticatedCrew($request);

        if (!$professional) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated or invalid token.',
            ], 401);
        }

        return response()->json([
            'status' => true,
            'crew' => [
                'id' => $professional->id,
                'full_name' => $professional->full_name,
                'first_name' => $professional->first_name,
                'last_name' => $professional->last_name,
                'username' => $professional->username,
                'email' => $professional->email,
                'phone' => $professional->phone,
                'gender' => $professional->gender,
                'date_of_birth' => $professional->date_of_birth ? (is_string($professional->date_of_birth) ? substr($professional->date_of_birth, 0, 10) : $professional->date_of_birth->format('Y-m-d')) : null,
                'category' => $professional->category,
                'city' => $professional->city,
                'state' => $professional->state,
                'country' => $professional->country,
                'other_cities' => is_array($professional->other_cities) ? $professional->other_cities : [],
                'about' => $professional->about,
                'experience_summary' => $professional->experience_summary,
                'my_update' => $professional->my_update,
                'lets_connect' => $professional->lets_connect,
                'highlight_quote' => $professional->highlight_quote,
                'skills' => $professional->skills,
                'skills_array' => !empty($professional->skills) ? array_values(array_filter(array_map('trim', explode(',', (string)$professional->skills)))) : [],
                'featured_skills' => is_array($professional->featured_skills) ? $professional->featured_skills : [],
                'expertises' => is_array($professional->expertises) ? $professional->expertises : [],
                'education' => is_array($professional->education) ? array_values(array_map(function ($ed) {
                    $item = is_string($ed) ? json_decode($ed, true) : $ed;
                    if (is_array($item)) {
                        $item['document_url'] = !empty($item['document']) ? get_storage_url($item['document']) : null;
                    }
                    return $item;
                }, $professional->education)) : [],
                'show_education_on_cv' => (bool)$professional->show_education_on_cv,
                'experience_records' => is_array($professional->experience_records) ? array_values(array_map(function ($rec) {
                    $item = is_string($rec) ? json_decode($rec, true) : $rec;
                    if (is_array($item)) {
                        $item['document_url'] = !empty($item['document']) ? get_storage_url($item['document']) : null;
                    }
                    return $item;
                }, $professional->experience_records)) : [],
                'experience_years' => $professional->experience_years,
                'profile_photo' => $professional->profile_photo,
                'profile_photo_url' => $professional->profile_photo_url,
                'cover_photo' => $professional->cover_photo,
                'cover_photo_url' => $professional->cover_photo_url,
                'gallery_photos' => is_array($professional->gallery_photos) ? array_values(array_map(fn($p) => get_storage_url($p), $professional->gallery_photos)) : [],
                'gallery' => is_array($professional->gallery_photos) ? array_values(array_map(fn($p) => ['path' => $p, 'url' => get_storage_url($p)], $professional->gallery_photos)) : [],
                'resume' => $professional->resume,
                'resume_url' => $professional->resume ? get_storage_url($professional->resume) : null,
                'government_id' => $professional->government_id,
                'government_id_url' => $professional->government_id ? get_storage_url($professional->government_id) : null,
                'hourly_rate' => (float)$professional->hourly_rate,
                'one_day_rate' => (float)$professional->one_day_rate,
                'half_day_rate' => (float)$professional->half_day_rate,
                'full_day_rate' => (float)$professional->full_day_rate,
                'two_day_rate' => (float)$professional->two_day_rate,
                'rehearsal_rate' => (float)$professional->rehearsal_rate,
                'rate_type' => $professional->rate_type ?: 'fixed',
                'currency' => $professional->currency ?: 'KES',
                'working_hours' => $professional->working_hours ? (int)$professional->working_hours : 8,
                'rehearsal_option' => $professional->rehearsal_option ?: 'not_applicable',
                'has_multi_day_discount' => (bool)$professional->has_multi_day_discount,
                'multi_day_discount_pct' => (float)$professional->multi_day_discount_pct,
                'multi_day_min_days' => $professional->multi_day_min_days ? (int)$professional->multi_day_min_days : 3,
                'booking_policy' => $professional->booking_policy,
                'assignment_types' => is_array($professional->assignment_types) ? $professional->assignment_types : [],
                'preferred_locations' => is_array($professional->preferred_locations) ? $professional->preferred_locations : [],
                'availability' => $professional->availability,
                'availability_dates' => is_array($professional->availability_dates) ? $professional->availability_dates : [],
                'blocked_dates' => is_array($professional->blocked_dates) ? $professional->blocked_dates : [],
                'referees' => is_array($professional->referees) ? array_values(array_map(function ($ref) { return is_string($ref) ? json_decode($ref, true) : $ref; }, $professional->referees)) : [],
                'average_rating' => (float)$professional->average_rating,
                'reviews_count' => $professional->reviews_count,
                'completed_gigs_count' => $professional->completed_gigs_count,
                'on_time_rate' => $professional->on_time_rate,
                'wallet_balance' => (float)$professional->wallet_balance,
                'wallet_pending' => (float)$professional->wallet_pending,
                'wallet_withdrawn' => (float)$professional->wallet_withdrawn,
                'payment_details' => $professional->payment_details,
                'is_onboarded' => (bool)$professional->is_onboarded,
                'status' => $professional->status,
                'pipeline_status' => $professional->pipeline_status,
                'completion_percentage' => $professional->completion_percentage,
                'next_requirement' => $professional->next_incomplete_requirement,
                'submitted_for_review_at' => $professional->submitted_for_review_at?->toIso8601String(),
            ],
        ], 200);
    }

    /**
     * Crew Logout.
     */
    public function logout(Request $request): JsonResponse
    {
        $professional = $this->getAuthenticatedCrew($request);

        if ($professional) {
            $professional->update(['api_token' => null]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully.',
        ], 200);
    }

    /**
     * Helper to authenticate crew token from Authorization Bearer header.
     */
    private function getAuthenticatedCrew(Request $request): ?Professional
    {
        $token = $request->bearerToken() ?: $request->header('X-API-TOKEN') ?: $request->input('api_token');
        if (!$token) {
            return null;
        }

        $hashedToken = hash('sha256', $token);
        return Professional::where('api_token', $hashedToken)->first();
    }
}
