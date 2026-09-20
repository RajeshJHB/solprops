<?php

namespace App\Models;

use App\Enums\LicenceTier;
use Database\Factories\PropertyManagerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PropertyManager extends Model
{
    /** @use HasFactory<PropertyManagerFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'display_name',
        'nickname',
        'licence_tier',
        'max_properties',
        'rental_id_sequence',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'licence_tier' => LicenceTier::class,
            'max_properties' => 'integer',
            'rental_id_sequence' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activeUsers(): HasMany
    {
        return $this->hasMany(User::class, 'active_property_manager_id');
    }

    public function banks(): HasMany
    {
        return $this->hasMany(Bank::class);
    }

    public function managers(): HasMany
    {
        return $this->hasMany(Manager::class);
    }

    public function landlords(): HasMany
    {
        return $this->hasMany(Landlord::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function unitLeases(): HasMany
    {
        return $this->hasMany(UnitLease::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function journalTypes(): HasMany
    {
        return $this->hasMany(JournalType::class);
    }

    public function utilityProfiles(): HasMany
    {
        return $this->hasMany(UtilityProfile::class)->orderBy('name');
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function rentalPortfolios(): HasMany
    {
        return $this->hasMany(RentalPortfolio::class);
    }

    public function isUnlimited(): bool
    {
        return $this->max_properties === null;
    }

    public function activeRentalCount(): int
    {
        return $this->unitLeases()
            ->where('rental_active', true)
            ->where('lease_deactivated', false)
            ->where('property_deleted', false)
            ->count();
    }

    public function canAddActiveRental(?int $currentActiveCount = null): bool
    {
        if ($this->isUnlimited()) {
            return true;
        }

        $currentActiveCount ??= $this->activeRentalCount();

        return $currentActiveCount < (int) $this->max_properties;
    }

    public function canAddProperty(int $currentPropertyCount): bool
    {
        return true;
    }

    public function applyLicence(LicenceTier $tier): void
    {
        $this->licence_tier = $tier;
        $this->max_properties = $tier->maxActiveRentals();
        $this->save();

        $userIds = $this->activeUsers()->pluck('id');

        if ($this->user_id) {
            $userIds->push($this->user_id);
        }

        if ($userIds->isNotEmpty()) {
            User::query()
                ->whereIn('id', $userIds->unique()->all())
                ->update(['max_active_lease_ids' => $this->max_properties]);
        }
    }

    public function applyActiveLeaseLimit(?int $maxActiveLeaseIds): void
    {
        $this->max_properties = $maxActiveLeaseIds;

        if ($maxActiveLeaseIds === null) {
            $this->licence_tier = LicenceTier::Unlimited;
        } else {
            $matched = LicenceTier::tryFrom((string) $maxActiveLeaseIds);

            if ($matched !== null) {
                $this->licence_tier = $matched;
            }
        }

        $this->save();
    }

    public function licenceLabel(): string
    {
        if ($this->isUnlimited()) {
            return 'Unlimited';
        }

        $max = (int) ($this->max_properties ?? 1);

        return $max === 1
            ? '1 active lease ID'
            : $max.' active lease IDs';
    }

    public function claimNextRentalId(): int
    {
        return (int) $this->newQuery()->getConnection()->transaction(function (): int {
            /** @var self $portfolio */
            $portfolio = static::query()
                ->whereKey($this->id)
                ->lockForUpdate()
                ->firstOrFail();

            do {
                $portfolio->rental_id_sequence = ((int) $portfolio->rental_id_sequence) + 1;
                $candidate = (string) $portfolio->rental_id_sequence;
            } while (
                Unit::query()
                    ->where('property_manager_id', $portfolio->id)
                    ->where('unit_custom_id', $candidate)
                    ->exists()
                || UnitLease::query()
                    ->where('property_manager_id', $portfolio->id)
                    ->where('rental_id', $candidate)
                    ->exists()
            );

            $portfolio->save();
            $this->rental_id_sequence = $portfolio->rental_id_sequence;

            return $portfolio->rental_id_sequence;
        });
    }

    public function isOrphaned(): bool
    {
        return $this->activeUsers()->doesntExist();
    }
}
