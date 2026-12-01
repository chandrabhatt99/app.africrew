<?php

namespace App\Services;

use App\Jobs\SendSmsJob;
use App\Models\Professional;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Services\Sms\Contracts\SmsGatewayInterface;
use App\Services\Sms\Drivers\AfricasTalkingDriver;
use App\Services\Sms\Drivers\LogDriver;
use App\Services\Sms\Drivers\TwilioDriver;
use Illuminate\Support\Facades\Log;

class SmsNotificationService
{
    /**
     * Resolve Gateway Driver based on configuration
     */
    public static function getDriver(): SmsGatewayInterface
    {
        $provider = config('sms.default', 'africastalking');

        return match ($provider) {
            'africastalking' => new AfricasTalkingDriver(),
            'twilio' => new TwilioDriver(),
            default => new LogDriver(),
        };
    }

    /**
     * Normalize phone number to E.164 standard (+254XXXXXXXXX for Kenya)
     */
    public static function formatPhone(?string $phone, string $defaultCountry = 'KE'): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $clean = preg_replace('/[^\d+]/', '', trim($phone));

        if (empty($clean)) {
            return null;
        }

        // Kenyan local numbers: e.g. 0712345678, 0112345678, 254712345678, +254712345678
        if (preg_match('/^(?:0|\+?254)?([17]\d{8})$/', $clean, $matches)) {
            return '+254' . $matches[1];
        }

        // If it starts with +, keep as is
        if (str_starts_with($clean, '+')) {
            return $clean;
        }

