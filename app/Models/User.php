<?php

namespace App\Models;

use App\Enums\AppRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'active_property_manager_id',
        'active_rental_portfolio_id',
        'max_active_lease_ids',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'max_active_lease_ids' => 'integer',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    public function propertyManager(): BelongsTo
    {
        return $this->belongsTo(PropertyManager::class, 'active_property_manager_id');
    }

    public function activeRentalPortfolio(): BelongsTo
    {
        return $this->belongsTo(RentalPortfolio::class, 'active_rental_portfolio_id');
    }

    public function rentalPortfolios(): BelongsToMany
    {
        return $this->belongsToMany(RentalPortfolio::class)
            ->withPivot(['assigned_by', 'assigned_at'])
            ->withTimestamps();
    }

    /**
     * Property manager workspace for the user's active rental portfolio,
     * used when creating or validating scoped masters (banks, landlords, etc.).
     */
    public function activeWorkspaceId(): ?int
    {
        $fromRentalPortfolio = $this->activeRentalPortfolio?->property_manager_id;

        if ($fromRentalPortfolio) {
            return (int) $fromRentalPortfolio;
        }

        return $this->active_property_manager_id
            ? (int) $this->active_property_manager_id
            : null;
    }

    public function hasRole(int $roleNumber): bool
    {
        return $this->roles()->where('number', $roleNumber)->exists();
    }

    public function isRoleManager(): bool
    {
        return $this->hasRole(AppRole::RoleManager->value);
    }

    public function isPropertyManager(): bool
    {
        return $this->hasRole(AppRole::PropertyManager->value);
    }

    public function canConfigureUtilityTypes(): bool
    {
        return $this->isRoleManager() || $this->isPropertyManager();
    }

    public function isLandlord(): bool
    {
        return $this->hasRole(AppRole::Landlord->value);
    }

    public function isTenant(): bool
    {
        return $this->hasRole(AppRole::Tenant->value);
    }

    public function isUnlimited(): bool
    {
        return ! array_key_exists('max_active_lease_ids', $this->attributes)
            || $this->attributes['max_active_lease_ids'] === null;
    }

    public function applyActiveLeaseLimit(?int $maxActiveLeaseIds): void
    {
        $this->forceFill([
            'max_active_lease_ids' => $maxActiveLeaseIds,
        ])->save();
    }

    public function licenceLabel(): string
    {
        if ($this->isUnlimited()) {
            return 'Unlimited';
        }

        $max = (int) ($this->max_active_lease_ids ?? 1);

        return $max === 1
            ? '1 active lease ID'
            : $max.' active lease IDs';
    }

    public function canAddActiveRental(?PropertyManager $workspace = null): bool
    {
        if ($this->isUnlimited()) {
            return true;
        }

        $workspace ??= $this->propertyManager;
        $current = $workspace?->activeRentalCount() ?? 0;

        return $current < (int) ($this->max_active_lease_ids ?? 1);
    }

    public function isFirstUser(): bool
    {
        return $this->id === User::min('id');
    }

    /**
     * Ensure the configured admin (or at least one verified user) has Role Manager.
     */
    public static function ensureRoleManagerExists(): void
    {
        $roleManager = Role::where('number', AppRole::RoleManager->value)->first();

        if (! $roleManager) {
            return;
        }

        $adminEmail = config('admin.email');

        if (filled($adminEmail)) {
            $admin = User::query()
                ->where('email', $adminEmail)
                ->whereNotNull('email_verified_at')
                ->first();

            if ($admin && ! $admin->isRoleManager()) {
                $admin->roles()->syncWithoutDetaching([$roleManager->id]);
            }

            if ($admin) {
                return;
            }
        }

        $verifiedUsers = User::whereNotNull('email_verified_at')->get();

        if ($verifiedUsers->count() === 1) {
            $user = $verifiedUsers->first();
            if ($user && ! $user->isRoleManager()) {
                $user->roles()->syncWithoutDetaching([$roleManager->id]);
            }

            return;
        }

        $roleManagers = User::whereHas('roles', function ($query) use ($roleManager) {
            $query->where('roles.id', $roleManager->id);
        })->whereNotNull('email_verified_at')->get();

        if ($roleManagers->isEmpty() && $verifiedUsers->isNotEmpty()) {
            $oldestUser = $verifiedUsers->sortBy('id')->first();
            if ($oldestUser) {
                $oldestUser->roles()->syncWithoutDetaching([$roleManager->id]);
            }
        }
    }
}
