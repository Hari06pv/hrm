<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\IdentityController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\UserController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [LoginController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy']);
    Route::get('/me', function (Request $request) {
        return new UserResource($request->user()->load(['team', 'manager', 'identities']));
    });

    Route::get('/identities', [IdentityController::class, 'index']);
    Route::delete('/identities/{provider}', [IdentityController::class, 'destroy']);

    Route::get('/attendance/today', [AttendanceController::class, 'today']);
    Route::get('/attendance/history', [AttendanceController::class, 'history']);
    Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn']);
    Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut']);

    Route::get('/leave-types', [LeaveController::class, 'types']);
    Route::get('/leaves', [LeaveController::class, 'index']);
    Route::post('/leaves', [LeaveController::class, 'store']);
    Route::post('/leaves/{leaveRequest}/approve', [LeaveController::class, 'approve']);
    Route::post('/leaves/{leaveRequest}/reject', [LeaveController::class, 'reject']);
    Route::get('/calendar', [LeaveController::class, 'calendar']);

    Route::get('/dashboard/users', [DashboardController::class, 'users']);
    Route::get('/dashboard/absentees', [DashboardController::class, 'absentees']);
    Route::get('/dashboard/activity', [DashboardController::class, 'activity']);

    Route::get('/teams', [UserController::class, 'teams']);
    Route::post('/users', [UserController::class, 'store'])->middleware('role:admin');
});
