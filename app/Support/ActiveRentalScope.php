<?php

namespace App\Support;

use App\Models\Bank;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\RentalPortfolio;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitLease;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ActiveRentalScope
{
    /** @var Collection<int, int>|null */
    private ?Collection $unitLeaseIds = null;

    /** @var Collection<int, int>|null */
    private ?Collection $unitIds = null;

    /** @var Collection<int, int>|null */
    private ?Collection $propertyIds = null;

    /** @var Collection<int, int>|null */
    private ?Collection $landlordIds = null;

    /** @var Collection<int, int>|null */
    private ?Collection $tenantIds = null;

    /** @var Collection<int, int>|null */
    private ?Collection $bankIds = null;

    public function __construct(
        public readonly ?RentalPortfolio $portfolio,
    ) {}

    public static function forUser(User $user): self
    {
        $portfolio = $user->activeRentalPortfolio;

        if (! $portfolio) {
            return new self(null);
        }

        $allocated = $user->rentalPortfolios()
            ->whereKey($portfolio->id)
            ->exists();

        if (! $allocated) {
            return new self(null);
        }

        return new self($portfolio->loadMissing('propertyManager'));
    }

    public function isEmpty(): bool
    {
        return $this->portfolio === null;
    }

    public function workspace(): ?PropertyManager
    {
        return $this->portfolio?->propertyManager;
    }

    /**
     * @return Collection<int, int>
     */
    public function unitLeaseIds(): Collection
    {
        if ($this->unitLeaseIds !== null) {
            return $this->unitLeaseIds;
        }

        if ($this->isEmpty()) {
            return $this->unitLeaseIds = collect();
        }

        return $this->unitLeaseIds = $this->portfolio->unitLeases()
            ->pluck('unit_leases.id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    /**
     * @return Collection<int, int>
     */
    public function unitIds(): Collection
    {
        return $this->unitIds ??= $this->leaseColumnIds('unit_id');
    }

    /**
     * @return Collection<int, int>
     */
    public function propertyIds(): Collection
    {
        return $this->propertyIds ??= $this->leaseColumnIds('property_id');
    }

    /**
     * @return Collection<int, int>
     */
    public function landlordIds(): Collection
    {
        return $this->landlordIds ??= $this->leaseColumnIds('landlord_id');
    }

    /**
     * @return Collection<int, int>
     */
    public function tenantIds(): Collection
    {
        return $this->tenantIds ??= $this->leaseColumnIds('tenant_id');
    }

    /**
     * @return Collection<int, int>
     */
    public function bankIds(): Collection
    {
        if ($this->bankIds !== null) {
            return $this->bankIds;
        }

        if ($this->isEmpty()) {
            return $this->bankIds = collect();
        }

        $accountIds = $this->portfolio->unitLeases()
            ->whereNotNull('landlord_bank_account_id')
            ->pluck('landlord_bank_account_id');

        if ($accountIds->isEmpty()) {
            return $this->bankIds = collect();
        }

        return $this->bankIds = Bank::query()
            ->whereIn('id', function ($query) use ($accountIds): void {
                $query->select('bank_id')
                    ->from('landlord_bank_accounts')
                    ->whereIn('id', $accountIds);
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    public function unitLeases(): Builder
    {
        $ids = $this->unitLeaseIds();

        return UnitLease::query()->whereIn('id', $ids->isEmpty() ? [0] : $ids->all());
    }

    public function units(): Builder
    {
        $ids = $this->unitIds();

        return Unit::query()->whereIn('id', $ids->isEmpty() ? [0] : $ids->all());
    }

    public function properties(): Builder
    {
        $ids = $this->propertyIds();

        return Property::query()->whereIn('id', $ids->isEmpty() ? [0] : $ids->all());
    }

    public function landlords(): Builder
    {
        $ids = $this->landlordIds();

        return Landlord::query()->whereIn('id', $ids->isEmpty() ? [0] : $ids->all());
    }

    public function tenants(): Builder
    {
        $ids = $this->tenantIds();

        return Tenant::query()->whereIn('id', $ids->isEmpty() ? [0] : $ids->all());
    }

    public function banks(): Builder
    {
        $ids = $this->bankIds();

        return Bank::query()->whereIn('id', $ids->isEmpty() ? [0] : $ids->all());
    }

    public function canAccessUnitLease(int $unitLeaseId): bool
    {
        return $this->unitLeaseIds()->contains($unitLeaseId);
    }

    public function canAccessUnit(int $unitId): bool
    {
        if ($this->unitIds()->contains($unitId)) {
            return true;
        }

        // Allow lease setup on sibling units of a property already in the portfolio.
        if ($this->isEmpty()) {
            return false;
        }

        $propertyId = Unit::query()->whereKey($unitId)->value('property_id');

        return $propertyId !== null && $this->canAccessProperty((int) $propertyId);
    }

    public function canAccessProperty(int $propertyId): bool
    {
        return $this->propertyIds()->contains($propertyId);
    }

    public function canAccessLandlord(int $landlordId): bool
    {
        return $this->landlordIds()->contains($landlordId);
    }

    public function canAccessTenant(int $tenantId): bool
    {
        return $this->tenantIds()->contains($tenantId);
    }

    public function canAccessBank(int $bankId): bool
    {
        return $this->bankIds()->contains($bankId);
    }

    /**
     * Attach a lease to the active portfolio so newly created rental IDs stay visible.
     */
    public function attachUnitLease(UnitLease $lease): void
    {
        if ($this->isEmpty()) {
            return;
        }

        $this->portfolio->unitLeases()->syncWithoutDetaching([$lease->id]);
        $this->forgetCachedIds();
    }

    public function forgetCachedIds(): void
    {
        $this->unitLeaseIds = null;
        $this->unitIds = null;
        $this->propertyIds = null;
        $this->landlordIds = null;
        $this->tenantIds = null;
        $this->bankIds = null;
    }

    /**
     * @return Collection<int, int>
     */
    private function leaseColumnIds(string $column): Collection
    {
        if ($this->isEmpty()) {
            return collect();
        }

        return $this->portfolio->unitLeases()
            ->whereNotNull($column)
            ->pluck($column)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }
}
