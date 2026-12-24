<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\ClientApiController;
use App\Http\Controllers\Api\Auth\CrewApiController;
use App\Http\Controllers\Api\Auth\GoogleMobileAuthController;
use App\Http\Controllers\Api\ClientMobileController;
use App\Http\Controllers\Api\CrewMobileController;
use App\Http\Controllers\Api\CategorySkillApiController;
use App\Http\Controllers\MpesaController;

/*
|--------------------------------------------------------------------------
| Mobile Application API Routes (V1)
| Complete Suite for Client and Crew Mobile Apps
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ==========================================
    // 0. PHONE OTP VERIFICATION (SMS)
    // ==========================================
    Route::prefix('auth/phone')->group(function () {
        Route::post('/send-otp', [\App\Http\Controllers\Auth\PhoneVerificationController::class, 'sendRegistrationOtp'])->middleware('throttle:5,1');
        Route::post('/verify-otp', [\App\Http\Controllers\Auth\PhoneVerificationController::class, 'verifyRegistrationOtp'])->middleware('throttle:5,1');
        Route::post('/resend-otp', [\App\Http\Controllers\Auth\PhoneVerificationController::class, 'resendRegistrationOtp'])->middleware('throttle:5,1');
    });

    // ==========================================
    // 1. CLIENT MOBILE APP SUITE
    // ==========================================
    Route::prefix('client')->group(function () {
        // Authentication & Account
        Route::post('/register', [ClientApiController::class, 'register']);
        Route::post('/login', [ClientApiController::class, 'login']);
        Route::post('/google-login', [GoogleMobileAuthController::class, 'client'])->middleware('throttle:10,1');
        Route::post('/linkedin-login', [\App\Http\Controllers\Api\LinkedInMobileAuthController::class, 'client'])->middleware('throttle:10,1');
        Route::get('/profile', [ClientApiController::class, 'profile']);
        Route::match(['put', 'post'], '/profile', [ClientMobileController::class, 'updateProfile']);
        Route::post('/logout', [ClientApiController::class, 'logout']);
        Route::post('/forgot-password', [ClientMobileController::class, 'forgotPassword']);
        Route::post('/reset-password', [ClientMobileController::class, 'resetPassword']);

        // Crew Discovery & Public Profiles
        Route::get('/crew', [ClientMobileController::class, 'browseCrew']);
        Route::get('/crew/{idOrUsername}', [ClientMobileController::class, 'getCrewDetail']);
        Route::get('/favorites', [ClientMobileController::class, 'getFavorites']);
        Route::post('/favorites/{professionalId}/toggle', [ClientMobileController::class, 'toggleFavorite']);

        // Gigs & Bookings Management
        Route::post('/bookings', [ClientMobileController::class, 'createBooking']);
        Route::get('/bookings', [ClientMobileController::class, 'getBookings']);
        Route::get('/bookings/{id}', [ClientMobileController::class, 'getBookingDetail']);
        Route::post('/bookings/{id}/cancel', [ClientMobileController::class, 'cancelBooking']);

        // Digital Contracts
        Route::post('/contracts/{id}/sign', [ClientMobileController::class, 'signContract']);

        // Reviews & Ratings
        Route::post('/crew/{id}/reviews', [ClientMobileController::class, 'submitReview']);

        // Direct Messaging
        Route::get('/messages', [ClientMobileController::class, 'getConversations']);
        Route::post('/messages', [ClientMobileController::class, 'sendMessage']);

        // Support Tickets
        Route::get('/support/tickets', [ClientMobileController::class, 'getSupportTickets']);
        Route::post('/support/tickets', [ClientMobileController::class, 'createSupportTicket']);

        // Notifications & Firebase Push Device Tokens
        Route::get('/notifications', [ClientMobileController::class, 'getNotifications']);
        Route::post('/notifications/mark-read', [ClientMobileController::class, 'markNotificationRead']);
        Route::post('/notifications/test-push', [\App\Http\Controllers\Api\DeviceTokenController::class, 'testClientPush']);
        Route::post('/device-token', [\App\Http\Controllers\Api\DeviceTokenController::class, 'registerClientToken']);
        Route::delete('/device-token', [\App\Http\Controllers\Api\DeviceTokenController::class, 'removeClientToken']);

        // Dashboard Summary Metrics
        Route::get('/dashboard', [ClientMobileController::class, 'getDashboardSummary']);
    });

    // ==========================================
    // 2. CREW / PROFESSIONAL MOBILE APP SUITE
    // ==========================================
    Route::prefix('crew')->group(function () {
        // Authentication & Status
        Route::post('/register', [CrewApiController::class, 'register']);
        Route::post('/login', [CrewApiController::class, 'login']);
        Route::post('/google-login', [GoogleMobileAuthController::class, 'crew'])->middleware('throttle:10,1');
        Route::post('/linkedin-login', [\App\Http\Controllers\Api\LinkedInMobileAuthController::class, 'crew'])->middleware('throttle:10,1');
        Route::get('/profile', [CrewApiController::class, 'profile']);
        Route::post('/logout', [CrewApiController::class, 'logout']);
        Route::post('/forgot-password', [CrewMobileController::class, 'forgotPassword']);
        Route::post('/reset-password', [CrewMobileController::class, 'resetPassword']);
        Route::get('/status', [CrewMobileController::class, 'checkStatus']);
        Route::get('/dashboard', [CrewMobileController::class, 'getDashboardSummary']);
        Route::post('/availability', [CrewMobileController::class, 'updateAvailability']);

        // Profile Builder, Rates & Bio
        Route::post('/profile/update', [CrewMobileController::class, 'updateProfile']);
        Route::post('/profile/expertises', [CrewMobileController::class, 'updateExpertises']);
        Route::post('/profile/journey-blogs', [CrewMobileController::class, 'updateJourneyBlogs']);
        Route::post('/profile/gallery', [CrewMobileController::class, 'uploadGalleryPhoto']);
        Route::delete('/profile/gallery', [CrewMobileController::class, 'deleteGalleryPhoto']);
        Route::post('/profile/education', [CrewMobileController::class, 'updateEducation']);
        Route::post('/profile/experience', [CrewMobileController::class, 'updateExperience']);
        Route::post('/profile/referees', [CrewMobileController::class, 'updateReferees']);
        Route::post('/profile/referees/{index}/resend', [CrewMobileController::class, 'resendRefereeVerification']);
        Route::post('/profile/upload-documents', [CrewMobileController::class, 'uploadDocuments']);
        Route::post('/profile/submit', [CrewMobileController::class, 'submitForReview']);
        Route::post('/skills/suggest', [CrewMobileController::class, 'suggestSkill']);

        // Shifts & Gig Management
        Route::get('/shifts', [CrewMobileController::class, 'getShifts']);
        Route::get('/shifts/{id}', [CrewMobileController::class, 'getShiftDetail']);
        Route::post('/shifts/{id}/respond', [CrewMobileController::class, 'respondShift']);
        Route::post('/shifts/{id}/check-in', [CrewMobileController::class, 'checkInShift']);
        Route::post('/shifts/{id}/advance-stage', [CrewMobileController::class, 'advanceShiftStage']);
        Route::post('/shifts/{id}/complete', [CrewMobileController::class, 'completeShift']);
        Route::post('/contracts/{id}/sign', [CrewMobileController::class, 'signContract']);

        // Wallet, Escrow & Payouts
        Route::get('/wallet', [CrewMobileController::class, 'getWallet']);
        Route::post('/wallet/payout-method', [CrewMobileController::class, 'savePayoutMethod']);
        Route::post('/wallet/withdraw', [CrewMobileController::class, 'requestWithdrawal']);
        Route::get('/wallet/transactions', [CrewMobileController::class, 'getTransactions']);

        // Reviews
        Route::get('/reviews', [CrewMobileController::class, 'getReviews']);
        Route::post('/reviews/{id}/toggle-visibility', [CrewMobileController::class, 'toggleReviewVisibility']);

        // In-App Chat & Negotiations
        Route::get('/messages', [CrewMobileController::class, 'getConversations']);
        Route::post('/messages', [CrewMobileController::class, 'sendMessage']);
        Route::post('/messages/propose-rate', [CrewMobileController::class, 'proposeRate']);
        Route::post('/bids/send', [CrewMobileController::class, 'sendQuickBid']);

        // Support & Help Desk
        Route::get('/support/tickets', [CrewMobileController::class, 'getSupportTickets']);
        Route::post('/support/tickets', [CrewMobileController::class, 'createSupportTicket']);

        // Notifications & Firebase Push Device Tokens
        Route::get('/notifications', [CrewMobileController::class, 'getNotifications']);
        Route::post('/notifications/mark-read', [CrewMobileController::class, 'markNotificationRead']);
        Route::post('/notifications/test-push', [\App\Http\Controllers\Api\DeviceTokenController::class, 'testCrewPush']);
        Route::post('/device-token', [\App\Http\Controllers\Api\DeviceTokenController::class, 'registerCrewToken']);
        Route::delete('/device-token', [\App\Http\Controllers\Api\DeviceTokenController::class, 'removeCrewToken']);
    });

    // ==========================================
    // 3. COMMON CATALOG & SYSTEM LOOKUPS
    // ==========================================
    Route::get('/categories-with-skills', [CategorySkillApiController::class, 'categoriesWithSkills']);
    Route::get('/categories/{category}/skills', [CategorySkillApiController::class, 'skillsByCategory']);
    Route::post('/admin/skills', [CategorySkillApiController::class, 'storeSkill']);

    // ==========================================
    // 4. LEGAL DOCUMENTS (TERMS & PRIVACY)
    // ==========================================
    Route::get('/legal', [\App\Http\Controllers\Api\LegalApiController::class, 'index']);
    Route::get('/terms-conditions', [\App\Http\Controllers\Api\LegalApiController::class, 'terms']);
    Route::get('/terms', [\App\Http\Controllers\Api\LegalApiController::class, 'terms']);
    Route::get('/privacy-policy', [\App\Http\Controllers\Api\LegalApiController::class, 'privacy']);
    Route::get('/privacy', [\App\Http\Controllers\Api\LegalApiController::class, 'privacy']);
});

/*
|--------------------------------------------------------------------------
| Safaricom M-Pesa Daraja Payment Gateway Routes
|--------------------------------------------------------------------------
*/
Route::prefix('mpesa')->group(function () {
    // Initiate STK Push (Lipa na M-Pesa Online)
    Route::post('/stkpush', [MpesaController::class, 'stkPush'])->middleware('throttle:10,1')->name('api.mpesa.stkpush');
    Route::post('/stk-push', [MpesaController::class, 'stkPush'])->middleware('throttle:10,1'); // Alias with hyphen

    // Safaricom Webhook Callbacks
    Route::post('/stk-callback', [MpesaController::class, 'stkCallback'])->name('api.mpesa.callback');
    Route::post('/callback', [MpesaController::class, 'stkCallback']); // Alias

    // Transaction Status Check (for front-end polling)
    Route::get('/status/{checkoutRequestId}', [MpesaController::class, 'checkStatus'])->middleware('throttle:30,1')->name('api.mpesa.status');

    // Direct C2B Paybill Hooks
    Route::post('/c2b/validation', [MpesaController::class, 'c2bValidation']);
    Route::post('/c2b/confirmation', [MpesaController::class, 'c2bConfirmation']);
});

