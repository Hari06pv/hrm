<?php

namespace App\Services;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class OidcService
{
    public function isConfigured(): bool
    {
        return filled(config('services.oidc.client_id'))
            && filled(config('services.oidc.client_secret'))
            && filled(config('services.oidc.issuer'))
            && filled(config('services.oidc.redirect'));
    }

    public function authorizationUrl(string $state, string $nonce): string
    {
        $discovery = $this->discovery();

        return $discovery['authorization_endpoint'].'?'.http_build_query([
            'client_id' => config('services.oidc.client_id'),
            'redirect_uri' => config('services.oidc.redirect'),
            'response_type' => 'code',
            'scope' => config('services.oidc.scopes', 'openid profile email'),
            'state' => $state,
            'nonce' => $nonce,
        ]);
    }

    /**
     * @return array{sub: string, email: string, name: string, payload: array<string, mixed>}
     */
    public function exchange(string $code, string $expectedNonce): array
    {
        $discovery = $this->discovery();

        $tokenResponse = Http::asForm()->post($discovery['token_endpoint'], [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => config('services.oidc.redirect'),
            'client_id' => config('services.oidc.client_id'),
            'client_secret' => config('services.oidc.client_secret'),
        ])->throw()->json();

        $idToken = $tokenResponse['id_token'] ?? null;
        if (! is_string($idToken)) {
            throw new RuntimeException('OIDC token response did not include an id_token.');
        }

        $jwks = Http::get($discovery['jwks_uri'])->throw()->json();
        $decoded = (array) JWT::decode($idToken, JWK::parseKeySet($jwks));

        if (($decoded['nonce'] ?? null) !== $expectedNonce) {
            throw new RuntimeException('OIDC nonce mismatch.');
        }

        if (rtrim((string) ($decoded['iss'] ?? ''), '/') !== rtrim((string) config('services.oidc.issuer'), '/')) {
            throw new RuntimeException('OIDC issuer mismatch.');
        }

        $audience = $decoded['aud'] ?? null;
        $clientId = config('services.oidc.client_id');
        $audienceMatches = $audience === $clientId || (is_array($audience) && in_array($clientId, $audience, true));
        if (! $audienceMatches) {
            throw new RuntimeException('OIDC audience mismatch.');
        }

        $email = (string) ($decoded['email'] ?? '');
        if ($email === '' && isset($tokenResponse['access_token'], $discovery['userinfo_endpoint'])) {
            $userInfo = Http::withToken($tokenResponse['access_token'])
                ->get($discovery['userinfo_endpoint'])
                ->throw()
                ->json();
            $email = (string) ($userInfo['email'] ?? '');
            $decoded = array_merge($decoded, $userInfo);
        }

        if ($email === '') {
            throw new RuntimeException('OIDC provider did not return an email address.');
        }

        return [
            'sub' => (string) $decoded['sub'],
            'email' => $email,
            'name' => (string) ($decoded['name'] ?? Str::before($email, '@')),
            'payload' => $decoded,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function discovery(): array
    {
        $issuer = rtrim((string) config('services.oidc.issuer'), '/');

        return Cache::remember('oidc.discovery.'.$issuer, 3600, function () use ($issuer) {
            return Http::get($issuer.'/.well-known/openid-configuration')->throw()->json();
        });
    }
}
