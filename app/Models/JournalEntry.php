<?php

namespace App\Models;

use App\Enums\JournalKind;
use App\Enums\UtilityBilling;
use App\Enums\UtilityService;
use Database\Factories\JournalEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalEntry extends Model
{
    /** @use HasFactory<JournalEntryFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'unit_lease_id',
        'invoice_id',
        'journal_type_id',
        'kind',
        'utility_service',
        'utility_billing',
        'entry_date',
        'previous_reading',
        'current_reading',
        'consumption',
        'calculated_amount',
        'amount',
        'note',
        'sort_order',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'amount' => 0,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => JournalKind::class,
            'utility_billing' => UtilityBilling::class,
            'entry_date' => 'date',
            'previous_reading' => 'decimal:2',
            'current_reading' => 'decimal:2',
            'consumption' => 'decimal:2',
            'calculated_amount' => 'decimal:2',
            'amount' => 'decimal:2',
            'sort_order' => 'integer',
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

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function journalType(): BelongsTo
    {
        return $this->belongsTo(JournalType::class);
    }

    public function descriptionLabel(): string
    {
        if ($this->kind === JournalKind::Utility) {
            $service = $this->journalType?->name
                ?? UtilityService::tryFrom((string) $this->utility_service)?->label()
                ?? (filled($this->utility_service) ? $this->utility_service : 'Utility');
            $billing = $this->utility_billing?->label();

            return $billing ? $service.'->'.$billing : $service;
        }

        if ($this->kind === JournalKind::Note) {
            return $this->note ?: 'Note';
        }

        $typeName = $this->journalType?->name ?? 'Other';

        return filled($this->note) ? $typeName.' — '.$this->note : $typeName;
    }

    public function signedAmount(): string
    {
        $amount = (float) $this->amount;

        if ($this->kind === JournalKind::Credit) {
            return number_format(-$amount, 2, '.', '');
        }

        if ($this->kind === JournalKind::Note) {
            return '0.00';
        }

        return number_format($amount, 2, '.', '');
    }
}
