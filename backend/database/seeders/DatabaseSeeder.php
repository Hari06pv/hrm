<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Avery Admin',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $manager = User::query()->updateOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name' => 'Morgan Manager',
                'password' => 'password',
                'role' => User::ROLE_MANAGER,
                'manager_id' => $admin->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $team = Team::query()->updateOrCreate(
            ['name' => 'Engineering'],
            ['manager_id' => $manager->id],
        );

        $manager->update(['team_id' => $team->id]);
        $admin->update(['team_id' => $team->id]);

        $alice = User::query()->updateOrCreate(
            ['email' => 'alice@example.com'],
            [
                'name' => 'Alice Employee',
                'password' => 'password',
                'role' => User::ROLE_EMPLOYEE,
                'team_id' => $team->id,
                'manager_id' => $manager->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $bob = User::query()->updateOrCreate(
            ['email' => 'bob@example.com'],
            [
                'name' => 'Bob Employee',
                'password' => 'password',
                'role' => User::ROLE_EMPLOYEE,
                'team_id' => $team->id,
                'manager_id' => $manager->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $cara = User::query()->updateOrCreate(
            ['email' => 'cara@example.com'],
            [
                'name' => 'Cara Employee',
                'password' => 'password',
                'role' => User::ROLE_EMPLOYEE,
                'team_id' => $team->id,
                'manager_id' => $manager->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $annual = LeaveType::query()->updateOrCreate(['slug' => 'annual'], ['name' => 'Annual leave', 'annual_allowance' => 18]);
        LeaveType::query()->updateOrCreate(['slug' => 'sick'], ['name' => 'Sick leave', 'annual_allowance' => 10]);
        LeaveType::query()->updateOrCreate(['slug' => 'unpaid'], ['name' => 'Unpaid leave', 'annual_allowance' => 0]);

        Holiday::query()->updateOrCreate(
            ['holiday_date' => now()->copy()->addDays(10)->toDateString()],
            ['name' => 'Company holiday'],
        );

        AttendanceRecord::query()->updateOrCreate(
            ['user_id' => $alice->id, 'work_date' => now()->toDateString()],
            ['clock_in_at' => now()->setTime(9, 5), 'clock_out_at' => null],
        );

        AttendanceRecord::query()->updateOrCreate(
            ['user_id' => $manager->id, 'work_date' => now()->toDateString()],
            ['clock_in_at' => now()->setTime(8, 50), 'clock_out_at' => null],
        );

        LeaveRequest::query()->updateOrCreate(
            [
                'user_id' => $bob->id,
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
            ],
            [
                'leave_type_id' => $annual->id,
                'status' => LeaveRequest::STATUS_APPROVED,
                'reason' => 'Family appointment',
                'reviewed_by' => $manager->id,
                'reviewed_at' => now()->subDay(),
            ],
        );

        LeaveRequest::query()->updateOrCreate(
            [
                'user_id' => $cara->id,
                'start_date' => now()->copy()->addDays(3)->toDateString(),
                'end_date' => now()->copy()->addDays(4)->toDateString(),
            ],
            [
                'leave_type_id' => $annual->id,
                'status' => LeaveRequest::STATUS_PENDING,
                'reason' => 'Personal travel',
            ],
        );
    }
}
