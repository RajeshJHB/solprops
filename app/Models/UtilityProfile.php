<?php

namespace App\Models;

use App\Enums\JournalKind;
use Database\Factories\UtilityProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UtilityProfile extends Model
{
    /** @use HasFactory<UtilityProfileFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'name',
    ];

    public function propertyManager(): BelongsTo
    {
        return $this->belongsTo(PropertyManager::class);
    }

    public function journalTypes(): HasMany
    {
        return $this->hasMany(JournalType::class)->orderBy('sort_order')->orderBy('name');
    }

    public function utilityTypes(): HasMany
    {
        return $this->hasMany(JournalType::class)
            ->where('kind', JournalKind::Utility)
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function unitLeases(): HasMany
    {
        return $this->hasMany(UnitLease::class);
    }

    public function isAssigned(): bool
    {
        return $this->unitLeases()->exists();
    }

    public function isUsedOnInvoices(): bool
    {
        return $this->journalTypes()->whereHas('journalEntries')->exists();
    }

    public function canBeDeleted(): bool
    {
        return ! $this->isAssigned() && ! $this->isUsedOnInvoices();
    }
}
