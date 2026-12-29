<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /**
     * Record a critical operational action into activity_logs.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function record(
        string $action,
        string $summary,
        ?Model $subject = null,
        array $properties = [],
        ?User $actor = null,
    ): void {
        try {
            $user = $actor ?? Auth::user();
            $ip = request()?->ip();

            ActivityLog::query()->create([
                'user_id' => $user instanceof User ? $user->id : null,
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'summary' => mb_substr($summary, 0, 255),
                'properties' => $properties !== [] ? $properties : null,
                'ip_address' => $ip ? mb_substr($ip, 0, 45) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
