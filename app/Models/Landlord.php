<?php

namespace App\Models;

use App\Enums\PersonTitle;
use App\Enums\TaxInclusion;
use App\Support\PersonName;
use Database\Factories\LandlordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Landlord extends Model
{
    /** @use HasFactory<LandlordFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'user_id',
        'unique_code',
        'title',
        'company_name',
        'first_name',
        'middle_name',
        'surname',
        'telephone',
        'email',
        'company_registration_number',
        'vat_number',
        'charge_tax',
        'tax_type',
        'tax_percentage',
        'tax_inclusion',
        'postal_address',
        'physical_address',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'charge_tax' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => PersonTitle::class,
            'charge_tax' => 'boolean',
            'tax_percentage' => 'decimal:2',
            'tax_inclusion' => TaxInclusion::class,
        ];
    }

    public function propertyManager(): BelongsTo
    {
        return $this->belongsTo(PropertyManager::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(LandlordBankAccount::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function displayName(): string
    {
        return PersonName::format(
            $this->first_name,
            $this->surname,
            $this->middle_name,
            $this->title,
        );
    }
}
