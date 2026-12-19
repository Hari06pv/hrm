<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function store(LoginRequest $request): UserResource
    {
        if (! Auth::attempt($request->only('email', 'password'), true)) {
            throw ValidationException::withMessages([
                'email' => 'The provided credentials are incorrect.',
            ]);
        }

        $request->session()->regenerate();
        $user = $request->user()->load(['team', 'manager', 'identities']);

        if (! $user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'This account is inactive.',
            ]);
        }

        $this->auditLogger->audit('auth.login', $user->id, ['method' => 'password']);

        return new UserResource($user);
    }

    public function destroy(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $this->auditLogger->audit('auth.logout', $userId);

        return response()->json(['message' => 'Logged out.']);
    }
}
