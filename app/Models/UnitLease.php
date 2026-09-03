<?php

namespace App\Models;

use App\Enums\LeaseEndReason;
use Carbon\CarbonInterface;
use Database\Factories\UnitLeaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'property_deleted',
        'archived_property_nick_name',
        'archived_property_name',
        'archived_unit_name',
        'archived_unit_address',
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
            'property_deleted' => 'boolean',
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

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public static function syncFromUnit(Unit $unit): void
    {
        if (! filled($unit->unit_custom_id)) {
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

    /**
     * @return 'active'|'expired'|'inactive'|'deleted_prop'
     */
    public function currentLeaseStatus(?CarbonInterface $today = null): string
    {
        if ($this->property_deleted) {
            return 'deleted_prop';
        }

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
            'deleted_prop' => 'Deleted Prop',
            default => 'Inactive',
        };
    }

    public function rentalIdLabel(): string
    {
        return 'Rental ID '.$this->rental_id;
    }

    public function propertyNickName(): string
    {
        return $this->property?->building_nick_name
            ?: $this->archived_property_nick_name
            ?: '—';
    }

    public function propertyBuildingName(): string
    {
        return $this->property?->building_name
            ?: $this->archived_property_name
            ?: '';
    }

    public function unitDisplayName(): string
    {
        if ($this->unit) {
            return $this->unit->displayName();
        }

        if (filled($this->archived_unit_name)) {
            return $this->archived_unit_name;
        }

        return $this->propertyNickName() !== '—'
            ? $this->propertyNickName()
            : 'Building setup';
    }

    public function unitAddress(): ?string
    {
        return $this->unit?->unit_address ?: $this->archived_unit_address;
    }
}
