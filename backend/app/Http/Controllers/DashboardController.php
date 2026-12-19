<?php

namespace App\Http\Controllers;

use App\Models\ActivityEvent;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function users(Request $request): array
    {
        $this->authorize('viewAny', \App\Models\User::class);

        return [
            'data' => $this->dashboardService
                ->withTodayStatus($this->dashboardService->visibleUsers($request->user()))
                ->values(),
        ];
    }

    public function absentees(Request $request): array
    {
        return $this->dashboardService->todayAbsentees($request->user());
    }

    public function activity(Request $request): array
    {
        try {
            $query = ActivityEvent::query()->orderByDesc('created_at')->limit(20);

            if (! $request->user()->isAdmin()) {
                $query->where('user_id', $request->user()->id);
            }

            return ['data' => $query->get()];
        } catch (\Throwable) {
            return ['data' => []];
        }
    }
}
