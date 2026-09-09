<?php

namespace App\Models;

use App\Enums\JournalKind;
use Database\Factories\UnitLeaseDefaultLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitLeaseDefaultLine extends Model
{
    /** @use HasFactory<UnitLeaseDefaultLineFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'unit_lease_id',
        'kind',
        'journal_type_id',
        'amount',
        'sort_order',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'amount' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => JournalKind::class,
            'amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function unitLease(): BelongsTo
    {
        return $this->belongsTo(UnitLease::class);
    }

    public function journalType(): BelongsTo
    {
        return $this->belongsTo(JournalType::class);
    }
}
