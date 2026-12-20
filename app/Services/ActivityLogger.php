<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

/**
 * Writes changes to business data into the activity log. Secrets are masked.
 */
class ActivityLogger
{
    /** Attributes whose values never end up in the log. */
    public const MASKED = ['password', 'remember_token', 'token_hash', 'credential'];

    /** Attributes not worth logging. */
    public const IGNORED = ['updated_at', 'created_at', 'last_login_at'];

    /** Hidden context key naming the channel of a change, e.g. "MCP: Claude Robert". */
    public const VIA = 'activity_via';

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
            'description' => $this->describe($description),
            'changes' => $changes === [] ? null : $changes,
            'ip_address' => app()->runningInConsole() ? null : Request::ip(),
        ])->save();
    }

    /**
     * Adds the channel (e.g. the MCP token) to the description, if there is one.
     */
    private function describe(?string $description): ?string
    {
        $via = Context::getHidden(self::VIA);

        if (! is_string($via) || $via === '') {
            return $description;
        }

        $via = __('über :via', ['via' => $via]);

        // The column holds 255 characters; keep the channel, shorten the text.
        return $description === null
            ? Str::limit($via, 255)
            : Str::limit($description, 250 - mb_strlen($via)).' ('.$via.')';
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
