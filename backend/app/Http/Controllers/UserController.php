<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Team;
use App\Models\User;
use App\Services\AuditLogger;

class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function store(StoreUserRequest $request): UserResource
    {
        $user = User::query()->create($request->validated() + ['is_active' => true]);
        $this->auditLogger->audit('user.created', $request->user()->id, ['created_user_id' => $user->id]);

        return new UserResource($user->load(['team', 'manager']));
    }

    public function teams(): array
    {
        return ['data' => Team::query()->orderBy('name')->get(['id', 'name', 'manager_id'])];
    }
}
