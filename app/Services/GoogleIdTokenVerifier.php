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
            ->timeout(5)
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

        if (
            !in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)
            || !hash_equals($clientId, (string) ($claims['aud'] ?? ''))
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
