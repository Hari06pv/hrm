<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->id === $leaveRequest->user_id || $user->canManage($leaveRequest->user);
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function review(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->id === $leaveRequest->user_id && ! $user->isAdmin()) {
            return false;
        }

        return $user->canManage($leaveRequest->user);
    }
}
