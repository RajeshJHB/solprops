<?php

namespace App\Support;

use App\Enums\TaxInclusion;
use App\Models\Landlord;

class InvoiceTax
{
    public function __construct(
        public readonly bool $charged,
        public readonly string $type,
        public readonly float $percentage,
        public readonly ?TaxInclusion $inclusion,
        public readonly float $taxableAmount,
        public readonly float $taxAmount,
    ) {}

    public static function none(): self
    {
        return new self(false, 'Tax', 0.0, null, 0.0, 0.0);
    }

    public static function forLandlord(?Landlord $landlord, float $taxableAmount): self
    {
        $taxableAmount = round($taxableAmount, 2);

        if (
            ! $landlord?->charge_tax
            || $landlord->tax_percentage === null
            || $landlord->tax_inclusion === null
        ) {
            return self::none();
        }

        $percentage = (float) $landlord->tax_percentage;
        $type = filled($landlord->tax_type) ? (string) $landlord->tax_type : 'Tax';
        $inclusion = $landlord->tax_inclusion;
        $taxAmount = $inclusion === TaxInclusion::Included
            ? self::extractedFromInclusive($taxableAmount, $percentage)
            : self::addedToExclusive($taxableAmount, $percentage);

        return new self(true, $type, $percentage, $inclusion, $taxableAmount, $taxAmount);
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    public static function fromSnapshot(?array $snapshot): self
    {
        if (! is_array($snapshot) || empty($snapshot['charged'])) {
            return self::none();
        }

        return new self(
            charged: true,
            type: filled($snapshot['type'] ?? null) ? (string) $snapshot['type'] : 'Tax',
            percentage: (float) ($snapshot['percentage'] ?? 0),
            inclusion: TaxInclusion::tryFrom((string) ($snapshot['inclusion'] ?? '')),
            taxableAmount: (float) ($snapshot['taxable'] ?? 0),
            taxAmount: (float) ($snapshot['tax'] ?? 0),
        );
    }

    public function addedToTotal(): float
    {
        return $this->inclusion === TaxInclusion::Excluded ? $this->taxAmount : 0.0;
    }

    public function subtotal(float $totalDue): float
    {
        return round($totalDue - $this->taxAmount, 2);
    }

    public function lineLabel(): string
    {
        $label = $this->type.' @ '.$this->rateLabel().'%';

        return $this->inclusion === TaxInclusion::Included
            ? $label.' included'
            : $label;
    }

    /**
     * @return array<string, mixed>
     */
    public function toSnapshot(): array
    {
        return [
            'charged' => $this->charged,
            'type' => $this->type,
            'percentage' => $this->percentage,
            'inclusion' => $this->inclusion?->value,
            'taxable' => $this->taxableAmount,
            'tax' => $this->taxAmount,
        ];
    }

    public function rateLabel(): string
    {
        $formatted = number_format($this->percentage, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.') ?: '0';
    }

    private static function addedToExclusive(float $exclusive, float $percentage): float
    {
        return round($exclusive * ($percentage / 100), 2);
    }

    private static function extractedFromInclusive(float $inclusive, float $percentage): float
    {
        if ($percentage <= 0) {
            return 0.0;
        }

        $exclusive = round($inclusive * 100 / (100 + $percentage), 2);

        return round($inclusive - $exclusive, 2);
    }
}
