<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardService
{
    public function visibleUsers(User $actor): Collection
    {
        $query = User::query()->with(['team', 'manager'])->where('is_active', true)->orderBy('name');

        if ($actor->isAdmin()) {
            return $query->get();
        }

        if ($actor->isManager()) {
            return $query->where(function ($builder) use ($actor) {
                $builder->where('id', $actor->id)->orWhere('manager_id', $actor->id);
            })->get();
        }

        return $query->where('id', $actor->id)->get();
    }

    public function withTodayStatus(Collection $users): Collection
    {
        $today = now()->toDateString();
        $ids = $users->pluck('id');

        $attendance = AttendanceRecord::query()
            ->whereIn('user_id', $ids)
            ->whereDate('work_date', $today)
            ->get()
            ->keyBy('user_id');

        $onLeave = LeaveRequest::query()
            ->whereIn('user_id', $ids)
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->pluck('user_id')
            ->all();

        return $users->map(function (User $user) use ($attendance, $onLeave) {
            $record = $attendance->get($user->id);
            $status = 'absent';

            if (in_array($user->id, $onLeave, true)) {
                $status = 'on_leave';
            } elseif ($record?->clock_in_at) {
                $status = 'present';
            }

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'team' => $user->team?->name,
                'manager' => $user->manager?->name,
                'status' => $status,
                'clock_in_at' => $record?->clock_in_at?->toIso8601String(),
                'clock_out_at' => $record?->clock_out_at?->toIso8601String(),
            ];
        });
    }

    public function todayAbsentees(User $actor): array
    {
        $rows = $this->withTodayStatus($this->visibleUsers($actor));

        return [
            'date' => now()->toDateString(),
            'totals' => [
                'present' => $rows->where('status', 'present')->count(),
                'on_leave' => $rows->where('status', 'on_leave')->count(),
                'absent' => $rows->where('status', 'absent')->count(),
            ],
            'people' => $rows->values(),
        ];
    }
}
