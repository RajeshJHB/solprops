<?php

namespace App\Support;

use Carbon\CarbonInterface;

final readonly class AccountStatementLine
{
    public function __construct(
        public CarbonInterface $date,
        public string $reference,
        public string $description,
        public float $debit,
        public float $credit,
        public float $balance,
    ) {}
}
