<?php

namespace App\Enums;

enum JournalKind: string
{
    case Utility = 'utility';
    case Debit = 'debit';
    case Credit = 'credit';
    case Note = 'note';

    public function label(): string
    {
        return match ($this) {
            self::Utility => 'Utility',
            self::Debit => 'Debit (+)',
            self::Credit => 'Credit (-)',
            self::Note => 'Note',
        };
    }

    public function pageTitle(): string
    {
        return match ($this) {
            self::Utility => 'Utility types',
            self::Debit => 'Debit types',
            self::Credit => 'Credit types',
            self::Note => 'Notes',
        };
    }

    public function indexRouteName(): string
    {
        return match ($this) {
            self::Utility => 'utility-types.index',
            self::Debit => 'debit-types.index',
            self::Credit => 'credit-types.index',
            self::Note => 'debit-types.index',
        };
    }

    /**
     * @return list<self>
     */
    public static function listable(): array
    {
        return [self::Debit, self::Credit, self::Utility];
    }

    /**
     * @param  array<string, mixed>  $line
     */
    public static function fromInvoiceLine(array $line): ?self
    {
        $kind = self::tryFrom((string) ($line['kind'] ?? ''));

        if ($kind !== null) {
            return $kind;
        }

        if (
            filled($line['journal_type_id'] ?? null)
            && (
                array_key_exists('charged_amount', $line)
                || array_key_exists('calculated_amount', $line)
                || array_key_exists('utility_billing', $line)
                || array_key_exists('previous_reading', $line)
            )
        ) {
            return self::Utility;
        }

        return null;
    }
}
