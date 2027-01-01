<?php

namespace App\Policies;

use App\Enums\InvitationStatus;
use App\Models\InvitationRequest;
use App\Models\User;

/**
 * Requests belong to the installation, not to a company: platform admins only.
 */
class InvitationRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, InvitationRequest $request): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, InvitationRequest $request): bool
    {
        return false;
    }

    public function invite(User $user, InvitationRequest $request): bool
    {
        return $user->isSuperAdmin() && in_array($request->status, [InvitationStatus::Pending, InvitationStatus::Invited, InvitationStatus::Declined], true);
    }

    public function decline(User $user, InvitationRequest $request): bool
    {
        return $user->isSuperAdmin() && in_array($request->status, [InvitationStatus::Pending, InvitationStatus::Invited], true);
    }

    public function delete(User $user, InvitationRequest $request): bool
    {
        return $user->isSuperAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
