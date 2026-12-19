<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceLeaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_login_clock_in_and_apply_for_leave(): void
    {
        $user = User::factory()->create([
            'email' => 'worker@example.com',
            'password' => 'password',
            'role' => User::ROLE_EMPLOYEE,
        ]);
        $type = LeaveType::query()->create([
            'name' => 'Annual leave',
            'slug' => 'annual',
            'annual_allowance' => 12,
        ]);

        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173/login',
        ])->postJson('/api/login', [
            'email' => 'worker@example.com',
            'password' => 'password',
        ])->assertOk()->assertJsonPath('data.email', 'worker@example.com');

        $this->actingAs($user)
            ->postJson('/api/attendance/clock-in')
            ->assertSuccessful();

        $this->actingAs($user)
            ->postJson('/api/leaves', [
                'leave_type_id' => $type->id,
                'start_date' => now()->addWeek()->toDateString(),
                'end_date' => now()->addWeek()->addDay()->toDateString(),
                'reason' => 'Trip',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_manager_can_approve_team_leave(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'manager_id' => $manager->id,
        ]);
        $type = LeaveType::query()->create([
            'name' => 'Sick leave',
            'slug' => 'sick',
            'annual_allowance' => 8,
        ]);
        $leave = LeaveRequest::query()->create([
            'user_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $this->actingAs($manager)
            ->postJson("/api/leaves/{$leave->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');
    }
}
