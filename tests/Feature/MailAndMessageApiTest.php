<?php

namespace Tests\Feature;

use App\Mail\QuickBidMail;
use App\Models\Message;
use App\Models\OtpVerification;
use App\Models\Professional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class MailAndMessageApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_send_message_to_crew_via_api_and_validates_payload(): void
    {
        $clientToken = Str::random(60);
        $client = User::create([
            'name' => 'Test Client',
            'email' => 'client@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'client',
            'api_token' => hash('sha256', $clientToken),
        ]);

        $crew = Professional::create([
            'full_name' => 'Jane Crew',
            'username' => 'janecrew',
            'email' => 'jane@example.com',
            'phone' => '+254712345678',
            'category' => 'Usher',
            'password' => Hash::make('Password123!'),
            'status' => 'approved',
        ]);

        // Validation failure (empty message)
        $this->withHeader('Authorization', 'Bearer ' . $clientToken)
            ->postJson('/api/v1/client/messages', [
                'professional_id' => $crew->id,
            ])
            ->assertStatus(422);

        // Valid send using professional_id
        $response = $this->withHeader('Authorization', 'Bearer ' . $clientToken)
            ->postJson('/api/v1/client/messages', [
                'professional_id' => $crew->id,
                'message' => 'Hello Jane, are you available on Saturday?',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => true,
                'message' => 'Message sent successfully.',
            ]);

        $this->assertDatabaseHas('messages', [
            'sender_id' => $client->id,
            'message' => 'Hello Jane, are you available on Saturday?',
        ]);
    }

    public function test_crew_can_send_message_and_quick_bid_email_via_api(): void
    {
        Mail::fake();

        $crewToken = Str::random(60);
        $crew = Professional::create([
            'full_name' => 'John Sound',
            'username' => 'johnsound',
            'email' => 'john@example.com',
            'phone' => '+254712345679',
            'category' => 'Sound Engineer',
            'password' => Hash::make('Password123!'),
            'status' => 'approved',
            'api_token' => hash('sha256', $crewToken),
        ]);

        $client = User::create([
            'name' => 'Event Organizer',
            'email' => 'organizer@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'client',
        ]);

        // Send message
        $this->withHeader('Authorization', 'Bearer ' . $crewToken)
            ->postJson('/api/v1/crew/messages', [
                'receiver_id' => $client->id,
                'message' => 'I am confirmed for the sound check.',
            ])
            ->assertStatus(201)
            ->assertJson(['status' => true]);

        $this->assertSame(1, Message::count());

        // Quick bid validation failure
        $this->withHeader('Authorization', 'Bearer ' . $crewToken)
            ->postJson('/api/v1/crew/bids/send', [
                'recipient_email' => 'not-an-email',
            ])
            ->assertStatus(422);

        // Quick bid email dispatch
        $this->withHeader('Authorization', 'Bearer ' . $crewToken)
            ->postJson('/api/v1/crew/bids/send', [
                'recipient_name' => 'Sarah Events',
                'recipient_email' => 'sarah@events.co.ke',
                'gig_title' => 'Nairobi Tech Gala',
                'note' => 'Experienced FOH engineer available.',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => true]);

        Mail::assertSent(QuickBidMail::class, function (QuickBidMail $mail) use ($crew) {
            return $mail->hasTo('sarah@events.co.ke')
                && $mail->gigTitle === 'Nairobi Tech Gala'
                && $mail->crew->is($crew);
        });
    }

    public function test_phone_otp_api_validates_and_dispatches_sms_using_configured_driver(): void
    {
        config(['sms.default' => 'log', 'sms.enabled' => true]);

        // Validation error on invalid payload
        $this->postJson('/api/v1/auth/phone/send-otp', [
            'type' => 'client',
            'email' => 'bad-email',
        ])->assertStatus(422);

        // Valid OTP dispatch
        $res = $this->postJson('/api/v1/auth/phone/send-otp', [
            'type' => 'client',
            'name' => 'Mobile Client',
            'email' => 'mobileclient@example.com',
            'phone_country_iso2' => 'KE',
            'phone' => '+254712345678',
            'password' => 'StrongPass1!',
            'password_confirmation' => 'StrongPass1!',
        ]);

        $res->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('otp_verifications', [
            'phone' => '+254712345678',
            'type' => 'client',
        ]);

        $otpRecord = OtpVerification::where('phone', '+254712345678')->firstOrFail();

        // Verify OTP returns Bearer token on /api/v1/*
        $verifyRes = $this->postJson('/api/v1/auth/phone/verify-otp', [
            'type' => 'client',
            'phone' => '+254712345678',
            'otp' => $otpRecord->otp,
        ]);

        $verifyRes->assertStatus(200)
            ->assertJson(['success' => true, 'token_type' => 'Bearer'])
            ->assertJsonStructure(['token', 'user' => ['id', 'email', 'role']]);
    }
}
