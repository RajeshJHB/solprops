<?php

namespace App\Support;

use App\Enums\JournalKind;
use App\Models\JournalType;
use App\Models\PropertyManager;
use Illuminate\Support\Str;

class DefaultJournalTypes
{
    /**
     * @return array<string, list<string>>
     */
    public static function names(): array
    {
        return [
            JournalKind::Debit->value => [
                'Rent',
                'Fibre',
                'Rates',
                'Service Fee',
                'Interest Charge',
                'Penalty',
                'Deposit Reqd',
                'Other',
            ],
            JournalKind::Credit->value => [
                'Payments',
                'Discount',
                'Deposit Paid',
                'Deposit Refund',
                'Other',
            ],
            JournalKind::Utility->value => [
                'Electricity',
                'Water',
                'Gas',
            ],
        ];
    }

    public static function ensureFor(PropertyManager $workspace): void
    {
        foreach (self::names() as $kind => $names) {
            foreach ($names as $index => $name) {
                JournalType::query()->firstOrCreate(
                    [
                        'property_manager_id' => $workspace->id,
                        'kind' => $kind,
                        'slug' => Str::slug($name),
                    ],
                    [
                        'name' => $name,
                        'sort_order' => $index,
                        'is_default' => true,
                    ],
                );
            }
        }
    }
}
