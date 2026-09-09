<?php

namespace App\Support;

use App\Enums\JournalKind;
use App\Models\JournalType;
use App\Models\PropertyManager;
use App\Models\UtilityProfile;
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
            if ($kind === JournalKind::Utility->value) {
                continue;
            }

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

    public static function ensureUtilitiesFor(UtilityProfile $profile): void
    {
        foreach (self::names()[JournalKind::Utility->value] as $index => $name) {
            JournalType::query()->firstOrCreate(
                [
                    'property_manager_id' => $profile->property_manager_id,
                    'utility_profile_id' => $profile->id,
                    'kind' => JournalKind::Utility,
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