/*
|--------------------------------------------------------------------------
| Paystack Payment Gateway Webhooks
|--------------------------------------------------------------------------
*/
Route::prefix('paystack')->group(function () {
    Route::post('/webhook', [\App\Http\Controllers\PaystackController::class, 'webhook'])->name('api.paystack.webhook');
});


// Mobile Parity APIs (Availability Calendar, Post-Payment Contract Signing, Reviews, Connect Tabs)
Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    Route::get('/crew/availability-calendar', [\App\Http\Controllers\Api\MobileParityController::class, 'getAvailabilityCalendar']);
    Route::post('/crew/availability-calendar', [\App\Http\Controllers\Api\MobileParityController::class, 'updateAvailabilityCalendar']);
    Route::post('/contracts/{id}/sign-post-payment', [\App\Http\Controllers\Api\MobileParityController::class, 'signContractPostPayment']);
    Route::post('/crew/reviews/{id}/respond', [\App\Http\Controllers\Api\MobileParityController::class, 'respondToReview']);
    Route::post('/crew/reviews/{id}/report', [\App\Http\Controllers\Api\MobileParityController::class, 'reportReview']);
    Route::get('/messages/groups', [\App\Http\Controllers\Api\MobileParityController::class, 'messageGroups']);
    Route::get('/messages/complaints', [\App\Http\Controllers\Api\MobileParityController::class, 'messageComplaints']);
});
