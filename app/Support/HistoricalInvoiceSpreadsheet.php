<?php

namespace App\Support;

use App\Enums\JournalKind;
use App\Enums\UtilityBilling;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;
use SimpleXMLElement;
use ZipArchive;

class HistoricalInvoiceSpreadsheet
{
    /**
     * @return list<array{
     *     legacy_number: string|null,
     *     invoice_date: string,
     *     opening_balance: float,
     *     deposit_required: float,
     *     deposit_paid: float,
     *     utilities: list<array<string, mixed>>,
     *     entries: list<array<string, mixed>>
     * }>
     */
    public function parse(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('The spreadsheet could not be opened.');
        }

        try {
            $strings = $this->sharedStrings($zip);
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');

            if ($sheet === false) {
                throw new InvalidArgumentException('The spreadsheet has no first worksheet.');
            }

            $grid = $this->sheetGrid($sheet, $strings);
        } finally {
            $zip->close();
        }

        return $this->invoicesFromGrid($grid);
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $root = new SimpleXMLElement($xml);
        $strings = [];

        foreach ($root->xpath('//*[local-name()="si"]') ?: [] as $item) {
            $text = '';

            foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $node) {
                $text .= (string) $node;
            }

            $strings[] = $text;
        }

        return $strings;
    }

    /**
     * @param  list<string>  $strings
     * @return array<int, array<int, mixed>>
     */
    private function sheetGrid(string $xml, array $strings): array
    {
        $root = new SimpleXMLElement($xml);
        $grid = [];

        foreach ($root->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $row) {
            $rowIndex = (int) $row['r'];

            foreach ($row->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                $ref = (string) $cell['r'];

                if (! preg_match('/^([A-Z]+)(\d+)$/', $ref, $parts)) {
                    continue;
                }

                $grid[$rowIndex][$this->columnIndex($parts[1])] = $this->cellValue($cell, $strings);
            }
        }

        return $grid;
    }

    /**
     * @param  list<string>  $strings
     */
    private function cellValue(SimpleXMLElement $cell, array $strings): mixed
    {
        $type = (string) $cell['t'];
        $v = $this->firstChild($cell, 'v');
        $inline = $this->firstChild($cell, 'is');

        if ($type === 's') {
            $index = (int) (string) $v;

            return $strings[$index] ?? null;
        }

        if ($type === 'inlineStr' && $inline !== null) {
            $text = '';

            foreach ($inline->xpath('.//*[local-name()="t"]') ?: [] as $node) {
                $text .= (string) $node;
            }

            return trim($text);
        }

        if ($type === 'b') {
            return ((string) $v) === '1';
        }

        $value = trim((string) $v);

        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        return $value;
    }

    private function firstChild(SimpleXMLElement $element, string $name): ?SimpleXMLElement
    {
        $nodes = $element->xpath('./*[local-name()="'.$name.'"]') ?: [];

        return $nodes[0] ?? null;
    }

    private function columnIndex(string $column): int
    {
        $index = 0;

        foreach (str_split($column) as $character) {
            $index = ($index * 26) + (ord($character) - 64);
        }

        return $index - 1;
    }

    /**
     * @param  array<int, array<int, mixed>>  $grid
     * @return list<array<string, mixed>>
     */
    private function invoicesFromGrid(array $grid): array
    {
        $fields = $this->fieldMap($grid);
        $columns = [];

        foreach ($grid as $cells) {
            $columns = array_unique(array_merge($columns, array_keys($cells)));
        }

        sort($columns);
        $invoices = [];

        foreach ($columns as $column) {
            if ($column === 0) {
                continue;
            }

            $invoice = $this->invoiceFromColumn($fields, $grid, $column);

            if ($invoice !== null) {
                $invoices[] = $invoice;
            }
        }

        if ($invoices === []) {
            throw new InvalidArgumentException('No invoices were found in the spreadsheet. Use one invoice per column, with field names in column A.');
        }

        usort($invoices, function (array $left, array $right): int {
            return [$left['invoice_date'], $left['legacy_number'] ?? '']
                <=> [$right['invoice_date'], $right['legacy_number'] ?? ''];
        });

        return $invoices;
    }

    /**
     * @param  array<int, array<int, mixed>>  $grid
     * @return array<string, int>
     */
    private function fieldMap(array $grid): array
    {
        $section = null;
        $fields = [];

        foreach ($grid as $row => $cells) {
            $label = trim((string) ($cells[0] ?? ''));

            if ($label === '' || strcasecmp($label, 'Blank') === 0) {
                continue;
            }

            if (preg_match('/^Utility ([ABC])$/i', $label, $match)) {
                $section = 'utility '.strtolower($match[1]);

                continue;
            }

            if (preg_match('/^Trans (\d+)$/i', $label, $match)) {
                $section = 'trans'.$match[1];

                continue;
            }

            $key = Str::lower($label);

            if ($section !== null && str_starts_with($section, 'utility')) {
                $key = $this->utilityFieldKey($section, $key);
            } elseif ($section !== null && str_starts_with($section, 'trans')) {
                $key = $this->transactionFieldKey($section, $key);
            }

            $fields[$key] = $row;
        }

        return $fields;
    }

    private function utilityFieldKey(string $section, string $key): string
    {
        $letter = substr($section, -1);

        return match (true) {
            $key === 'date of reading' || $key === 'date of reading ' => "utility {$letter} date",
            str_starts_with($key, "utility {$letter} ") => $key,
            default => $key,
        };
    }

    private function transactionFieldKey(string $section, string $key): string
    {
        $index = substr($section, 5);

        if ($key === 'date of transaction') {
            return "trans{$index} date";
        }

        return $key;
    }

    /**
     * @param  array<string, int>  $fields
     * @param  array<int, array<int, mixed>>  $grid
     * @return array<string, mixed>|null
     */
    private function invoiceFromColumn(array $fields, array $grid, int $column): ?array
    {
        $invoiceDate = $this->asDate($this->value($fields, $grid, $column, 'invoice date'));

        if ($invoiceDate === null) {
            return null;
        }

        $legacy = $this->value($fields, $grid, $column, 'invoice number');
        $utilities = [];

        foreach (['a', 'b', 'c'] as $letter) {
            $utility = $this->utilityLine($fields, $grid, $column, $letter, $invoiceDate);

            if ($utility !== null) {
                $utilities[] = $utility;
            }
        }

        $entries = [];

        for ($index = 1; $index <= 8; $index++) {
            $entry = $this->transactionLine($fields, $grid, $column, $index, $invoiceDate);

            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        if ($utilities === [] && $entries === []) {
            return null;
        }

        return [
            'legacy_number' => $legacy !== null && $legacy !== ''
                ? (string) (is_numeric($legacy) ? (int) $legacy : $legacy)
                : null,
            'invoice_date' => $invoiceDate,
            'opening_balance' => $this->asMoney($this->value($fields, $grid, $column, 'last inv balance')) ?? 0.0,
            'deposit_required' => $this->asMoney($this->value($fields, $grid, $column, 'deposit required')) ?? 0.0,
            'deposit_paid' => $this->asMoney($this->value($fields, $grid, $column, 'deposit paid')) ?? 0.0,
            'utilities' => $utilities,
            'entries' => $entries,
        ];
    }

    /**
     * @param  array<string, int>  $fields
     * @param  array<int, array<int, mixed>>  $grid
     * @return array<string, mixed>|null
     */
    private function utilityLine(array $fields, array $grid, int $column, string $letter, string $invoiceDate): ?array
    {
        $name = trim((string) ($this->value($fields, $grid, $column, "utility {$letter} name") ?? ''));
        $charged = $this->asMoney($this->value($fields, $grid, $column, "utility {$letter} cost charged"));
        $calculated = $this->asMoney($this->value($fields, $grid, $column, "utility {$letter} calculated cost"));
        $previous = $this->asDecimal($this->value($fields, $grid, $column, "utility {$letter} start reading"));
        $current = $this->asDecimal($this->value($fields, $grid, $column, "utility {$letter} end reading"));
        $consumption = $this->asDecimal($this->value($fields, $grid, $column, "utility {$letter} units used"));
        $billingLabel = trim((string) ($this->value($fields, $grid, $column, "utility {$letter} cost type") ?? ''));

        if ($name === '' && $charged === null && $previous === null && $current === null) {
            return null;
        }

        $billing = match (Str::lower($billingLabel)) {
            'prepaid', 'pre paid', 'pre-paid' => UtilityBilling::Prepaid,
            default => UtilityBilling::Postpaid,
        };

        return [
            'name' => $name !== '' ? $name : 'Other',
            'billing' => $billing,
            'entry_date' => $this->asDate($this->value($fields, $grid, $column, "utility {$letter} date")) ?? $invoiceDate,
            'previous_reading' => $previous,
            'current_reading' => $current,
            'consumption' => $consumption,
            'calculated_amount' => $calculated,
            'charged_amount' => $billing === UtilityBilling::Prepaid ? 0.0 : ($charged ?? 0.0),
        ];
    }

    /**
     * @param  array<string, int>  $fields
     * @param  array<int, array<int, mixed>>  $grid
     * @return array<string, mixed>|null
     */
    private function transactionLine(array $fields, array $grid, int $column, int $index, string $invoiceDate): ?array
    {
        $type = trim((string) ($this->value($fields, $grid, $column, "trans{$index} type") ?? ''));
        $subtype = trim((string) ($this->value($fields, $grid, $column, "trans{$index} sub type") ?? ''));
        $amount = $this->asMoney($this->value($fields, $grid, $column, "trans{$index} cost"));
        $note = trim((string) ($this->value($fields, $grid, $column, "trans{$index} note") ?? ''));

        if ($type === '' && $subtype === '' && ($amount === null || $amount === 0.0) && $note === '') {
            return null;
        }

        $kind = match (true) {
            str_contains(Str::lower($type), 'credit') => JournalKind::Credit,
            str_contains(Str::lower($type), 'note') => JournalKind::Note,
            default => JournalKind::Debit,
        };

        return [
            'kind' => $kind,
            'subtype' => $subtype !== '' ? $subtype : 'Other',
            'amount' => $amount ?? 0.0,
            'note' => $note !== '' ? $note : null,
            'entry_date' => $this->asDate($this->value($fields, $grid, $column, "trans{$index} date")) ?? $invoiceDate,
        ];
    }

    /**
     * @param  array<string, int>  $fields
     * @param  array<int, array<int, mixed>>  $grid
     */
    private function value(array $fields, array $grid, int $column, string $key): mixed
    {
        $row = $fields[$key] ?? null;

        if ($row === null) {
            return null;
        }

        return $grid[$row][$column] ?? null;
    }

    private function asDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1) {
            return substr($value, 0, 10);
        }

        if (! is_numeric($value)) {
            try {
                return Carbon::parse((string) $value)->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }

        $serial = (float) $value;

        if ($serial < 200) {
            return null;
        }

        return Carbon::create(1899, 12, 30)->addDays((int) $serial)->toDateString();
    }

    private function asMoney(mixed $value): ?float
    {
        $decimal = $this->asDecimal($value);

        return $decimal === null ? null : round($decimal, 2);
    }

    private function asDecimal(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return round((float) $value, 4);
    }
}
