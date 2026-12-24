<?php

namespace App\Services;

use App\Jobs\SendPushNotificationJob;
use App\Models\DeviceToken;
use App\Models\Professional;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebasePushService
{
    /**
     * Dispatch a push notification asynchronously to a Client's active devices.
     *
     * @param  array<string, scalar|null>  $data
     */
    public function sendToClient(int $clientId, string $title, string $body, array $data = []): void
    {
        $this->dispatchToOwner('client', $clientId, $title, $body, $data);
    }

    /**
     * Dispatch a push notification asynchronously to a Crew member's active devices.
     *
     * @param  array<string, scalar|null>  $data
     */
    public function sendToCrew(int $crewId, string $title, string $body, array $data = []): void
    {
        $this->dispatchToOwner('crew', $crewId, $title, $body, $data);
    }

    /**
     * Resolve whether a User belongs to a Crew (Professional) or Client and dispatch push.
     *
     * @param  array<string, scalar|null>  $data
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): void
    {
        if ($user->role === 'client') {
            $this->sendToClient($user->id, $title, $body, $data);
            return;
        }

        $professional = Professional::where('email', $user->email)->first();
        if ($professional) {
            $this->sendToCrew($professional->id, $title, $body, $data);
            return;
        }

        $this->sendToClient($user->id, $title, $body, $data);
    }

    /**
     * Dispatch queued/after-response push job for an owner.
     *
     * @param  array<string, scalar|null>  $data
     */
    protected function dispatchToOwner(string $ownerType, int $ownerId, string $title, string $body, array $data = []): void
    {
        if (!config('firebase.enabled', true)) {
            return;
        }

        try {
            if (config('queue.default') === 'sync') {
                SendPushNotificationJob::dispatchSync($ownerType, $ownerId, $title, $body, $data);
            } else {
                SendPushNotificationJob::dispatchAfterResponse($ownerType, $ownerId, $title, $body, $data);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch push notification job: ' . $e->getMessage(), [
                'owner_type' => $ownerType,
                'owner_id' => $ownerId,
            ]);
        }
    }

    /**
     * Synchronously send push notification to all active tokens for an owner.
     *
     * @param  array<string, scalar|null>  $data
     * @return array{sent: int, failed: int, skipped: bool, reason?: string}
     */
    public function sendNowToOwner(string $ownerType, int $ownerId, string $title, string $body, array $data = []): array
    {
        if (!config('firebase.enabled', true)) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => true, 'reason' => 'Firebase push is disabled.'];
        }

        $tokens = DeviceToken::where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->where('is_active', true)
            ->pluck('token')
            ->all();

        if (empty($tokens)) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => true, 'reason' => 'No active device tokens registered.'];
        }

        $credentials = $this->loadCredentials();
        if (!$credentials) {
            Log::info('[FCM Skipped] Firebase service account credentials not configured yet.', [
                'owner_type' => $ownerType,
                'owner_id' => $ownerId,
                'title' => $title,
            ]);
            return ['sent' => 0, 'failed' => 0, 'skipped' => true, 'reason' => 'Firebase credentials not configured.'];
        }

        $accessToken = $this->getAccessToken($credentials);
        if (!$accessToken) {
            return ['sent' => 0, 'failed' => count($tokens), 'skipped' => false, 'reason' => 'Failed to obtain Google OAuth token.'];
        }

        $sent = 0;
        $failed = 0;
        foreach ($tokens as $token) {
            $ok = $this->sendToToken($credentials['project_id'], $accessToken, $token, $title, $body, $data);
            if ($ok) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'skipped' => false];
    }

    /**
     * Send a single FCM HTTP v1 message to one registration token.
     *
     * @param  array<string, scalar|null>  $data
     */
    public function sendToToken(
        string $projectId,
        string $accessToken,
        string $deviceToken,
        string $title,
        string $body,
        array $data = []
    ): bool {
        $stringData = [];
        foreach ($data as $key => $value) {
            if ($value !== null) {
                $stringData[(string) $key] = (string) $value;
            }
        }

        $payload = [
            'message' => [
                'token' => $deviceToken,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'channel_id' => (string) config('firebase.android_channel_id', 'africrew_default'),
                        'sound' => 'default',
                    ],
                ],
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'sound' => 'default',
                        ],
                    ],
                ],
            ],
        ];

        if (!empty($stringData)) {
            $payload['message']['data'] = $stringData;
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        try {
            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->post($url, $payload);

            if ($response->successful()) {
                DeviceToken::where('token', $deviceToken)->update(['last_used_at' => now()]);
                return true;
            }

            $errorCode = $response->json('error.details.0.errorCode')
                ?? $response->json('error.status');

            if ($response->status() === 404 || in_array($errorCode, ['UNREGISTERED', 'NOT_FOUND'], true)) {
                DeviceToken::where('token', $deviceToken)->update(['is_active' => false]);
            }

            Log::warning('FCM v1 send failed', [
                'status' => $response->status(),
                'error' => $response->json('error.message') ?? $response->body(),
                'error_code' => $errorCode,
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::error('FCM v1 HTTP exception: ' . $e->getMessage());
            return false;
        }
    }

    public function isConfigured(): bool
    {
        return $this->loadCredentials() !== null;
    }

    /**
     * Load Firebase service account credentials from JSON file or .env fallback.
     *
     * @return array{project_id: string, client_email: string, private_key: string}|null
     */
    protected function loadCredentials(): ?array
    {
        $configuredPath = (string) config('firebase.credentials', '');
        if ($configuredPath !== '') {
            $resolvedPath = $this->resolvePath($configuredPath);
            if (is_file($resolvedPath) && is_readable($resolvedPath)) {
                $decoded = json_decode((string) file_get_contents($resolvedPath), true);
                if (
                    is_array($decoded)
                    && !empty($decoded['client_email'])
                    && !empty($decoded['private_key'])
                ) {
                    return [
                        'project_id' => (string) ($decoded['project_id'] ?? config('firebase.project_id', 'africrew')),
                        'client_email' => (string) $decoded['client_email'],
                        'private_key' => (string) $decoded['private_key'],
                    ];
                }
            }
        }

        $clientEmail = (string) config('firebase.client_email', '');
        $privateKey = str_replace('\n', "\n", (string) config('firebase.private_key', ''));
        $projectId = (string) config('firebase.project_id', 'africrew');

        if ($clientEmail !== '' && $privateKey !== '' && $projectId !== '') {
            return [
                'project_id' => $projectId,
                'client_email' => $clientEmail,
                'private_key' => $privateKey,
            ];
        }

        return null;
    }

    protected function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    /**
     * Exchange a signed JWT for a Google OAuth2 access token (cached 50 minutes).
     *
     * @param  array{project_id: string, client_email: string, private_key: string}  $credentials
     */
    protected function getAccessToken(array $credentials): ?string
    {
        $cacheKey = 'fcm_oauth_token_' . md5($credentials['client_email'] . '|' . $credentials['project_id']);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($credentials): ?string {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $unsignedJwt = "{$header}.{$claims}";
            $signature = '';
            $signed = @openssl_sign($unsignedJwt, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);

            if (!$signed) {
                Log::error('Failed to sign Firebase JWT using private key.');
                return null;
            }

            $jwt = $unsignedJwt . '.' . $this->base64UrlEncode($signature);

            $response = Http::asForm()
                ->timeout(10)
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (!$response->successful() || empty($response->json('access_token'))) {
                Log::error('Failed to fetch Google OAuth token for FCM', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }

            return (string) $response->json('access_token');
        });
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
