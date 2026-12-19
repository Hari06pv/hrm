<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\IdentityService;
use App\Services\OidcService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class OAuthController extends Controller
{
    public function __construct(
        private readonly IdentityService $identityService,
        private readonly OidcService $oidcService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function redirectGoogle(Request $request): RedirectResponse
    {
        if (! $this->googleConfigured()) {
            return $this->frontendRedirect('oauth_not_configured');
        }

        $request->session()->put('oauth_intent', $request->user() ? 'link' : 'login');

        return Socialite::driver('google')->scopes(['openid', 'profile', 'email'])->redirect();
    }

    public function callbackGoogle(Request $request): RedirectResponse
    {
        if (! $this->googleConfigured()) {
            return $this->frontendRedirect('oauth_not_configured');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return $this->frontendRedirect('oauth_failed');
        }

        return $this->complete(
            $request,
            'google',
            (string) $googleUser->getId(),
            (string) $googleUser->getEmail(),
            (string) ($googleUser->getName() ?: $googleUser->getNickname()),
            $googleUser->user ?? [],
        );
    }

    public function redirectOidc(Request $request): RedirectResponse
    {
        if (! $this->oidcService->isConfigured()) {
            return $this->frontendRedirect('oauth_not_configured');
        }

        $state = Str::random(40);
        $nonce = Str::random(40);
        $request->session()->put('oauth_intent', $request->user() ? 'link' : 'login');
        $request->session()->put('oidc_state', $state);
        $request->session()->put('oidc_nonce', $nonce);

        return redirect()->away($this->oidcService->authorizationUrl($state, $nonce));
    }

    public function callbackOidc(Request $request): RedirectResponse
    {
        if (! $this->oidcService->isConfigured()) {
            return $this->frontendRedirect('oauth_not_configured');
        }

        if ($request->string('state')->toString() !== $request->session()->pull('oidc_state')) {
            return $this->frontendRedirect('oauth_failed');
        }

        try {
            $profile = $this->oidcService->exchange(
                $request->string('code')->toString(),
                (string) $request->session()->pull('oidc_nonce'),
            );
        } catch (Throwable) {
            return $this->frontendRedirect('oauth_failed');
        }

        return $this->complete(
            $request,
            'oidc',
            $profile['sub'],
            $profile['email'],
            $profile['name'],
            $profile['payload'],
        );
    }

    private function complete(
        Request $request,
        string $provider,
        string $providerUserId,
        string $email,
        string $name,
        array $payload,
    ): RedirectResponse {
        $intent = $request->session()->pull('oauth_intent', 'login');

        try {
            if ($intent === 'link' && $request->user()) {
                $this->identityService->link($request->user(), $provider, $providerUserId, $email, $payload);

                return redirect()->away(rtrim((string) config('app.frontend_url'), '/').'/profile?linked='.$provider);
            }

            $user = $this->identityService->findOrCreateFromProvider($provider, $providerUserId, $email, $name, $payload);

            if (! $user->is_active) {
                return $this->frontendRedirect('account_inactive');
            }

            Auth::login($user, true);
            $request->session()->regenerate();
            $this->auditLogger->audit('auth.login', $user->id, ['method' => $provider]);

            return redirect()->away(rtrim((string) config('app.frontend_url'), '/').'/');
        } catch (Throwable) {
            return $this->frontendRedirect('oauth_failed');
        }
    }

    private function googleConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function frontendRedirect(string $error): RedirectResponse
    {
        return redirect()->away(rtrim((string) config('app.frontend_url'), '/').'/login?error='.$error);
    }
}
