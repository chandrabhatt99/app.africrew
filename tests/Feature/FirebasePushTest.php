<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\Professional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class FirebasePushTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_register_and_remove_fcm_device_token(): void
    {
        $token = Str::random(60);
        $client = User::create([
            'name' => 'Push Client',
            'email' => 'pushclient@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'client',
            'api_token' => hash('sha256', $token),
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/client/device-token', [
                'fcm_token' => 'fcm-test-token-client-123',
                'platform' => 'android',
                'device_name' => 'Pixel 8',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => true]);

        $this->assertDatabaseHas('device_tokens', [
            'owner_type' => 'client',
            'owner_id' => $client->id,
            'token' => 'fcm-test-token-client-123',
            'is_active' => true,
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson('/api/v1/client/device-token', [
                'fcm_token' => 'fcm-test-token-client-123',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => true]);

        $this->assertFalse(
            DeviceToken::where('token', 'fcm-test-token-client-123')->firstOrFail()->is_active
        );
    }

    public function test_crew_can_register_fcm_device_token(): void
    {
        $token = Str::random(60);
        $crew = Professional::create([
            'full_name' => 'Push Crew',
            'username' => 'pushcrew',
            'email' => 'pushcrew@example.com',
            'phone' => '+254712345670',
            'category' => 'Usher',
            'password' => Hash::make('Password123!'),
            'status' => 'approved',
            'api_token' => hash('sha256', $token),
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/crew/device-token', [
                'fcm_token' => 'fcm-test-token-crew-456',
                'platform' => 'ios',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => true]);

        $this->assertDatabaseHas('device_tokens', [
            'owner_type' => 'crew',
            'owner_id' => $crew->id,
            'token' => 'fcm-test-token-crew-456',
            'platform' => 'ios',
            'is_active' => true,
        ]);
    }
}
