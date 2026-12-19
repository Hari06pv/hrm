<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewLeaveRequest;
use App\Http\Requests\StoreLeaveRequest;
use App\Http\Resources\LeaveRequestResource;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\LeaveService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $leaveService) {}

    public function types(): array
    {
        return ['data' => LeaveType::query()->orderBy('name')->get(['id', 'name', 'slug', 'annual_allowance'])];
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', LeaveRequest::class);

        $query = LeaveRequest::query()->with(['user', 'leaveType', 'reviewer'])->latest();
        $user = $request->user();

        if ($user->isAdmin()) {
            // org-wide listing
        } elseif ($user->isManager()) {
            $teamIds = User::query()->where('manager_id', $user->id)->orWhere('id', $user->id)->pluck('id');
            $query->whereIn('user_id', $teamIds);
        } else {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return LeaveRequestResource::collection($query->get());
    }

    public function store(StoreLeaveRequest $request): LeaveRequestResource
    {
        $leave = $this->leaveService->apply($request->user(), $request->validated());

        return new LeaveRequestResource($leave);
    }

    public function approve(ReviewLeaveRequest $request, LeaveRequest $leaveRequest): LeaveRequestResource
    {
        $leave = $this->leaveService->review(
            $request->user(),
            $leaveRequest,
            LeaveRequest::STATUS_APPROVED,
            $request->validated('review_note'),
        );

        return new LeaveRequestResource($leave);
    }

    public function reject(ReviewLeaveRequest $request, LeaveRequest $leaveRequest): LeaveRequestResource
    {
        $leave = $leaveRequest;
        $updated = $this->leaveService->review(
            $request->user(),
            $leave,
            LeaveRequest::STATUS_REJECTED,
            $request->validated('review_note'),
        );

        return new LeaveRequestResource($updated);
    }

    public function calendar(Request $request): array
    {
        $start = $request->date('start')?->toDateString() ?? now()->startOfMonth()->toDateString();
        $end = $request->date('end')?->toDateString() ?? now()->endOfMonth()->toDateString();
        $user = $request->user();

        $query = LeaveRequest::query()
            ->with(['user', 'leaveType'])
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start);

        if ($user->isAdmin()) {
            // all
        } elseif ($user->isManager()) {
            $teamIds = User::query()->where('manager_id', $user->id)->orWhere('id', $user->id)->pluck('id');
            $query->whereIn('user_id', $teamIds);
        } else {
            $query->where('user_id', $user->id);
        }

        return [
            'data' => LeaveRequestResource::collection($query->get())->resolve(),
            'holidays' => Holiday::query()
                ->whereBetween('holiday_date', [$start, $end])
                ->orderBy('holiday_date')
                ->get(['id', 'name', 'holiday_date']),
        ];
    }
}
