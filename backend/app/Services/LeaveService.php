<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function apply(User $user, array $data): LeaveRequest
    {
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'end_date' => 'The end date must be on or after the start date.',
            ]);
        }

        $overlap = LeaveRequest::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_APPROVED])
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => 'This leave overlaps an existing pending or approved request.',
            ]);
        }

        $leave = LeaveRequest::query()->create([
            'user_id' => $user->id,
            'leave_type_id' => $data['leave_type_id'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'reason' => $data['reason'] ?? null,
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $this->auditLogger->activity('leave.applied', $user->id, ['leave_id' => $leave->id]);

        return $leave->load(['leaveType', 'user']);
    }

    public function review(User $reviewer, LeaveRequest $leave, string $status, ?string $note = null): LeaveRequest
    {
        if ($leave->status !== LeaveRequest::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Only pending leave requests can be reviewed.',
            ]);
        }

        $leave->update([
            'status' => $status,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        $this->auditLogger->activity('leave.'.$status, $reviewer->id, [
            'leave_id' => $leave->id,
            'employee_id' => $leave->user_id,
        ]);

        return $leave->refresh()->load(['leaveType', 'user', 'reviewer']);
    }
}
