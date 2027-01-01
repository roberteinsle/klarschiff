<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\DeletionRequestMail;
use App\Models\ActivityLog;
use App\Models\InvitationRequest;
use App\Models\User;
use App\Services\Mail\MailerResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Deleting accounts: people ask for it themselves, an admin deletes, and the
 * personal data goes with the account. erase() runs for every deleted user
 * (see User::booted), never for accounts that still exist.
 */
class AccountDeletionService
{
    /** Logged user attributes that identify a person. */
    public const PERSONAL = ['name', 'email', 'phone', 'avatar_path'];

    public const REMOVED = '***';

    public function __construct(private MailerResolver $mailers) {}

    /**
     * Platform admins run the installation; there is nobody they could ask.
     */
    public function canRequest(User $user): bool
    {
        return ! $user->isSuperAdmin();
    }

    /**
     * Notes the request once and tells the admins after the response.
     */
    public function request(User $user): void
    {
        if (! $this->canRequest($user)) {
            throw new AuthorizationException;
        }

        if ($user->deletion_requested_at !== null) {
            return;
        }

        $user->forceFill(['deletion_requested_at' => now()])->save();

        defer(fn () => $this->notifyAdmins($user));
    }

    public function withdraw(User $user): void
    {
        $user->forceFill(['deletion_requested_at' => null])->save();
    }

    /**
     * Who can delete this account: the admins of the company for a cleaner,
     * otherwise (or if there are none) the platform admins.
     *
     * @return Collection<int, User>
     */
    public function recipients(User $user): Collection
    {
        if ($user->isCleaner()) {
            $admins = User::query()
                ->where('company_id', $user->company_id)
                ->where('role', UserRole::CompanyAdmin->value)
                ->where('is_active', true)
                ->get();

            if ($admins->isNotEmpty()) {
                return $admins;
            }
        }

        return User::query()
            ->where('role', UserRole::SuperAdmin->value)
            ->where('is_active', true)
            ->get();
    }

    private function notifyAdmins(User $user): void
    {
        // Host only from APP_URL, never from the request.
        $url = rtrim((string) config('app.url'), '/').'/admin/benutzer/'.$user->getKey().'/bearbeiten';

        foreach ($this->recipients($user) as $admin) {
            try {
                $this->mailers->mailerFor($user->company)
                    ->to($admin->email)
                    ->send(new DeletionRequestMail($admin->name, $user->name, $url));
            } catch (Throwable $e) {
                // The request itself stays visible in the user list.
                Log::error('Deletion request could not be mailed.', [
                    'user_id' => $user->getKey(),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Removes what would outlive the account: name, e-mail, phone and picture in the
     * activity log, and the picture files (also earlier ones). The entries themselves
     * stay, so it remains visible that something changed and when.
     */
    public function erase(User $user): void
    {
        $avatars = [$user->avatar_path];

        ActivityLog::query()
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->eachById(function (ActivityLog $log) use (&$avatars): void {
                $changes = $log->getAttribute('changes');

                if (is_array($changes)) {
                    $avatars[] = $changes['avatar_path'] ?? null;

                    foreach (self::PERSONAL as $key) {
                        if (isset($changes[$key])) {
                            $changes[$key] = self::REMOVED;
                        }
                    }
                }

                $log->forceFill([
                    'changes' => $changes,
                    // "Als … angemeldet" contains the name.
                    'description' => $log->getAttribute('description') === null ? null : __('Name entfernt, Konto gelöscht'),
                ])->save();
            });

        // The request this account came from, if it is not deleted yet (LeftoverCleaner passes no address).
        if (filled($user->getAttribute('email'))) {
            InvitationRequest::query()->where('email', $user->email)->delete();
        }

        $directory = config('klarschiff.avatars.directory').'/';
        $files = array_values(array_unique(array_filter(
            $avatars,
            fn (mixed $path): bool => is_string($path) && str_starts_with($path, $directory) && ! str_contains($path, '..'),
        )));

        if ($files !== []) {
            DB::afterCommit(fn () => Storage::disk(config('klarschiff.avatars.disk'))->delete($files));
        }
    }
}
