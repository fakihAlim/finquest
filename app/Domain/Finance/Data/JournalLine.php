<?php

namespace App\Domain\Finance\Data;

readonly class JournalLine
{
    public function __construct(
        public int $financialAccountId,
        public string $entryType,
        public int $amount,
    ) {}
}
