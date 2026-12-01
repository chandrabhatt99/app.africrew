<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClientApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_professional_account_cannot_log_in_through_client_api(): void
    {
        User::create([
            'name' => 'Crew Account',
            'email' => 'crew@example.test',
            'password' => Hash::make('SharedPassword123!'),
            'role' => 'professional',
        ]);

        $this->postJson('/api/v1/client/login', [
            'email' => 'crew@example.test',
            'password' => 'SharedPassword123!',
        ])->assertForbidden()
            ->assertJsonPath('status', false);
    }

    public function test_non_client_api_token_cannot_access_client_endpoints(): void
    {
        $token = Str::random(60);
        User::create([
            'name' => 'Crew Account',
            'email' => 'crew@example.test',
            'password' => Hash::make('StrongPassword123!'),
            'role' => 'professional',
            'api_token' => hash('sha256', $token),
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/client/profile')
            ->assertUnauthorized();

        $this->withToken($token)
            ->getJson('/api/v1/client/bookings')
            ->assertUnauthorized();
    }

    public function test_client_api_token_can_still_access_client_endpoints(): void
    {
        $token = Str::random(60);
        User::create([
            'name' => 'Client Account',
            'email' => 'client@example.test',
            'password' => Hash::make('StrongPassword123!'),
            'role' => 'client',
            'api_token' => hash('sha256', $token),
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/client/bookings')
            ->assertOk()
            ->assertJsonPath('status', true);
    }
}
