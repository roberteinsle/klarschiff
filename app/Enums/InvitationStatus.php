<?php

namespace App\Enums;

enum InvitationStatus: string
{
    /** The address is not confirmed yet; nobody but the person knows about the request. */
    case Unconfirmed = 'unconfirmed';

    /** Waiting for a platform admin. */
    case Pending = 'pending';
    case Invited = 'invited';
    case Accepted = 'accepted';
    case Declined = 'declined';
}
