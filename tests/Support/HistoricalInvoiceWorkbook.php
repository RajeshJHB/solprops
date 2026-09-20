<?php

namespace Tests\Support;

use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use ZipArchive;

class HistoricalInvoiceWorkbook
{
    /**
     * @param  list<array<string, mixed>>  $invoices
     */
    public static function fake(array $invoices, string $name = 'Prop_Data.xlsx'): UploadedFile
    {
        $path = self::write($invoices);

        return new UploadedFile(
            $path,
            $name,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $invoices
     */
    public static function write(array $invoices): string
    {
        $strings = [];
        $stringIndex = function (string $value) use (&$strings): int {
            $index = array_search($value, $strings, true);

            if ($index === false) {
                $strings[] = $value;
                $index = array_key_last($strings);
            }

            return $index;
        };

        $rows = self::rowBlueprint();
        $cells = [];

        foreach ($rows as $row => $key) {
            $cells[$row][0] = ['s', $stringIndex($key)];
        }

        foreach ($invoices as $offset => $invoice) {
            $column = $offset + 1;
            $date = self::excelSerial((string) $invoice['invoice_date']);

            $cells[2][$column] = ['n', $date];
            $cells[5][$column] = ['n', $invoice['legacy_number'] ?? 0];
            $cells[7][$column] = ['n', $invoice['opening_balance'] ?? 0];
            $cells[9][$column] = ['n', $invoice['deposit_required'] ?? 0];
            $cells[11][$column] = ['s', $stringIndex((string) ($invoice['property_code'] ?? 'CHU08'))];
            $cells[13][$column] = ['s', $stringIndex((string) ($invoice['tenant_code'] ?? 'T110'))];
            $cells[14][$column] = ['s', $stringIndex((string) ($invoice['tenant_name'] ?? 'Tenant'))];
            $cells[18][$column] = ['n', $invoice['deposit_paid'] ?? 0];
            $cells[20][$column] = ['n', $date];
            $cells[23][$column] = ['n', $invoice['legacy_number'] ?? 0];
            $cells[25][$column] = ['n', $invoice['invoice_total'] ?? 0];

            $utilityA = $invoice['utility_a'] ?? [];
            $cells[29][$column] = ['n', self::excelSerial((string) ($utilityA['date'] ?? $invoice['invoice_date']))];
            $cells[30][$column] = ['s', $stringIndex((string) ($utilityA['name'] ?? 'Electricity'))];
            $cells[31][$column] = ['s', $stringIndex((string) ($utilityA['billing'] ?? 'PostPaid'))];
            $cells[32][$column] = ['n', $utilityA['start'] ?? 0];
            $cells[33][$column] = ['n', $utilityA['end'] ?? 0];
            $cells[34][$column] = ['n', $utilityA['units'] ?? 0];
            $cells[35][$column] = ['n', $utilityA['calculated'] ?? 0];
            $cells[36][$column] = ['n', $utilityA['charged'] ?? 0];

            $utilityB = $invoice['utility_b'] ?? null;

            if ($utilityB) {
                $cells[38][$column] = ['n', self::excelSerial((string) ($utilityB['date'] ?? $invoice['invoice_date']))];
                $cells[39][$column] = ['s', $stringIndex((string) ($utilityB['name'] ?? 'Water'))];
                $cells[40][$column] = ['s', $stringIndex((string) ($utilityB['billing'] ?? 'PostPaid'))];
                $cells[41][$column] = ['n', $utilityB['start'] ?? 0];
                $cells[42][$column] = ['n', $utilityB['end'] ?? 0];
                $cells[43][$column] = ['n', $utilityB['units'] ?? 0];
                $cells[44][$column] = ['n', $utilityB['calculated'] ?? 0];
                $cells[45][$column] = ['n', $utilityB['charged'] ?? 0];
            }

            $trans1 = $invoice['trans1'] ?? [];
            $cells[56][$column] = ['n', self::excelSerial((string) ($trans1['date'] ?? $invoice['invoice_date']))];
            $cells[57][$column] = ['s', $stringIndex((string) ($trans1['type'] ?? 'Debit (+)'))];
            $cells[58][$column] = ['s', $stringIndex((string) ($trans1['subtype'] ?? 'Rent'))];
            $cells[59][$column] = ['n', $trans1['cost'] ?? 0];

            $trans2 = $invoice['trans2'] ?? null;

            if ($trans2) {
                $cells[65][$column] = ['n', self::excelSerial((string) ($trans2['date'] ?? $invoice['invoice_date']))];
                $cells[66][$column] = ['s', $stringIndex((string) ($trans2['type'] ?? 'Credit (-)'))];
                $cells[67][$column] = ['s', $stringIndex((string) ($trans2['subtype'] ?? 'Payments'))];
                $cells[68][$column] = ['n', $trans2['cost'] ?? 0];
            }
        }

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'solprops-import-'.uniqid().'.xlsx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', self::contentTypes());
        $zip->addFromString('_rels/.rels', self::rels());
        $zip->addFromString('xl/workbook.xml', self::workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels());
        $zip->addFromString('xl/sharedStrings.xml', self::sharedStrings($strings));
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheet($cells));
        $zip->close();

        return $path;
    }

