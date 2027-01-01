<?php

namespace App\Enums;

/**
 * Who can get a landlord account without a platform admin creating it by hand.
 */
enum RegistrationMode: string
{
    /** Anyone: the form sends the link straight away. */
    case Open = 'open';

    /** People ask, a platform admin decides. */
    case Invite = 'invite';

    /** No form at all. */
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => __('Offen'),
            self::Invite => __('Nur mit Einladung'),
            self::Closed => __('Geschlossen'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Open => __('Jeder kann ein Konto als Vermieter anlegen. Der Link dafür geht sofort an die angegebene E-Mail-Adresse.'),
            self::Invite => __('Interessierte fragen eine Einladung an, du entscheidest hier.'),
            self::Closed => __('Kein Formular. Konten für Vermieter legst du selbst an.'),
        };
    }
}
