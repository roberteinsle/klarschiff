<?php

namespace App\Enums;

enum InvitationStatus: string
{
    case Pending = 'pending';
    case Invited = 'invited';
    case Accepted = 'accepted';
    case Declined = 'declined';
}
