<?php

namespace App\Models;

use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        return 'Rental ID '.$this->rental_id;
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
}
