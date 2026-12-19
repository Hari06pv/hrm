<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function today(User $user): ?AttendanceRecord
    {
        return AttendanceRecord::query()
            ->where('user_id', $user->id)
            ->whereDate('work_date', now()->toDateString())
            ->first();
    }

    public function clockIn(User $user): AttendanceRecord
    {
        $record = $this->today($user);

        if ($record?->clock_in_at) {
            throw ValidationException::withMessages([
                'attendance' => 'You have already clocked in today.',
            ]);
        }

        $record = AttendanceRecord::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'work_date' => now()->toDateString(),
            ],
            [
                'clock_in_at' => now(),
            ],
        );

        $this->auditLogger->activity('attendance.clock_in', $user->id, [
            'work_date' => $record->work_date?->toDateString(),
        ]);

        return $record;
    }

    public function clockOut(User $user): AttendanceRecord
    {
        $record = $this->today($user);

        if (! $record?->clock_in_at) {
            throw ValidationException::withMessages([
                'attendance' => 'Clock in before clocking out.',
            ]);
        }

        if ($record->clock_out_at) {
            throw ValidationException::withMessages([
                'attendance' => 'You have already clocked out today.',
            ]);
        }

        $record->update(['clock_out_at' => now()]);

        $this->auditLogger->activity('attendance.clock_out', $user->id, [
            'work_date' => $record->work_date?->toDateString(),
        ]);

        return $record->refresh();
    }
}
