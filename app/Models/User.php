<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'organisation_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Bootstrap the model with sensible defaults.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user) {
            // Nobody may register themselves as anything other than a customer,
            // regardless of what was mass assigned.
            if (! $user->role instanceof UserRole) {
                $user->role = UserRole::Customer;
            }

            $user->status ??= 'active';
            $user->email = Str::lower(trim((string) $user->email));
        });

        static::updating(function (User $user) {
            if ($user->isDirty('email')) {
                $user->email = Str::lower(trim((string) $user->email));
            }
        });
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
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * The organisation an organiser or customer belongs to.
     *
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * Bookings the customer has made.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * First word of the display name.
     */
    protected function firstName(): Attribute
    {
        return Attribute::get(fn () => Str::before(trim($this->name), ' '));
    }

    /**
     * Two letter avatar initials.
     */
    protected function initials(): Attribute
    {
        return Attribute::get(function () {
            $name = trim($this->name);

            if ($name === '') {
                return '?';
            }

            $words = preg_split('/\s+/', $name);

            if (count($words) === 1) {
                return Str::upper(Str::substr($words[0], 0, 2));
            }

            return Str::upper(Str::substr($words[0], 0, 1).Str::substr(end($words), 0, 1));
        });
    }

    /**
     * Palette index (0-5) for the avatar colour, derived from the name.
     */
    protected function avatarColour(): Attribute
    {
        return Attribute::get(fn () => crc32($this->name) % 6);
    }

    /* ---------------------------------------------------------------------
     | Role helpers
     | ------------------------------------------------------------------ */

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isOrganiser(): bool
    {
        return $this->role === UserRole::Organiser;
    }

    public function isCustomer(): bool
    {
        return $this->role === UserRole::Customer;
    }

    public function isAdministrator(): bool
    {
        return $this->role->isAdministrator();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /* ---------------------------------------------------------------------
     | Scopes
     | ------------------------------------------------------------------ */

    /**
     * @param  Builder<User>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'active');
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeOrganisers(Builder $query): void
    {
        $query->where('role', UserRole::Organiser);
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeCustomers(Builder $query): void
    {
        $query->where('role', UserRole::Customer);
    }

    /**
     * The staff accounts the signed in administrator is allowed to manage.
     *
     * A super admin manages every admin and organiser. A regular admin can
     * only manage accounts inside their own organisation and may never touch
     * a super admin.
     *
     * @param  Builder<User>  $query
     */
    public function scopeManageableBy(Builder $query, User $actor): void
    {
        if (! $actor->isAdministrator()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('role', array_map(fn (UserRole $role) => $role->value, UserRole::manageableByAdmin()));

        if (! $actor->isSuperAdmin()) {
            $query->where('organisation_id', $actor->organisation_id);
        }
    }

    /**
     * Whether the given administrator may view, edit, deactivate or delete this account.
     */
    public function isManageableBy(User $actor): bool
    {
        if (! $actor->isAdministrator()) {
            return false;
        }

        return self::manageableBy($actor)->whereKey($this->getKey())->exists();
    }

    /**
     * Whether the signed in user lands on the given area of the application.
     */
    public function belongsToArea(string $area): bool
    {
        return match ($area) {
            'admin' => $this->isAdministrator(),
            'organiser' => $this->isOrganiser(),
            'customer' => $this->isCustomer(),
            default => false,
        };
    }
}
