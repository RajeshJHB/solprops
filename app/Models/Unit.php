<?php

namespace App\Models;

use App\Enums\LeaseEndReason;
use Carbon\CarbonInterface;
use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(function (Unit $unit): void {
            UnitLease::syncFromUnit($unit);
        });
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'property_id',
        'landlord_id',
        'manager_id',
        'landlord_bank_account_id',
        'tenant_id',
        'unit_custom_id',
        'rental_active',
        'lease_start_date',
        'lease_end_date',
        'month_to_month',
        'month_to_month_start_date',
        'lease_deactivated',
        'lease_deactivated_on',
        'lease_end_reason',
        'unit_name',
        'main_address',
        'unit_address',
        'unit_size',
        'bedrooms',
        'lounge',
        'dining',
        'kitchen',
        'open_plan',
        'bathrooms',
        'parking_covered',
        'parking_open',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rental_active' => 'boolean',
            'month_to_month' => 'boolean',
            'lease_deactivated' => 'boolean',
            'lease_end_reason' => LeaseEndReason::class,
            'lease_start_date' => 'date',
            'lease_end_date' => 'date',
            'month_to_month_start_date' => 'date',
            'lease_deactivated_on' => 'date',
            'lounge' => 'boolean',
            'dining' => 'boolean',
            'kitchen' => 'boolean',
            'open_plan' => 'boolean',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'parking_covered' => 'integer',
            'parking_open' => 'integer',
        ];
    }

    public function propertyManager(): BelongsTo
    {
        return $this->belongsTo(PropertyManager::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(Landlord::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Manager::class);
    }

    public function landlordBankAccount(): BelongsTo
    {
        return $this->belongsTo(LandlordBankAccount::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function leaseDocuments(): HasMany
    {
        return $this->hasMany(UnitLeaseDocument::class)->latest();
    }

    public function leases(): HasMany
    {
        return $this->hasMany(UnitLease::class);
    }

    public function currentLease(): ?UnitLease
    {
        if (! filled($this->unit_custom_id)) {
            return null;
        }

        return $this->leases()
            ->where('rental_id', $this->unit_custom_id)
            ->first();
    }

    public static function isLeaseActive(
        bool $monthToMonth,
        mixed $leaseStartDate,
        mixed $leaseEndDate,
        ?CarbonInterface $today = null,
        bool $leaseDeactivated = false,
        mixed $monthToMonthStartDate = null,
    ): bool {
        return self::leaseStatus(
            $monthToMonth,
            $leaseStartDate,
            $leaseEndDate,
            $today,
            $leaseDeactivated,
            $monthToMonthStartDate,
        ) === 'active';
    }

    /**
     * @return 'active'|'expired'|'inactive'
     */
    public static function leaseStatus(
        bool $monthToMonth,
        mixed $leaseStartDate,
        mixed $leaseEndDate,
        ?CarbonInterface $today = null,
        bool $leaseDeactivated = false,
        mixed $monthToMonthStartDate = null,
    ): string {
        if ($leaseDeactivated) {
            return 'inactive';
        }

        // Month-to-month governs the current tenancy when selected (may follow a fixed term).
        if ($monthToMonth) {
            if (! $monthToMonthStartDate) {
                return 'inactive';
            }

            // Future starts stay Active so billing and Active filters include them.
            return 'active';
        }

        if (! $leaseStartDate || ! $leaseEndDate) {
            return 'inactive';
        }

        $today ??= Carbon::today();
        $start = Carbon::parse($leaseStartDate)->startOfDay();
        $end = Carbon::parse($leaseEndDate)->startOfDay();

        // Future-dated leases are Active for billing visibility.
        if ($today->lt($start)) {
            return 'active';
        }

        if ($today->gt($end)) {
            return 'expired';
        }

        return 'active';
    }

    public function currentLeaseStatus(?CarbonInterface $today = null): string
    {
        return static::leaseStatus(
            (bool) $this->month_to_month,
            $this->lease_start_date,
            $this->lease_end_date,
            $today,
            (bool) $this->lease_deactivated,
            $this->month_to_month_start_date,
        );
    }

    public function leaseStatusLabel(?CarbonInterface $today = null): string
    {
        return match ($this->currentLeaseStatus($today)) {
            'active' => 'Active',
            'expired' => 'Expired',
            default => 'Inactive',
        };
    }

    public function syncRentalActiveFromLease(?CarbonInterface $today = null): void
    {
        $this->rental_active = static::isLeaseActive(
            (bool) $this->month_to_month,
            $this->lease_start_date,
            $this->lease_end_date,
            $today,
            (bool) $this->lease_deactivated,
            $this->month_to_month_start_date,
        );
    }

    public function isLeaseLocked(): bool
    {
        return $this->currentLeaseStatus() === 'active';
    }

    public function canStartOrRenewLease(): bool
    {
        return ! $this->isLeaseLocked();
    }

    public function deletingWouldRemoveProperty(): bool
    {
        return false;
    }

    public function buildingNickName(): string
    {
        return $this->property?->building_nick_name ?: 'None';
    }

    public function buildingName(): string
    {
        return $this->property?->building_name ?: 'None';
    }

    public static function subAddressIsTaken(
        int $workspaceId,
        string $subAddress,
        ?int $buildingId,
        ?string $mainAddress,
        ?int $ignoreUnitId = null,
    ): bool {
        $query = static::query()
            ->where('property_manager_id', $workspaceId)
            ->where('unit_address', $subAddress);

        if ($ignoreUnitId) {
            $query->whereKeyNot($ignoreUnitId);
        }

        if ($buildingId) {
            $query->where('property_id', $buildingId);
        } else {
            $query->whereNull('property_id');

            if (filled($mainAddress)) {
                $query->where('main_address', $mainAddress);
            }
        }

        return $query->exists();
    }

    public function isBlankLease(): bool
    {
        return ! $this->isLeaseLocked()
            && ! $this->tenant_id
            && ! $this->lease_start_date
            && ! $this->lease_end_date
            && ! $this->month_to_month
            && ! $this->lease_deactivated;
    }

    public function startNewLease(): void
    {
        $this->loadMissing('leaseDocuments');
        $this->deleteLeaseDocuments();

        $this->forceFill([
            'tenant_id' => null,
            'landlord_bank_account_id' => null,
            'lease_start_date' => null,
            'lease_end_date' => null,
            'month_to_month' => false,
            'month_to_month_start_date' => null,
            'lease_deactivated' => false,
            'lease_deactivated_on' => null,
            'lease_end_reason' => null,
            'rental_active' => false,
        ])->save();
    }

    public function deactivateLease(string $deactivatedOn, LeaseEndReason $reason): void
    {
        $this->forceFill([
            'lease_deactivated' => true,
            'lease_deactivated_on' => $deactivatedOn,
            'lease_end_reason' => $reason,
            'rental_active' => false,
        ])->save();
    }

    public static function resolveLeaseEndReason(
        bool $monthToMonth,
        ?string $deactivatedOn,
        mixed $leaseEndDate,
    ): ?LeaseEndReason {
        if (! filled($deactivatedOn)) {
            return null;
        }

        if ($monthToMonth) {
            return LeaseEndReason::MonthToMonthEnded;
        }

        if (! $leaseEndDate) {
            return LeaseEndReason::LeaseEnded;
        }

        $end = Carbon::parse($leaseEndDate)->toDateString();

        if ($deactivatedOn < $end) {
            return LeaseEndReason::PrematureCancellation;
        }

        return LeaseEndReason::LeaseEnded;
    }

    public function deleteLeaseDocuments(): void
    {
        foreach ($this->leaseDocuments as $document) {
            $document->deleteFile();
            $document->delete();
        }
    }

    public function rentalIdLabel(): string
    {
        if (! filled($this->unit_custom_id)) {
            return 'Not set yet';
        }

        return 'Lease ID '.$this->unit_custom_id;
    }

    /**
     * Label for property-details lists: warn when an Active lease has no lease ID.
     */
    public function rentalIdDisplayLabel(?CarbonInterface $today = null): string
    {
        if (filled($this->unit_custom_id)) {
            return $this->rentalIdLabel();
        }

        if ($this->currentLeaseStatus($today) === 'active') {
            return 'Lease ID not set';
        }

        return '—';
    }

    public function displayName(): string
    {
        if (filled($this->unit_name)) {
            return $this->unit_name;
        }

        if (filled($this->unit_address)) {
            return $this->unit_address;
        }

        return 'Unnamed unit';
    }

    public static function isSequentialRentalId(?string $rentalId): bool
    {
        return filled($rentalId) && ctype_digit($rentalId);
    }

    public static function nextRentalIdNumber(int $propertyManagerId): int
    {
        $portfolio = PropertyManager::query()->findOrFail($propertyManagerId);

        return $portfolio->claimNextRentalId();
    }

    /**
     * Sequential lease IDs are assigned when a lease becomes active and kept
     * after deactivation so inactive IDs remain available for billing.
     * Saving a lease can keep the current number or issue a new one.
     */
    public static function resolveRentalId(
        int $propertyManagerId,
        bool $rentalActive,
        bool $leaseDeactivated,
        ?string $existingRentalId = null,
    ): ?string {
        if ($leaseDeactivated) {
            return self::isSequentialRentalId($existingRentalId) ? $existingRentalId : null;
        }

        if (self::isSequentialRentalId($existingRentalId)) {
            return $existingRentalId;
        }

        if (! $rentalActive) {
            return null;
        }

        return (string) static::nextRentalIdNumber($propertyManagerId);
    }
}