    /**
     * @return array<int, string>
     */
    private static function rowBlueprint(): array
    {
        return [
            2 => 'last inv date',
            5 => 'last inv number',
            7 => 'last inv balance',
            9 => 'deposit required',
            11 => 'property code',
            13 => 'tenant code',
            14 => 'tenant name',
            18 => 'deposit paid',
            20 => 'invoice date',
            23 => 'invoice number',
            25 => 'invoice total',
            28 => 'Utility A',
            29 => 'date of reading ',
            30 => 'utility A name',
            31 => 'utility A cost type',
            32 => 'utility A start reading',
            33 => 'utility A end reading',
            34 => 'utility A units used',
            35 => 'utility A calculated cost',
            36 => 'utility A cost charged',
            37 => 'Utility B',
            38 => 'date of reading ',
            39 => 'utility B name',
            40 => 'utility B cost type',
            41 => 'utility B start reading',
            42 => 'utility B end reading',
            43 => 'utility B units used',
            44 => 'utility B calculated cost',
            45 => 'utility B cost charged',
            55 => 'Trans 1',
            56 => 'date of transaction',
            57 => 'trans1 type',
            58 => 'trans1 sub type',
            59 => 'trans1 cost',
            64 => 'Trans 2',
            65 => 'date of transaction',
            66 => 'trans2 type',
            67 => 'trans2 sub type',
            68 => 'trans2 cost',
        ];
    }

    private static function excelSerial(string $date): int
    {
        $base = new DateTimeImmutable('1899-12-30');
        $target = new DateTimeImmutable($date);

        return (int) $base->diff($target)->format('%a');
    }

    /**
     * @param  list<string>  $strings
     */
    private static function sharedStrings(array $strings): string
    {
        $count = count($strings);
        $items = '';

        foreach ($strings as $string) {
            $items .= '<si><t>'.htmlspecialchars($string, ENT_XML1).'</t></si>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.$count.'" uniqueCount="'.$count.'">'.$items.'</sst>';
    }

    /**
     * @param  array<int, array<int, array{0: string, 1: int|float|string}>>  $cells
     */
    private static function sheet(array $cells): string
    {
        $rowsXml = '';
        ksort($cells);

        foreach ($cells as $row => $columns) {
            ksort($columns);
            $rowXml = '<row r="'.$row.'">';

            foreach ($columns as $index => $cell) {
                [$type, $value] = $cell;
                $ref = self::columnLetter($index).$row;

                if ($type === 's') {
                    $rowXml .= '<c r="'.$ref.'" t="s"><v>'.$value.'</v></c>';
                } else {
                    $rowXml .= '<c r="'.$ref.'"><v>'.$value.'</v></c>';
                }
            }

            $rowsXml .= $rowXml.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$rowsXml.'</sheetData></worksheet>';
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        $index++;

        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)).$letter;
            $index = intdiv($index, 26);
        }

        return $letter;
    }

    private static function contentTypes(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>
XML;
    }

    private static function rels(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    private static function workbook(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Sheet1" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;
    }

    private static function workbookRels(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>
XML;
    }
}
