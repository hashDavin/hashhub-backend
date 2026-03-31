<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class ActivityLogService
{
    /**
     * Persist audit row and mirror to application log for ops/debugging.
     *
     * @param  array<string, mixed>  $meta
     */
    public function record(
        ?User $actor,
        string $module,
        string $action,
        ?string $subjectType,
        ?string $subjectId,
        array $meta = []
    ): void {
        try {
            ActivityLog::query()->create([
                'actor_id' => $actor?->id,
                'module' => $module,
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'meta' => $meta ?: null,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('activity_log.write_failed', [
                'error' => $e->getMessage(),
                'module' => $module,
                'action' => $action,
            ]);
        }

        Log::info("{$module}.{$action}", array_filter([
            'actor_id' => $actor?->id,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'meta' => $meta,
        ]));
    }
}
