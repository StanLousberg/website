<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'first_name', 'last_name', 'username', 'email', 'password', 'locale', 'avatar'])]
#[Hidden(['password', 'pending_email_token', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = ['full_name', 'display_name'];

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if (blank($user->first_name) && filled($user->name)) {
                $nameParts = preg_split('/\s+/', trim((string) $user->name), 2, PREG_SPLIT_NO_EMPTY) ?: [];

                $user->first_name = $nameParts[0] ?? null;
                $user->last_name = $nameParts[1] ?? null;
            }

            $user->first_name = trim((string) $user->first_name);
            $user->last_name = filled($user->last_name) ? trim((string) $user->last_name) : null;

            if (blank($user->username) && filled($user->email)) {
                $user->username = Str::slug(Str::before((string) $user->email, '@'));
            }

            $user->username = Str::lower(trim((string) $user->username));
            $user->name = $user->full_name;
        });
    }

    public function sendEmailVerificationNotification(): void
    {
        dispatch(function (): void {
            $this->notify(new VerifyEmail);
        })->afterResponse();
    }

    public function preferredLocale(): string
    {
        return $this->locale ?? config('app.locale');
    }

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->last_name])));
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->full_name !== '' ? $this->full_name : $this->username;
    }

    public function suspendedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'suspended_by_id');
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null
            && ($this->suspended_until === null || $this->suspended_until->isFuture());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'pending_email_requested_at' => 'datetime',
            'pending_email_expires_at' => 'datetime',
            'password' => 'hashed',
            'suspended_at' => 'datetime',
            'suspended_until' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
