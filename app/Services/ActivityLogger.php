<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Writes changes to business data into the activity log. Secrets are masked.
 */
class ActivityLogger
{
    /** Attributes whose values never end up in the log. */
    public const MASKED = ['password', 'remember_token', 'token_hash', 'credential'];

    /** Attributes not worth logging. */
    public const IGNORED = ['updated_at', 'created_at', 'last_login_at'];

    public function log(string $event, Model $subject, ?string $description = null): void
    {
        $changes = $this->changesFor($event, $subject);

        if ($event === 'updated' && $changes === []) {
            return;
        }

        $log = new ActivityLog;
        $log->forceFill([
            'user_id' => Auth::id(),
            'company_id' => $subject instanceof Company ? $subject->getKey() : $subject->getAttribute('company_id'),
            'event' => $event,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'description' => $description,
            'changes' => $changes === [] ? null : $changes,
            'ip_address' => app()->runningInConsole() ? null : Request::ip(),
        ])->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function changesFor(string $event, Model $subject): array
    {
        $attributes = match ($event) {
            'created' => $subject->getAttributes(),
            'updated' => $subject->getChanges(),
            default => [],
        };

        $result = [];
        foreach ($attributes as $key => $value) {
            if (in_array($key, self::IGNORED, true)) {
                continue;
            }
            $result[$key] = in_array($key, self::MASKED, true) ? '***' : $value;
        }

        return $result;
    }
}
