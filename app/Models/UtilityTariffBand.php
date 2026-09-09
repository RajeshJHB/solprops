<?php

namespace App\Models;

use Database\Factories\UtilityTariffBandFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UtilityTariffBand extends Model
{
    /** @use HasFactory<UtilityTariffBandFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'journal_type_id',
        'sort_order',
        'units',
        'cost_per_unit',
        'factor',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'cost_per_unit' => 0,
        'factor' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'units' => 'decimal:4',
            'cost_per_unit' => 'decimal:6',
            'factor' => 'decimal:6',
        ];
    }

    public function journalType(): BelongsTo
    {
        return $this->belongsTo(JournalType::class);
    }
}
