<?php

namespace App\Services;

use App\Models\ActivityEvent;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditLogger
{
    public function audit(string $action, ?int $userId = null, array $context = []): void
    {
        $this->write(AuditLog::class, $action, $userId, $context);
    }

    public function activity(string $action, ?int $userId = null, array $context = []): void
    {
        $this->write(ActivityEvent::class, $action, $userId, $context);
    }

    private function write(string $model, string $action, ?int $userId, array $context): void
    {
        try {
            $model::query()->create([
                'action' => $action,
                'user_id' => $userId,
                'context' => $context,
                'ip' => request()?->ip(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Failed to write Mongo audit/activity event', [
                'action' => $action,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
