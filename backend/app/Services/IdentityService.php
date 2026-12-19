<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserIdentity;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IdentityService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function findOrCreateFromProvider(string $provider, string $providerUserId, string $email, string $name, array $payload = []): User
    {
        $identity = UserIdentity::query()
            ->where('provider', $provider)
            ->where('provider_user_id', $providerUserId)
            ->first();

        if ($identity) {
            return $identity->user;
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $user = User::query()->create([
                'name' => $name !== '' ? $name : Str::before($email, '@'),
                'email' => $email,
                'password' => null,
                'role' => User::ROLE_EMPLOYEE,
                'email_verified_at' => now(),
                'is_active' => true,
            ]);
        }

        $this->link($user, $provider, $providerUserId, $email, $payload);

        return $user->refresh();
    }

    public function link(User $user, string $provider, string $providerUserId, ?string $email, array $payload = []): UserIdentity
    {
        $existing = UserIdentity::query()
            ->where('provider', $provider)
            ->where('provider_user_id', $providerUserId)
            ->first();

        if ($existing && $existing->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'provider' => 'This identity is already linked to another account.',
            ]);
        }

        $identity = UserIdentity::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'provider' => $provider,
            ],
            [
                'provider_user_id' => $providerUserId,
                'email' => $email,
                'payload' => $payload,
            ],
        );

        $this->auditLogger->audit('identity.linked', $user->id, ['provider' => $provider]);

        return $identity;
    }

    public function unlink(User $user, string $provider): void
    {
        $hasPassword = filled($user->password);
        $otherIdentities = $user->identities()->where('provider', '!=', $provider)->exists();

        if (! $hasPassword && ! $otherIdentities) {
            throw ValidationException::withMessages([
                'provider' => 'Set a password or keep another linked provider before unlinking.',
            ]);
        }

        $user->identities()->where('provider', $provider)->delete();
        $this->auditLogger->audit('identity.unlinked', $user->id, ['provider' => $provider]);
    }
}
