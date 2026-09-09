<?php

namespace App\Models;

use App\Enums\JournalKind;
use App\Support\UtilityTariffCalculator;
use Database\Factories\JournalTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalType extends Model
{
    /** @use HasFactory<JournalTypeFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'utility_profile_id',
        'kind',
        'name',
        'slug',
        'sort_order',
        'is_default',
        'calculation_factor',
        'include_tax',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'is_default' => false,
        'calculation_factor' => 1,
        'include_tax' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => JournalKind::class,
            'sort_order' => 'integer',
            'is_default' => 'boolean',
            'calculation_factor' => 'decimal:6',
            'include_tax' => 'boolean',
        ];
    }

    public function propertyManager(): BelongsTo
    {
        return $this->belongsTo(PropertyManager::class);
    }

    public function utilityProfile(): BelongsTo
    {
        return $this->belongsTo(UtilityProfile::class);
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function tariffBands(): HasMany
    {
        return $this->hasMany(UtilityTariffBand::class)->orderBy('sort_order')->orderBy('id');
    }

    public function calculateAmount(float $usage): ?float
    {
        $this->loadMissing('tariffBands');

        if ($this->tariffBands->isEmpty()) {
            return null;
        }

        return (new UtilityTariffCalculator)->cost(
            $usage,
            $this->tariffBands->all(),
            (float) $this->calculation_factor,
            $this->include_tax,
        );
    }

    /**
     * @return array{id: int, tax_rate: float, include_tax: bool, factor: float, bands: list<array{units: ?float, cost_per_unit: float, factor: float}>}
     */
    public function tariffPayload(): array
    {
        $this->loadMissing('tariffBands');

        return [
            'id' => $this->id,
            'tax_rate' => (float) $this->calculation_factor,
            'include_tax' => $this->include_tax,
            'factor' => $this->taxMultiplier(),
            'bands' => $this->tariffBands
                ->map(fn (UtilityTariffBand $band): array => [
                    'units' => $band->units === null ? null : (float) $band->units,
                    'cost_per_unit' => (float) $band->cost_per_unit,
                    'factor' => (float) $band->factor,
                ])
                ->values()
                ->all(),
        ];
    }

    public function taxMultiplier(): float
    {
        return $this->include_tax ? (float) $this->calculation_factor : 1.0;
    }
}
