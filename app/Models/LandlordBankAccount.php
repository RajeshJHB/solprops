<?php

namespace App\Models;

use Database\Factories\LandlordBankAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandlordBankAccount extends Model
{
    /** @use HasFactory<LandlordBankAccountFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'landlord_id',
        'bank_id',
        'account_name',
        'account_number',
        'account_type',
        'other_details',
    ];

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(Landlord::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function label(): string
    {
        $bankName = $this->bank?->name;

        return trim(($bankName ? $bankName.' · ' : '').$this->account_name.' ('.$this->account_number.')');
    }
}
