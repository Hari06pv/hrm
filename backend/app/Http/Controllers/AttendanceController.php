<?php

namespace App\Http\Controllers;

use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function today(Request $request): AttendanceRecordResource|array
    {
        $record = $this->attendanceService->today($request->user());

        return $record ? new AttendanceRecordResource($record) : ['data' => null];
    }

    public function history(Request $request): AnonymousResourceCollection
    {
        $records = AttendanceRecord::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('work_date')
            ->limit(30)
            ->get();

        return AttendanceRecordResource::collection($records);
    }

    public function clockIn(Request $request): AttendanceRecordResource
    {
        return new AttendanceRecordResource($this->attendanceService->clockIn($request->user()));
    }

    public function clockOut(Request $request): AttendanceRecordResource
    {
        return new AttendanceRecordResource($this->attendanceService->clockOut($request->user()));
    }
}
