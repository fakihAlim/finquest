<?php

namespace Tests\Unit;

use App\Domain\Finance\Services\InterestCalculatorService;
use PHPUnit\Framework\TestCase;

class InterestCalculatorServiceTest extends TestCase
{
    public function test_deposit_interest_matches_prd_example_half_up(): void
    {
        $calc = new InterestCalculatorService;

        // PRD contoh: Pokok VRp100.000, Bunga 5% p.a., Tenor 30 hari -> VRp411.
        $interest = $calc->calculateDepositInterestHalfUp(100000, '0.050000', 30);
        $this->assertSame(411, $interest);

        // Edge case lain: tenor 7 hari 2%, 14 hari 3%, 60 hari 6%.
        $this->assertSame(38, $calc->calculateDepositInterestHalfUp(100000, '0.020000', 7)); // 38.356...
        $this->assertSame(115, $calc->calculateDepositInterestHalfUp(100000, '0.030000', 14)); // 115.068...
        $this->assertSame(986, $calc->calculateDepositInterestHalfUp(100000, '0.060000', 60)); // 986.301...
    }

    public function test_round_half_up_boundaries(): void
    {
        $calc = new InterestCalculatorService;

        $this->assertSame('411', $calc->roundHalfUp('410.5000000000', 0));
        $this->assertSame('410', $calc->roundHalfUp('410.4999999999', 0));
        $this->assertSame('411', $calc->roundHalfUp('410.9589041095', 0));
    }

    public function test_savings_daily_accrual_preserves_fractional_remainder_over_full_year(): void
    {
        $calc = new InterestCalculatorService;
        $remainder = '0.0000000000';
        $totalCapitalized = 0;

        // 365 akrual harian berturut-turut untuk VRp100.000 @ 3% p.a. (simple non-compounding base) = VRp3.000 tepat.
        for ($day = 0; $day < 365; $day++) {
            $result = $calc->calculateSavingsAccrual(
                principal: 100000,
                annualRateDecimal: '0.030000',
                elapsedSeconds: 86400,
                existingRemainder: $remainder,
            );
            $totalCapitalized += $result['capitalized_amount'];
            $remainder = $result['remainder_after'];
        }

        $this->assertSame(3000, $totalCapitalized);
    }

    public function test_savings_zero_balance_or_zero_elapsed_returns_zero_interest(): void
    {
        $calc = new InterestCalculatorService;

        $resZeroPrincipal = $calc->calculateSavingsAccrual(0, '0.030000', 86400, '0.2500000000');
        $this->assertSame(0, $resZeroPrincipal['capitalized_amount']);
        $this->assertSame('0.2500000000', $resZeroPrincipal['remainder_after']);

        $resZeroTime = $calc->calculateSavingsAccrual(100000, '0.030000', 0, '0.5000000000');
        $this->assertSame(0, $resZeroTime['capitalized_amount']);
        $this->assertSame('0.5000000000', $resZeroTime['remainder_after']);
    }
}
