<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OtpVerification;
use App\Models\Professional;
use App\Models\User;
use App\Services\EmailNotificationService;
use App\Services\SmsNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PhoneVerificationController extends Controller
{
    /**
     * Validate registration payload and send 6-digit OTP SMS
     */
    public function sendRegistrationOtp(Request $request): JsonResponse
    {
        $type = $request->input('type'); // 'crew' or 'client'
        if (!in_array($type, ['crew', 'client'])) {
            return response()->json(['success' => false, 'message' => 'Invalid registration type.'], 400);
        }

        $hasLibPhone = class_exists(\libphonenumber\PhoneNumberUtil::class);
        $phoneUtil = $hasLibPhone ? \libphonenumber\PhoneNumberUtil::getInstance() : null;

        $countryRule = ['required', 'string', 'size:2'];
        if ($phoneUtil) {
            $countryRule[] = Rule::in($phoneUtil->getSupportedRegions());
        } else {
            $countryRule[] = 'regex:/^[A-Z]{2}$/i';
        }

        $phoneRules = [
            'required',
            'string',
            'max:25',
            'regex:/^\+[1-9]\d{6,14}$/',
        ];

        if ($phoneUtil) {
            $phoneRules[] = function (string $attribute, mixed $value, \Closure $fail) use ($phoneUtil, $request): void {
                if (!is_string($value)) {
                    $fail('Enter a valid phone number for the selected country.');
                    return;
                }
                try {
                    $number = $phoneUtil->parse($value);
                    if (!$phoneUtil->isValidNumberForRegion($number, strtoupper($request->input('phone_country_iso2', '')))) {
                        $fail('Enter a valid phone number for the selected country.');
                    }
                } catch (\Throwable) {
                    $fail('Enter a valid phone number for the selected country.');
                }
            };
        }

        // Validate according to registration type
        if ($type === 'crew') {
            $validated = $request->validate([
                'full_name' => ['required', 'string', 'max:150'],
                'username' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_\-]+$/', 'unique:professionals,username'],
                'category' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:150', 'unique:professionals,email', 'unique:users,email'],
                'phone_country_iso2' => $countryRule,
                'phone' => $phoneRules,
                'password' => ['required', Password::min(8)->mixedCase()->numbers()->symbols(), 'confirmed'],
                'terms' => ['accepted'],
            ]);
        } else {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email', 'unique:professionals,email'],
                'phone_country_iso2' => $countryRule,
                'phone' => $phoneRules,
                'company_name' => ['nullable', 'string', 'max:255'],
                'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols(), 'confirmed'],
            ]);
        }

        $normalizedPhone = SmsNotificationService::formatPhone($validated['phone']);
        if (!$normalizedPhone) {
            return response()->json(['success' => false, 'message' => 'Invalid phone number format.'], 422);
        }

        // Rate limit: prevent spamming OTP within 30 seconds
        $existing = OtpVerification::where('phone', $normalizedPhone)
            ->where('type', $type)
            ->where('created_at', '>=', now()->subSeconds(30))
            ->first();

        if ($existing && !$existing->isExpired()) {
            return response()->json([
                'success' => true,
                'message' => 'Verification code already sent recently. Please check your SMS or wait 30s to resend.',
                'phone' => $normalizedPhone,
                'phone_masked' => $this->maskPhone($normalizedPhone),
            ]);
        }

        // Generate 6-digit OTP code
        $otp = (string) random_int(100000, 999999);

        // Store in database
        OtpVerification::updateOrCreate(
            ['phone' => $normalizedPhone, 'type' => $type],
            [
                'otp' => $otp,
                'payload' => $validated,
                'attempts' => 0,
                'verified_at' => null,
                'expires_at' => now()->addMinutes(10),
            ]
        );

        // Store pending identifier in session
        session([
            'otp_pending_phone' => $normalizedPhone,
            'otp_pending_type' => $type,
        ]);

        // Send OTP via SMS
        $sent = SmsNotificationService::sendRegistrationOtp($normalizedPhone, $otp);

        return response()->json([
            'success' => true,
            'message' => 'A 6-digit verification code has been sent to your mobile phone.',
            'phone' => $normalizedPhone,
            'phone_masked' => $this->maskPhone($normalizedPhone),
        ]);
    }

    /**
     * Verify the 6-digit OTP and complete account creation
     */
    public function verifyRegistrationOtp(Request $request): JsonResponse
    {
        $request->validate([
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
            'type' => ['required', 'in:crew,client'],
            'phone' => ['nullable', 'string'],
        ]);

        $type = $request->input('type');
        $inputPhone = $request->input('phone');
        $phone = $inputPhone ? SmsNotificationService::formatPhone($inputPhone) : session('otp_pending_phone');

        if (!$phone) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired or mobile number not found. Please restart registration.',
            ], 422);
        }

        $record = OtpVerification::where('phone', $phone)
            ->where('type', $type)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (!$record) {
            return response()->json([
                'success' => false,
                'message' => 'No pending verification found for this phone number. Please request a new code.',
            ], 422);
        }

        if ($record->isExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'Verification code has expired (valid 10 mins). Please request a new code.',
            ], 422);
        }

        if ($record->attempts >= 5) {
            return response()->json([
                'success' => false,
                'message' => 'Too many failed attempts. Please request a new verification code.',
            ], 422);
        }

        // Verify OTP
        if (trim($record->otp) !== trim($request->input('otp'))) {
            $record->increment('attempts');
            $remaining = 5 - $record->attempts;
            return response()->json([
                'success' => false,
                'message' => "Incorrect verification code. {$remaining} attempts remaining.",
            ], 422);
        }

        // Mark OTP as verified
        $record->update(['verified_at' => now()]);

        $data = $record->payload;
        if (empty($data)) {
            return response()->json([
                'success' => false,
                'message' => 'Registration payload missing. Please refill the registration form.',
            ], 422);
        }

        // =====================================================================
        // CREATE ACCOUNT AFTER PHONE VERIFICATION
        // =====================================================================
        if ($type === 'crew') {
            $token = Str::random(40);
            $apiToken = $request->is('api/*') ? Str::random(60) : null;

            $professional = Professional::create([
                'full_name' => ucwords(mb_strtolower(trim($data['full_name']))),
                'username' => strtolower(trim($data['username'])),
                'email' => strtolower(trim($data['email'])),
                'phone' => $data['phone'],
                'category' => $data['category'],
                'password' => Hash::make($data['password']),
                'verification_token' => $token,
                'api_token' => $apiToken ? hash('sha256', $apiToken) : null,
                'email_verified_at' => null,
                'is_onboarded' => false,
                'status' => 'pending',
                'is_public' => false,
                'country' => 'Kenya',
                'city' => 'Nairobi',
            ]);

            User::firstOrCreate(
                ['email' => $professional->email],
                [
                    'name' => $professional->full_name,
                    'password' => $professional->password,
                    'phone' => $professional->phone,
                    'role' => 'professional',
                    'email_verified_at' => null,
                ]
            );

            if (!$request->is('api/*')) {
                session([
                    'pending_email' => $professional->email,
                    'submitted_name' => $professional->full_name,
                    'submitted_email' => $professional->email,
                    'submitted_category' => $professional->category,
                    'ref_id' => 'AFR-CRW-' . str_pad($professional->id, 5, '0', STR_PAD_LEFT),
                    'verification_token' => $token,
                ]);
                session()->forget(['otp_pending_phone', 'otp_pending_type']);
            }

            // Notifications
            EmailNotificationService::sendApplicationReceivedToCrew($professional);
            SmsNotificationService::sendCrewRegistrationWelcome($professional);

            $response = [
                'success' => true,
                'message' => 'Mobile number verified and account created successfully!',
                'redirect_url' => route('staff.verify.notice'),
            ];

            if ($apiToken) {
                $response['token'] = $apiToken;
                $response['token_type'] = 'Bearer';
                $response['crew'] = [
                    'id' => $professional->id,
                    'full_name' => $professional->full_name,
                    'username' => $professional->username,
                    'email' => $professional->email,
                    'phone' => $professional->phone,
                    'category' => $professional->category,
                    'status' => $professional->status,
                ];
            }

            return response()->json($response);
        } else {
            // Client account creation
            $apiToken = $request->is('api/*') ? Str::random(60) : null;

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'company_name' => $data['company_name'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => 'client',
                'api_token' => $apiToken ? hash('sha256', $apiToken) : null,
            ]);

            if (!$request->is('api/*')) {
                session()->forget('professional_id');
                session()->regenerate();
                Auth::login($user);
                session()->forget(['otp_pending_phone', 'otp_pending_type']);
            }

            // Notifications
            EmailNotificationService::sendClientWelcome($user);
            SmsNotificationService::sendClientRegistrationWelcome($user);

            $response = [
                'success' => true,
                'message' => 'Mobile number verified and Client account created successfully!',
                'redirect_url' => route('client.dashboard'),
            ];

            if ($apiToken) {
                $response['token'] = $apiToken;
                $response['token_type'] = 'Bearer';
                $response['user'] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'company_name' => $user->company_name,
                    'role' => $user->role,
                ];
            }

            return response()->json($response);
        }
    }

    /**
     * Resend fresh OTP to pending phone number
     */
    public function resendRegistrationOtp(Request $request): JsonResponse
    {
        $type = $request->input('type', session('otp_pending_type'));
        $inputPhone = $request->input('phone');
        $phone = $inputPhone ? SmsNotificationService::formatPhone($inputPhone) : session('otp_pending_phone');

        if (!$phone || !$type) {
            return response()->json([
                'success' => false,
                'message' => 'No active registration session found. Please submit registration again.',
            ], 422);
        }

        $record = OtpVerification::where('phone', $phone)
            ->where('type', $type)
            ->latest()
            ->first();

        if (!$record) {
            return response()->json([
                'success' => false,
                'message' => 'No pending registration found for this phone number.',
            ], 422);
        }

        // Throttle resends to 45 seconds
        if ($record->updated_at && $record->updated_at->diffInSeconds(now()) < 45) {
            $wait = 45 - $record->updated_at->diffInSeconds(now());
            return response()->json([
                'success' => false,
                'message' => "Please wait {$wait}s before requesting a new code.",
            ], 429);
        }

        $newOtp = (string) random_int(100000, 999999);
        $record->update([
            'otp' => $newOtp,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
            'updated_at' => now(),
        ]);

        SmsNotificationService::sendRegistrationOtp($phone, $newOtp);

        return response()->json([
            'success' => true,
            'message' => 'A new 6-digit verification code has been sent to your phone.',
        ]);
    }

    /**
     * Helper to mask phone numbers for display e.g. +2547****1234
     */
    protected function maskPhone(string $phone): string
    {
        $len = strlen($phone);
        if ($len < 8) {
            return $phone;
        }

        $prefix = substr($phone, 0, 5);
        $suffix = substr($phone, -4);
        return $prefix . ' •••• ' . $suffix;
    }
}
