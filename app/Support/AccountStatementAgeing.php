<?php

namespace App\Support;

final readonly class AccountStatementAgeing
{
    public function __construct(
        public float $current,
        public float $days30,
        public float $days60,
        public float $days90,
        public float $inCredit,
    ) {}

    public function totalDue(): float
    {
        return round($this->current + $this->days30 + $this->days60 + $this->days90, 2);
    }

    public function isInCredit(): bool
    {
        return $this->inCredit > 0;
    }
}
