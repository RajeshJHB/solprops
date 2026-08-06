<?php

namespace App\Models;

use Database\Factories\RentalPortfolioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

class RentalPortfolio extends Model
{
    /** @use HasFactory<RentalPortfolioFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'name',
        'created_by',
    ];

    public function propertyManager(): BelongsTo
    {
        return $this->belongsTo(PropertyManager::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function unitLeases(): BelongsToMany
    {
        return $this->belongsToMany(UnitLease::class)
            ->withTimestamps();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['assigned_by', 'assigned_at'])
            ->withTimestamps();
    }

    /**
     * When a unit gets a new rental ID, keep old memberships and add the new lease
     * to every rental portfolio that already contains the previous lease.
     */
    public static function propagateSuccessorRentalId(
        int $propertyManagerId,
        string $previousRentalId,
        string $newRentalId,
    ): void {
        if ($previousRentalId === $newRentalId) {
            return;
        }

        $previousLease = UnitLease::query()
            ->where('property_manager_id', $propertyManagerId)
            ->where('rental_id', $previousRentalId)
            ->first();

        $newLease = UnitLease::query()
            ->where('property_manager_id', $propertyManagerId)
            ->where('rental_id', $newRentalId)
            ->first();

        if (! $previousLease || ! $newLease) {
            return;
        }

        $portfolioIds = $previousLease->rentalPortfolios()->pluck('rental_portfolios.id');

        foreach ($portfolioIds as $portfolioId) {
            static::query()->find($portfolioId)?->unitLeases()->syncWithoutDetaching([$newLease->id]);
        }
    }

    public function assignUser(User $user, ?User $assignedBy = null): void
    {
        $this->users()->syncWithoutDetaching([
            $user->id => [
                'assigned_by' => $assignedBy?->id,
                'assigned_at' => Carbon::now(),
            ],
        ]);
    }
}
