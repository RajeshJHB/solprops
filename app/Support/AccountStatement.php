<?php

namespace App\Support;

use App\Models\UnitLease;
use Carbon\CarbonInterface;

final readonly class AccountStatement
{
    /**
     * @param  list<AccountStatementLine>  $lines
     * @param  array<string, mixed>  $header
     */
    public function __construct(
        public UnitLease $lease,
        public CarbonInterface $startsOn,
        public CarbonInterface $endsOn,
        public CarbonInterface $issuedOn,
        public float $openingBalance,
        public float $closingBalance,
        public float $totalDebits,
        public float $totalCredits,
        public array $lines,
        public AccountStatementAgeing $ageing,
        public array $header,
        public float $depositRequired,
        public float $depositPaid,
    ) {}

    public function periodLabel(): string
    {
        return $this->startsOn->format('d/m/Y').' — '.$this->endsOn->format('d/m/Y');
    }
}
