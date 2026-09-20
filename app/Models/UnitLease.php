<?php

namespace App\Models;

use App\Enums\JournalKind;
use App\Enums\LeaseEndReason;
use Carbon\CarbonInterface;
use Database\Factories\UnitLeaseFactory;
use Illuminate\Database\Eloquent\Builder;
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
        'manager_id',
        'landlord_bank_account_id',
        'tenant_id',
        'for_business',
        'business_name',
        'utility_profile_id',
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
            'for_business' => 'boolean',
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

    public function utilityProfile(): BelongsTo
    {
        return $this->belongsTo(UtilityProfile::class);
    }

    public function assignUtilityProfile(?int $profileId): void
    {
        static::query()
            ->where('property_manager_id', $this->property_manager_id)
            ->where('rental_id', $this->rental_id)
            ->update(['utility_profile_id' => $profileId]);

        $this->utility_profile_id = $profileId;
        $this->unsetRelation('utilityProfile');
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

    public function defaultLines(): HasMany
    {
        return $this->hasMany(UnitLeaseDefaultLine::class)->orderBy('sort_order')->orderBy('id');
    }

    public function noteLines(): HasMany
    {
        return $this->hasMany(UnitLeaseNoteLine::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  iterable<int, mixed>  $lines
     */
    public function syncDefaultLines(iterable $lines): void
    {
        $this->defaultLines()->delete();

        foreach (collect($lines)->values() as $index => $line) {
            if (! is_array($line)) {
                continue;
            }

            $kind = JournalKind::tryFrom((string) ($line['kind'] ?? ''));

            if (! in_array($kind, [JournalKind::Debit, JournalKind::Credit], true)) {
                continue;
            }

            if (! filled($line['journal_type_id'] ?? null) || ! filled($line['amount'] ?? null)) {
                continue;
            }

            $this->defaultLines()->create([
                'kind' => $kind,
                'journal_type_id' => (int) $line['journal_type_id'],
                'amount' => $line['amount'],
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * @param  iterable<int, mixed>  $lines
     */
    public function syncNoteLines(iterable $lines): void
    {
        $this->noteLines()->delete();

        foreach (collect($lines)->values() as $index => $line) {
            if (! is_array($line)) {
                continue;
            }

            if (! filled($line['noted_on'] ?? null) || ! filled($line['amount'] ?? null)) {
                continue;
            }

            $this->noteLines()->create([
                'noted_on' => $line['noted_on'],
                'amount' => $line['amount'],
                'note' => filled($line['note'] ?? null) ? $line['note'] : null,
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * @return list<array{kind: string, journal_type_id: int, amount: string}>
     */
    public function invoiceJournalDefaults(): array
    {
        $this->loadMissing('defaultLines');

        return $this->defaultLines
            ->map(fn (UnitLeaseDefaultLine $line): array => [
                'kind' => $line->kind->value,
                'journal_type_id' => $line->journal_type_id,
                'amount' => $line->amount,
            ])
            ->values()
            ->all();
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

        $existing = static::query()
            ->where('property_manager_id', $unit->property_manager_id)
            ->where('rental_id', $unit->unit_custom_id)
            ->first();

        if ($existing?->property_deleted) {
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
                'manager_id' => $unit->manager_id,
                'landlord_bank_account_id' => $unit->landlord_bank_account_id,
                'tenant_id' => $unit->tenant_id,
                'for_business' => (bool) $unit->for_business,
                'business_name' => $unit->business_name,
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
     * Keep the lease ID for billing history and mark it Deleted so it cannot be reused.
     */
    public function markDeleted(?Property $property, ?Unit $unit, bool $detachProperty = false): void
    {
        if ($this->property_deleted) {
            if ($detachProperty && $this->property_id !== null) {
                $this->forceFill([
                    'property_id' => null,
                    'unit_id' => null,
                ])->save();
            }

            return;
        }

        $attributes = [
            'archived_property_nick_name' => $property?->building_nick_name ?? 'None',
            'archived_property_name' => $property?->building_name ?? 'None',
            'archived_unit_name' => $unit?->displayName(),
            'archived_unit_address' => $unit?->unit_address,
            'property_deleted' => true,
            'rental_active' => false,
        ];

        if ($detachProperty) {
            $attributes['unit_id'] = null;
            $attributes['property_id'] = null;
        }

        $this->forceFill($attributes)->save();
    }

    /**
     * @param  Builder<UnitLease>  $query
     * @return Builder<UnitLease>
     */
    public function scopeDeletedOnExistingProperty(Builder $query): Builder
    {
        return $query->where('property_deleted', true)->whereNotNull('property_id');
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
            'deleted_prop' => 'Deleted',
            default => 'Inactive',
        };
    }

    public function rentalIdLabel(): string
    {
        return 'Lease ID '.$this->rental_id;
    }

    public function occupantLabel(): string
    {
        $addressee = $this->invoiceAddressee();

        if (filled($addressee['person_name'])) {
            return $addressee['name'].' · '.$addressee['person_name'];
        }

        return $addressee['name'];
    }

    /**
     * @return array{name: string, person_name: string|null}
     */
    public function invoiceAddressee(): array
    {
        $tenant = $this->tenant;
        $tenantName = $tenant?->displayName() ?: 'Vacant';
        $hasBusinessName = $this->for_business && filled($this->business_name);
        $tenantIsBusiness = $tenant?->isCompany() ?? false;

        if ($hasBusinessName && ! $tenantIsBusiness) {
            return [
                'name' => $this->business_name,
                'person_name' => $tenantName === 'Vacant' ? null : $tenantName,
            ];
        }

        if ($hasBusinessName) {
            return [
                'name' => $this->business_name,
                'person_name' => null,
            ];
        }

        return [
            'name' => $tenantName,
            'person_name' => null,
        ];
    }

    public function invoiceLeaseOptionLabel(): string
    {
        $parts = [];
        $unitName = $this->unit?->unit_name ?: $this->archived_unit_name;

        if (filled($unitName)) {
            $parts[] = $unitName;
        }

        $billingRef = $this->unitAddress();

        if (filled($billingRef) && $billingRef !== $unitName) {
            $parts[] = $billingRef;
        }

        $propertyName = $this->propertyNickName();

        if ($propertyName !== '—' && $propertyName !== $unitName && $propertyName !== $billingRef) {
            $parts[] = $propertyName;
        }

        $parts[] = $this->occupantLabel();
        $parts[] = $this->rentalIdLabel();

        return implode(' · ', $parts);
    }

    public function isCurrentOnUnit(): bool
    {
        $this->loadMissing('unit');

        return $this->unit !== null
            && filled($this->unit->unit_custom_id)
            && (string) $this->unit->unit_custom_id === (string) $this->rental_id;
    }

    public function canStartNewLeaseOnUnit(): bool
    {
        if (! $this->property_deleted) {
            return false;
        }

        $this->loadMissing('unit');

        return $this->unit !== null
            && $this->unit->canStartOrRenewLease()
            && $this->existingActiveLeaseForIdentity() === null;
    }

    public function identityPropertyName(): string
    {
        $this->loadMissing('unit');

        if (filled($this->unit?->unit_name)) {
            return (string) $this->unit->unit_name;
        }

        return (string) ($this->archived_unit_name ?: '');
    }

    public function identityBuildingNickName(): string
    {
        $this->loadMissing('property');

        if (filled($this->property?->building_nick_name)) {
            return (string) $this->property->building_nick_name;
        }

        return (string) ($this->archived_property_nick_name ?: '');
    }

    public function existingActiveLeaseForIdentity(): ?self
    {
        return static::activeForPropertyIdentity(
            (int) $this->property_manager_id,
            $this->identityPropertyName(),
            $this->identityBuildingNickName(),
            $this->id,
        );
    }

    /**
     * The live active lease for this property name + building nick name, if any.
     */
    public static function activeForPropertyIdentity(
        int $workspaceId,
        string $propertyName,
        string $buildingNickName,
        ?int $exceptLeaseId = null,
    ): ?self {
        if ($propertyName === '' || $buildingNickName === '' || $buildingNickName === '—' || $buildingNickName === 'None') {
            return null;
        }

        $units = Unit::query()
            ->where('property_manager_id', $workspaceId)
            ->where('unit_name', $propertyName)
            ->whereHas('property', function ($query) use ($buildingNickName): void {
                $query->where('building_nick_name', $buildingNickName);
            })
            ->with('property')
            ->orderBy('id')
            ->get();

        foreach ($units as $unit) {
            if ($unit->currentLeaseStatus() !== 'active') {
                continue;
            }

            $current = $unit->currentLease();

            if ($current === null) {
                continue;
            }

            if ($exceptLeaseId !== null && (int) $current->id === $exceptLeaseId) {
                continue;
            }

            $current->setRelation('unit', $unit);

            return $current;
        }

        return null;
    }

    public function overlayOnto(Unit $unit): Unit
    {
        $unit->forceFill([
            'landlord_id' => $this->landlord_id,
            'manager_id' => $this->manager_id,
            'landlord_bank_account_id' => $this->landlord_bank_account_id,
            'tenant_id' => $this->tenant_id,
            'for_business' => $this->for_business,
            'business_name' => $this->business_name,
            'unit_custom_id' => $this->rental_id,
            'rental_active' => $this->rental_active,
            'lease_start_date' => $this->lease_start_date,
            'lease_end_date' => $this->lease_end_date,
            'month_to_month' => $this->month_to_month,
            'month_to_month_start_date' => $this->month_to_month_start_date,
            'lease_deactivated' => $this->lease_deactivated,
            'lease_deactivated_on' => $this->lease_deactivated_on,
            'lease_end_reason' => $this->lease_end_reason,
        ]);

        return $unit;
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

    public function depositRef(): string
    {
        $billingRef = $this->unitAddress();

        if (filled($billingRef)) {
            return $billingRef;
        }

        if ($this->propertyNickName() !== '—') {
            return $this->propertyNickName();
        }

        return $this->rentalIdLabel();
    }
}