        // If it starts with country code without +, prepend +
        return '+' . $clean;
    }

    /**
     * Helper to dispatch SMS job asynchronously or synchronously
     */
    protected static function dispatch(
        string $phone,
        string $message,
        string $stage,
        ?string $recipientType = null,
        ?int $recipientId = null,
        ?string $referenceId = null
    ): void {
        try {
            if (app()->runningInConsole() && !app()->runningUnitTests()) {
                SendSmsJob::dispatchSync(
                    phone: $phone,
                    message: $message,
                    stage: $stage,
                    recipientType: $recipientType,
                    recipientId: $recipientId,
                    referenceId: $referenceId
                );
            } else {
                SendSmsJob::dispatchAfterResponse(
                    phone: $phone,
                    message: $message,
                    stage: $stage,
                    recipientType: $recipientType,
                    recipientId: $recipientId,
                    referenceId: $referenceId
                );
            }
        } catch (\Throwable $e) {
            Log::error("[SMS Queue Error] Failed to queue SMS for {$phone}: " . $e->getMessage());
            // Fallback sync execution if queue failed
            try {
                SendSmsJob::dispatchSync(
                    phone: $phone,
                    message: $message,
                    stage: $stage,
                    recipientType: $recipientType,
                    recipientId: $recipientId,
                    referenceId: $referenceId
                );
            } catch (\Throwable $inner) {
                Log::error("[SMS Sync Fallback Error] " . $inner->getMessage());
            }
        }
    }

    /* =========================================================================
       STAGE 1: REGISTRATION & PHONE VERIFICATION SMS
       ========================================================================= */

    /**
     * Send mobile OTP verification code for registration
     */
    public static function sendRegistrationOtp(string $phone, string $otp): bool
    {
        $normalizedPhone = self::formatPhone($phone);
        if (!$normalizedPhone) {
            return false;
        }

        $message = "Your AfriCrew verification code is: {$otp}. Valid for 10 minutes. Do not share this code.";

        self::dispatch(
            phone: $normalizedPhone,
            message: $message,
            stage: 'otp_verification',
            recipientType: null,
            recipientId: null,
            referenceId: 'OTP-' . substr(md5($phone . $otp), 0, 8)
        );

        return true;
    }

    /**
     * Send welcome SMS to newly registered crew member
     */
    public static function sendCrewRegistrationWelcome(Professional $crew): bool
    {
        $phone = self::formatPhone($crew->phone);
        if (!$phone) {
            return false;
        }

        $firstName = $crew->first_name ?: explode(' ', trim($crew->full_name))[0];
        $message = "Habari {$firstName}! Welcome to AfriCrew. Your crew profile has been created. Log in to complete your resume & receive gigs: " . route('staff.login');

        self::dispatch(
            phone: $phone,
            message: $message,
            stage: 'registration',
            recipientType: 'crew',
            recipientId: $crew->id,
            referenceId: 'CRW-' . $crew->id
        );

        return true;
    }

    /**
     * Send welcome SMS to newly registered client
     */
    public static function sendClientRegistrationWelcome(User $client): bool
    {
        $phone = self::formatPhone($client->phone);
        if (!$phone) {
            return false;
        }

        $firstName = explode(' ', trim($client->name))[0];
        $message = "Hello {$firstName}, welcome to AfriCrew! Your client account is active. Explore verified event crew & book talent at: " . route('client.login');

        self::dispatch(
            phone: $phone,
            message: $message,
            stage: 'registration',
            recipientType: 'client',
            recipientId: $client->id,
            referenceId: 'CLI-' . $client->id
        );

        return true;
    }

    /* =========================================================================
       STAGE 2: NEW BOOKING NOTIFICATION (TO CREW)
       ========================================================================= */

    /**
     * Send SMS to crew member when they are invited or booked for an event
     */
    public static function sendNewBookingToCrew(Professional $crew, StaffingRequest $request): bool
    {
        $phone = self::formatPhone($crew->phone);
        if (!$phone) {
            return false;
        }

        $firstName = $crew->first_name ?: explode(' ', trim($crew->full_name))[0];
        $gigId = 'AFR-' . str_pad($request->id, 5, '0', STR_PAD_LEFT);
        $eventDate = $request->event_date ? $request->event_date->format('d M') : 'Upcoming';
        $location = $request->location ?: 'Nairobi';

        $message = "Hi {$firstName}, NEW GIG INVITE! Gig {$gigId} on {$eventDate} in {$location}. Check rates & claim your shift at: " . route('professional.dashboard');

        self::dispatch(
            phone: $phone,
            message: $message,
            stage: 'booking_request',
            recipientType: 'crew',
            recipientId: $crew->id,
            referenceId: $gigId
        );

        return true;
    }

    /* =========================================================================
       STAGE 3: BOOKING CONFIRMATION (TO CLIENT)
       ========================================================================= */

    /**
     * Send SMS to client when crew accepts/confirms the booking
     */
    public static function sendBookingConfirmedToClient(StaffingRequest $request, ?string $crewNames = null): bool
    {
        $phone = self::formatPhone($request->phone ?: $request->user?->phone);
        if (!$phone) {
            return false;
        }

        $clientName = explode(' ', trim($request->full_name ?: ($request->user?->name ?: 'Client')))[0];
        $gigId = 'AFR-' . str_pad($request->id, 5, '0', STR_PAD_LEFT);
        $crewText = $crewNames ?: 'Assigned Event Crew';

        $message = "Hello {$clientName}, good news! {$crewText} has CONFIRMED your booking for Gig {$gigId}. View contract & lineup at: " . route('client.dashboard');

        self::dispatch(
            phone: $phone,
            message: $message,
            stage: 'booking_confirmed',
            recipientType: 'client',
            recipientId: $request->user_id,
            referenceId: $gigId
        );

        return true;
    }

    /* =========================================================================
       STAGE 4: PAYMENT NOTIFICATION (TO CLIENT & CREW)
       ========================================================================= */

    /**
     * Send payment confirmation SMS to client upon successful M-Pesa transaction
     */
    public static function sendPaymentSuccessToClient(StaffingRequest $request, float $amount, string $receiptNo): bool
    {
        $phone = self::formatPhone($request->phone ?: $request->user?->phone);
        if (!$phone) {
            return false;
        }

        $clientName = explode(' ', trim($request->full_name ?: ($request->user?->name ?: 'Client')))[0];
        $gigId = 'AFR-' . str_pad($request->id, 5, '0', STR_PAD_LEFT);
        $curr = $request->currency ?: 'KES';
        $formattedAmount = number_format($amount);

        $message = "Payment Confirmed! {$curr} {$formattedAmount} received for Gig {$gigId} (Ref: {$receiptNo}). Your event crew lineup is locked in. Team AfriCrew.";

        self::dispatch(
            phone: $phone,
            message: $message,
            stage: 'payment',
            recipientType: 'client',
            recipientId: $request->user_id,
            referenceId: $receiptNo
        );

        return true;
    }

    /**
     * Send SMS to crew member when client deposit has been secured in escrow
     */
    public static function sendDepositSecuredToCrew(Professional $crew, StaffingRequest $request, float $crewAmount): bool
    {
        $phone = self::formatPhone($crew->phone);
        if (!$phone) {
            return false;
        }

        $firstName = $crew->first_name ?: explode(' ', trim($crew->full_name))[0];
        $gigId = 'AFR-' . str_pad($request->id, 5, '0', STR_PAD_LEFT);
        $curr = $request->currency ?: 'KES';
        $formattedAmount = number_format($crewAmount);

        $message = "Hello {$firstName}, client deposit for Gig {$gigId} is SECURED! {$curr} {$formattedAmount} has been credited to your pending wallet. AfriCrew.";

        self::dispatch(
            phone: $phone,
            message: $message,
            stage: 'payment',
            recipientType: 'crew',
            recipientId: $crew->id,
            referenceId: $gigId
        );

        return true;
    }
}
