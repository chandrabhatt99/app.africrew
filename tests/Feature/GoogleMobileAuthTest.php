<?php

namespace Tests\Feature;

use App\Models\Professional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class GoogleMobileAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.client_id' => 'africrew-mobile-client-id']);
    }

    public function test_client_can_sign_in_with_a_valid_google_id_token(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response($this->googleClaims(), 200),
        ]);

        $response = $this->postJson('/api/v1/client/google-login', ['id_token' => 'valid-google-id-token'])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('user.role', 'client');

        $client = User::where('email', 'google.user@example.test')->firstOrFail();
        $this->assertSame('google-sub-123', $client->google_id);
        $this->assertSame('google', $client->auth_provider);
        $this->assertNotNull($client->email_verified_at);
        $this->assertSame(hash('sha256', $response->json('token')), $client->api_token);

        $this->withToken($response->json('token'))
            ->getJson('/api/v1/client/profile')
            ->assertOk()
            ->assertJsonPath('user.email', 'google.user@example.test');
    }

    public function test_crew_can_sign_in_with_a_valid_google_id_token_and_complete_onboarding(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response($this->googleClaims(), 200),
        ]);

        $response = $this->postJson('/api/v1/crew/google-login', ['id_token' => 'valid-google-id-token'])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('crew.status', 'pending')
            ->assertJsonPath('crew.is_onboarded', false);

        $crew = Professional::where('email', 'google.user@example.test')->firstOrFail();
        $this->assertSame('google-sub-123', $crew->google_id);
        $this->assertSame('google', $crew->auth_provider);
        $this->assertNull($crew->category);
        $this->assertNull($crew->country);
        $this->assertSame(14, $response->json('crew.completion_percentage'));
        $this->assertSame(hash('sha256', $response->json('token')), $crew->api_token);
    }

    public function test_invalid_google_audience_is_rejected_without_creating_an_account(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response(
                $this->googleClaims(['aud' => 'different-client-id']),
                200
            ),
        ]);

        $this->postJson('/api/v1/client/google-login', ['id_token' => 'invalid-audience-token'])
            ->assertUnauthorized()
            ->assertJsonPath('status', false);

        $this->assertSame(0, User::count());
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response(
                $this->googleClaims(['email_verified' => 'false']),
                200
            ),
        ]);

        $this->postJson('/api/v1/client/google-login', ['id_token' => 'unverified-email-token'])
            ->assertUnauthorized();

        $this->assertSame(0, User::count());
    }

    public function test_expired_google_id_token_is_rejected(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response(
                $this->googleClaims(['exp' => (string) now()->subMinute()->timestamp]),
                200
            ),
        ]);

        $this->postJson('/api/v1/client/google-login', ['id_token' => 'expired-google-id-token'])
            ->assertUnauthorized();

        $this->assertSame(0, User::count());
    }

    public function test_google_login_requires_an_id_token(): void
    {
        $this->postJson('/api/v1/client/google-login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_token');
    }

    public function test_google_verification_service_failure_returns_service_unavailable(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([], 503),
        ]);

        $this->postJson('/api/v1/client/google-login', ['id_token' => 'valid-google-id-token'])
            ->assertServiceUnavailable()
            ->assertJsonPath('status', false);

        $this->assertSame(0, User::count());
    }

    public function test_blocked_crew_account_cannot_sign_in_with_google(): void
    {
        $crew = Professional::create([
            'full_name' => 'Google Crew',
            'username' => 'google-crew',
            'email' => 'google.user@example.test',
            'phone' => null,
            'password' => bcrypt(Str::random(40)),
            'category' => 'Ushers',
            'status' => 'suspended',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response($this->googleClaims(), 200),
        ]);

        $this->postJson('/api/v1/crew/google-login', ['id_token' => 'valid-google-id-token'])
            ->assertForbidden();

        $this->assertNull($crew->fresh()->api_token);
    }

    private function googleClaims(array $overrides = []): array
    {
        return array_merge([
            'iss' => 'https://accounts.google.com',
            'aud' => 'africrew-mobile-client-id',
            'sub' => 'google-sub-123',
            'email' => 'google.user@example.test',
            'email_verified' => 'true',
            'name' => 'Google User',
            'picture' => 'https://google.test/avatar.jpg',
            'exp' => (string) now()->addHour()->timestamp,
        ], $overrides);
    }
}
