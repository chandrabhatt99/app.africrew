<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GoogleIdTokenVerifier
{
    /**
     * Verify a Google OpenID Connect ID token against the configured OAuth client.
     *
     * @return array{sub: string, email: string, name: string, picture: ?string}|null
     */
    public function verify(string $idToken, string $clientId): ?array
    {
        $response = Http::acceptJson()
            ->timeout(10)
            ->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $idToken,
            ]);

        if (!$response->successful()) {
            if ($response->serverError()) {
                throw new GoogleTokenVerificationUnavailable('Google token verification service returned an error.');
            }

            return null;
        }

        $claims = $response->json();
        if (!is_array($claims)) {
            return null;
        }

        $issuer = $claims['iss'] ?? null;
        $subject = trim((string) ($claims['sub'] ?? ''));
        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $emailVerified = filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $expiresAt = filter_var($claims['exp'] ?? null, FILTER_VALIDATE_INT);

        $allowedClients = array_filter(array_unique([
            $clientId,
            (string) config('services.google.client_id'),
            (string) env('GOOGLE_CLIENT_ID'),
            (string) env('GOOGLE_ANDROID_CLIENT_ID'),
            (string) env('GOOGLE_IOS_CLIENT_ID'),
        ]));

        $audience = (string) ($claims['aud'] ?? '');
        $audMatch = in_array($audience, $allowedClients, true) || hash_equals($clientId, $audience);

        if (
            !in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)
            || !$audMatch
            || $subject === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !$emailVerified
            || $expiresAt === false
            || $expiresAt <= now()->timestamp
        ) {
            return null;
        }

        $picture = $claims['picture'] ?? null;

        return [
            'sub' => $subject,
            'email' => $email,
            'name' => trim((string) ($claims['name'] ?? '')) ?: $email,
            'picture' => is_string($picture) && str_starts_with($picture, 'https://') && strlen($picture) <= 255
                ? $picture
                : null,
        ];
    }
}
