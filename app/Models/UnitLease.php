<?php

namespace App\Models;

use App\Enums\LeaseEndReason;
use Carbon\CarbonInterface;
use Database\Factories\UnitLeaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class UnitLease extends Model
{
    /** @use HasFactory<UnitLeaseFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'property_id',
        'unit_id',
        'rental_id',
        'landlord_id',
        'landlord_bank_account_id',
        'tenant_id',
        'rental_active',
        'lease_start_date',
        'lease_end_date',
        'month_to_month',
        'month_to_month_start_date',
        'lease_deactivated',
        'lease_deactivated_on',
        'lease_end_reason',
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

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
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

    public function rentalPortfolios(): BelongsToMany
    {
        return $this->belongsToMany(RentalPortfolio::class)
            ->withTimestamps();
    }

    public static function syncFromUnit(Unit $unit): void
    {
        if (! filled($unit->unit_custom_id) || ! filled($unit->landlord_id)) {
            return;
        }

        static::query()->updateOrCreate(
            [
                'property_manager_id' => $unit->property_manager_id,
                'rental_id' => $unit->unit_custom_id,
            ],
            [
                'property_id' => $unit->property_id,
                'unit_id' => $unit->id,
                'landlord_id' => $unit->landlord_id,
                'landlord_bank_account_id' => $unit->landlord_bank_account_id,
                'tenant_id' => $unit->tenant_id,
                'rental_active' => (bool) $unit->rental_active,
                'lease_start_date' => $unit->lease_start_date,
                'lease_end_date' => $unit->lease_end_date,
                'month_to_month' => (bool) $unit->month_to_month,
                'month_to_month_start_date' => $unit->month_to_month_start_date,
                'lease_deactivated' => (bool) $unit->lease_deactivated,
                'lease_deactivated_on' => $unit->lease_deactivated_on,
                'lease_end_reason' => $unit->lease_end_reason,
            ],
        );
    }

    public function currentLeaseStatus(?CarbonInterface $today = null): string
    {
        return Unit::leaseStatus(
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
            'upcoming' => 'Upcoming',
            default => 'Inactive',
        };
    }

    public function rentalIdLabel(): string
    {
        return 'Rental ID '.$this->rental_id;
    }

    public function unitDisplayName(): string
    {
        return $this->unit?->displayName() ?: 'Unit removed';
    }

    public function unitAddress(): ?string
    {
        return $this->unit?->unit_address;
    }
}
