<?php

namespace App\Models;

use App\Enums\UnitConfiguration;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'rental_portfolio_id',
        'building_name',
        'building_nick_name',
        'building_address',
        'unit_configuration',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_configuration' => UnitConfiguration::class,
        ];
    }

    public function propertyManager(): BelongsTo
    {
        return $this->belongsTo(PropertyManager::class);
    }

    public function rentalPortfolio(): BelongsTo
    {
        return $this->belongsTo(RentalPortfolio::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function unitLeases(): HasMany
    {
        return $this->hasMany(UnitLease::class);
    }
}
