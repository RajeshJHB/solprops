<?php

namespace App\Models;

use App\Enums\JournalKind;
use App\Support\InvoiceTax;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'unit_lease_id',
        'created_by',
        'number',
        'invoice_date',
        'invoice_month',
        'due_date',
        'period_start',
        'period_end',
        'amount',
        'opening_balance',
        'deposit_required',
        'deposit_paid',
        'calculated_util',
        'charged_util',
        'description',
        'rental_id',
        'tenant_name',
        'landlord_name',
        'property_name',
        'unit_name',
        'header_snapshot',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'opening_balance' => 0,
        'deposit_required' => 0,
        'deposit_paid' => 0,
        'calculated_util' => 0,
        'charged_util' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'invoice_date' => 'date',
            'invoice_month' => 'date',
            'due_date' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
            'amount' => 'decimal:2',
            'opening_balance' => 'decimal:2',
            'deposit_required' => 'decimal:2',
            'deposit_paid' => 'decimal:2',
            'calculated_util' => 'decimal:2',
            'charged_util' => 'decimal:2',
            'header_snapshot' => 'array',
        ];
    }

    public function propertyManager(): BelongsTo
    {
        return $this->belongsTo(PropertyManager::class);
    }

    public function unitLease(): BelongsTo
    {
        return $this->belongsTo(UnitLease::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class)->orderBy('sort_order')->orderBy('id');
    }

    public static function latestForLease(UnitLease $lease): ?self
    {
        return static::query()
            ->where('unit_lease_id', $lease->id)
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->first();
    }

    public static function preceding(self $invoice): ?self
    {
        return static::precedingForLease(
            $invoice->unit_lease_id,
            $invoice->invoice_date?->toDateString(),
            $invoice->id,
        );
    }

    public static function precedingForLease(int $unitLeaseId, ?string $invoiceDate, ?int $exceptId = null): ?self
    {
        if (! filled($invoiceDate)) {
            return null;
        }

        return static::query()
            ->where('unit_lease_id', $unitLeaseId)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->where(function ($query) use ($invoiceDate, $exceptId): void {
                $query->whereDate('invoice_date', '<', $invoiceDate)
                    ->orWhere(function ($query) use ($invoiceDate, $exceptId): void {
                        $query->whereDate('invoice_date', $invoiceDate);

                        if ($exceptId) {
                            $query->where('id', '<', $exceptId);
                        }
                    });
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public function laterInvoices(): \Illuminate\Database\Eloquent\Collection
    {
        return static::query()
            ->where('unit_lease_id', $this->unit_lease_id)
            ->whereKeyNot($this->id)
            ->where(function ($query): void {
                $query->whereDate('invoice_date', '>', $this->invoice_date)
                    ->orWhere(function ($query): void {
                        $query->whereDate('invoice_date', $this->invoice_date)
                            ->where('id', '>', $this->id);
                    });
            })
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{utility: list<array<string, mixed>>, journal: list<array<string, mixed>>}
     */
    public function formLines(): array
    {
        $this->loadMissing(['journalEntries.journalType']);

        $utility = [];
        $journal = [];

        foreach ($this->journalEntries as $entry) {
            if ($entry->kind === JournalKind::Utility) {
                $utility[] = [
                    'kind' => JournalKind::Utility->value,
                    'entry_date' => $entry->entry_date?->toDateString(),
                    'journal_type_id' => $entry->journal_type_id,
                    'utility_billing' => $entry->utility_billing?->value,
                    'previous_reading' => $entry->previous_reading,
                    'current_reading' => $entry->current_reading,
                    'consumption' => $entry->consumption,
                    'calculated_amount' => $entry->calculated_amount,
                    'charged_amount' => $entry->amount,
                ];

                continue;
            }

            $journal[] = [
                'kind' => $entry->kind->value,
                'entry_date' => $entry->entry_date?->toDateString(),
                'journal_type_id' => $entry->journal_type_id,
                'amount' => $entry->kind === JournalKind::Note ? '' : $entry->amount,
                'note' => $entry->note,
            ];
        }

        return [
            'utility' => $utility,
            'journal' => $journal,
        ];
    }

    public function utilityProfileIdFromLines(): ?int
    {
        $this->loadMissing(['journalEntries.journalType']);

        foreach ($this->journalEntries as $entry) {
            $profileId = $entry->journalType?->utility_profile_id;

            if ($profileId) {
                return (int) $profileId;
            }
        }

        return null;
    }

    /**
     * Carry the last invoice's current readings into the next invoice as previous readings.
     *
     * @param  Collection<int, JournalType>  $utilityTypes
     * @return array{lines: list<array{journal_type_id: int, utility_billing: ?string, previous_reading: string}>, readings: array<string, string>}
     */
    public function previousUtilityDefaults(Collection $utilityTypes): array
    {
        $this->loadMissing(['journalEntries.journalType']);

        $typesBySlug = $utilityTypes->keyBy('slug');
        $lines = [];
        $readings = [];

        foreach ($this->journalEntries as $entry) {
            if ($entry->kind !== JournalKind::Utility) {
                continue;
            }

            $slug = $entry->journalType?->slug ?? $entry->utility_service;

            if (! filled($slug)) {
                continue;
            }

            if ($entry->current_reading !== null) {
                $readings[$slug] = (string) $entry->current_reading;
            }

            $type = $typesBySlug->get($slug);

            if ($type === null) {
                continue;
            }

            $lines[$slug] = [
                'journal_type_id' => $type->id,
                'utility_billing' => $entry->utility_billing?->value,
                'previous_reading' => $entry->current_reading === null
                    ? ''
                    : (string) $entry->current_reading,
            ];
        }

        return [
            'lines' => array_values($lines),
            'readings' => $readings,
        ];
    }

    /**
     * @return list<self>
     */
    public static function historyForLease(UnitLease $lease): array
    {
        return static::query()
            ->where('unit_lease_id', $lease->id)
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->get()
            ->all();
    }

    public function invoiceNumberLabel(): string
    {
        return 'Invoice '.$this->number;
    }

    public function rentalIdLabel(): string
    {
        return 'Lease ID '.$this->rental_id;
    }

    public function monthLabel(): string
    {
        return $this->invoice_month?->format('M Y')
            ?: $this->period_start?->format('M Y')
            ?: '';
    }

    /**
     * @return array<string, mixed>
     */
    public function header(): array
    {
        return $this->header_snapshot ?? [];
    }

    public function taxBreakdown(): InvoiceTax
    {
        $tax = $this->header()['tax'] ?? null;

        return InvoiceTax::fromSnapshot(is_array($tax) ? $tax : null);
    }
}
