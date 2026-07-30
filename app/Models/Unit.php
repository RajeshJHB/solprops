<?php

namespace App\Models;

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

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'property_id',
        'landlord_id',
        'landlord_bank_account_id',
        'tenant_id',
        'unit_custom_id',
        'rental_active',
        'lease_start_date',
        'lease_end_date',
        'month_to_month',
        'lease_deactivated',
        'lease_deactivated_on',
        'unit_name',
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
            'lease_start_date' => 'date',
            'lease_end_date' => 'date',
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

    public static function isLeaseActive(
        bool $monthToMonth,
        mixed $leaseStartDate,
        mixed $leaseEndDate,
        ?CarbonInterface $today = null,
        bool $leaseDeactivated = false,
    ): bool {
        return self::leaseStatus(
            $monthToMonth,
            $leaseStartDate,
            $leaseEndDate,
            $today,
            $leaseDeactivated,
        ) === 'active';
    }

    /**
     * @return 'active'|'expired'|'upcoming'|'inactive'
     */
    public static function leaseStatus(
        bool $monthToMonth,
        mixed $leaseStartDate,
        mixed $leaseEndDate,
        ?CarbonInterface $today = null,
        bool $leaseDeactivated = false,
    ): string {
        if ($leaseDeactivated) {
            return 'inactive';
        }

        if ($monthToMonth) {
            return 'active';
        }

        if (! $leaseStartDate || ! $leaseEndDate) {
            return 'inactive';
        }

        $today ??= Carbon::today();
        $start = Carbon::parse($leaseStartDate)->startOfDay();
        $end = Carbon::parse($leaseEndDate)->startOfDay();

        if ($today->lt($start)) {
            return 'upcoming';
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
        );
    }

    public function leaseStatusLabel(?CarbonInterface $today = null): string
    {
        return match ($this->currentLeaseStatus($today)) {
            'active' => 'Active',
            'expired' => 'Expired',
            'upcoming' => 'Upcoming',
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
        );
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

        return 'Rental ID '.$this->unit_custom_id;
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

    public static function nextRentalIdNumber(int $propertyManagerId): int
    {
        $portfolio = PropertyManager::query()->findOrFail($propertyManagerId);

        return $portfolio->claimNextRentalId();
    }

    /**
     * Sequential rental IDs are assigned when a lease becomes active, kept until
     * deactivation, and replaced with a new number on reactivation.
     */
    public static function resolveRentalId(
        int $propertyManagerId,
        bool $rentalActive,
        bool $leaseDeactivated,
        ?string $existingRentalId = null,
    ): ?string {
        if ($leaseDeactivated) {
            return null;
        }

        if (filled($existingRentalId)) {
            return $existingRentalId;
        }

        if (! $rentalActive) {
            return null;
        }

        return (string) static::nextRentalIdNumber($propertyManagerId);
    }
}
