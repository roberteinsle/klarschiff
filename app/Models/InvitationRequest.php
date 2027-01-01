<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Services\Registration\InvitationService;
use Database\Factories\InvitationRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Someone who would like a landlord account. Status and token are internal and only
 * change in InvitationService. Not observed by ActivityObserver: the log would keep the
 * personal data longer than the request itself.
 *
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string|null $phone
 * @property string|null $message
 * @property InvitationStatus $status
 * @property string|null $token_hash
 * @property Carbon|null $expires_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $decided_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $created_at
 */
class InvitationRequest extends Model
{
    /** @use HasFactory<InvitationRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'message',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
            'expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'decided_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function isExpired(): bool
    {
        return $this->status === InvitationStatus::Invited && ($this->expires_at === null || $this->expires_at->isPast());
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isExpired() => __('Abgelaufen'),
            $this->status === InvitationStatus::Unconfirmed => __('Unbestätigt'),
            $this->status === InvitationStatus::Invited => __('Eingeladen'),
            $this->status === InvitationStatus::Accepted => __('Angenommen'),
            $this->status === InvitationStatus::Declined => __('Abgelehnt'),
            default => __('Offen'),
        };
    }

    /**
     * When InvitationService::purge() removes the request; null while nobody has decided.
     */
    public function deletedFrom(): ?Carbon
    {
        // Nobody confirmed the address: gone as soon as the link has expired.
        if ($this->status === InvitationStatus::Unconfirmed) {
            return $this->expires_at;
        }

        $finished = match ($this->status) {
            InvitationStatus::Pending => null,
            InvitationStatus::Invited => $this->expires_at,
            InvitationStatus::Accepted => $this->accepted_at,
            InvitationStatus::Declined => $this->decided_at,
        };

        return $finished?->copy()->addDays(InvitationService::retentionDays());
    }
}
