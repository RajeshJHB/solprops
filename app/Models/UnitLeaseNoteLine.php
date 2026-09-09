<?php

namespace App\Models;

use Database\Factories\UnitLeaseNoteLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitLeaseNoteLine extends Model
{
    /** @use HasFactory<UnitLeaseNoteLineFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'unit_lease_id',
        'noted_on',
        'amount',
        'note',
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
            'noted_on' => 'date',
            'amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function unitLease(): BelongsTo
    {
        return $this->belongsTo(UnitLease::class);
    }
}
