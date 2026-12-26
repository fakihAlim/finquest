<?php

namespace App\Domain\Finance\Data;

use App\Domain\Finance\Models\FinancialTransaction;

readonly class LedgerPostResult
{
    public function __construct(
        public FinancialTransaction $transaction,
        public bool $wasDuplicate,
    ) {}
}
