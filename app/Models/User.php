<?php

namespace App\Models;

use App\Enums\ShiftStatus;
use App\Enums\UserRole;
use App\Services\AccountDeletionService;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

/**
 * @property int $id
 * @property int|null $company_id
 * @property UserRole $role
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $avatar_path
 * @property bool $is_active
 * @property bool $assigned_to_all_properties
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $last_login_at
 * @property Carbon|null $deletion_requested_at
 * @property-read Company|null $company
 *
 * Role, company, activity flag and the "all properties" assignment are internal
 * fields: they are not mass assignable and are set with forceFill() by services
 * or by the admin forms after an explicit authorization check.
 */
class User extends Authenticatable implements FilamentUser, HasAvatar, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'avatar_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        // Upcoming shifts of a deleted cleaner become open again instead of
        // staying "assigned" to nobody (the foreign key only nulls cleaner_id).
        static::deleting(function (User $user): void {
            $user->upcomingAssignedShifts()
                ->update(['status' => ShiftStatus::Open->value, 'cleaner_id' => null, 'claimed_at' => null]);

            app(AccountDeletionService::class)->erase($user);
        });
    }

    /**
     * All or nothing: reopened shifts, erased log data and the account itself.
     */
    public function delete(): ?bool
    {
        return DB::transaction(fn (): ?bool => parent::delete());
    }

    /**
     * Shifts that become open again when this cleaner is deleted.
     *
     * @return HasMany<Shift, $this>
     */
    public function upcomingAssignedShifts(): HasMany
    {
        return $this->shifts()
            ->where('status', ShiftStatus::Assigned->value)
            ->where('ends_at', '>', now());
    }

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'assigned_to_all_properties' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** @return Attribute<string, string> */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => static::normalizeEmail($value));
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Properties this cleaner is individually assigned to.
     *
     * @return BelongsToMany<Property, $this>
     */
    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class)->withTimestamps();
    }

    /**
     * Shifts this cleaner took or was assigned to.
     *
     * @return HasMany<Shift, $this>
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class, 'cleaner_id');
    }

    /** @return HasMany<MagicLoginToken, $this> */
    public function magicLoginTokens(): HasMany
    {
        return $this->hasMany(MagicLoginToken::class);
    }

    /**
     * All properties this cleaner may work in.
     *
     * @return Builder<Property>
     */
    public function workableProperties(): Builder
    {
        $query = Property::query()->where('company_id', $this->company_id);

        if (! $this->assigned_to_all_properties) {
            $query->whereHas('assignedCleaners', fn (Builder $q) => $q->whereKey($this->getKey()));
        }

        return $query;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isCompanyAdmin(): bool
    {
        return $this->role === UserRole::CompanyAdmin;
    }

    public function isCleaner(): bool
    {
        return $this->role === UserRole::Cleaner;
    }

    /**
     * Inactive users and users of inactive companies cannot log in.
     */
    public function canLogIn(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->company !== null && $this->company->is_active;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->canLogIn() && $this->role->canAccessAdminPanel();
    }

    public function getFilamentAvatarUrl(): ?string
    {
        if ($this->avatar_path === null) {
            return null;
        }

        return route('avatar.show', ['user' => $this, 'v' => substr(md5($this->avatar_path), 0, 8)]);
    }

    /**
     * Where to send this user after logging in.
     */
    public function homeUrl(): string
    {
        return $this->role->canAccessAdminPanel() ? url('/admin') : route('app.home');
    }
}
