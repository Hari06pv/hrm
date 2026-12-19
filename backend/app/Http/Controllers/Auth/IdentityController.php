<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\IdentityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IdentityController extends Controller
{
    public function __construct(private readonly IdentityService $identityService) {}

    public function index(Request $request): UserResource
    {
        return new UserResource($request->user()->load(['team', 'manager', 'identities']));
    }

    public function destroy(Request $request, string $provider): JsonResponse
    {
        abort_unless(in_array($provider, ['google', 'oidc'], true), 404);
        $this->identityService->unlink($request->user(), $provider);

        return response()->json(['message' => 'Identity unlinked.']);
    }
}
