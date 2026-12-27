<?php

namespace App\Domain\Finance\Services;

class InterestCalculatorService
{
    public const SECONDS_PER_YEAR = 31536000; // 365 * 86400

    public const EARLY_WITHDRAWAL_PENALTY_RATE = '0.030000'; // 3% p.a.

    private const INTERNAL_SCALE = 16;

    private const STORAGE_SCALE = 10;

    /**
     * Menghitung bunga tabungan harian ACT/365 memakai bcmath dengan floor + sisa pecahan.
     *
     * @return array{raw_interest: string, capitalized_amount: int, remainder_after: string}
     */
    public function calculateSavingsAccrual(
        int $principal,
        string $annualRateDecimal,
        int $elapsedSeconds,
        string $existingRemainder = '0',
    ): array {
        if ($principal <= 0 || $elapsedSeconds <= 0 || bccomp($annualRateDecimal, '0', self::STORAGE_SCALE) <= 0) {
            return [
                'raw_interest' => $this->formatScale('0', self::STORAGE_SCALE),
                'capitalized_amount' => 0,
                'remainder_after' => $this->formatScale($existingRemainder, self::STORAGE_SCALE),
            ];
        }

        // numerator = principal * annualRateDecimal * elapsedSeconds
        $pr = bcmul((string) $principal, $annualRateDecimal, self::INTERNAL_SCALE);
        $numerator = bcmul($pr, (string) $elapsedSeconds, self::INTERNAL_SCALE);
        $rawExact = bcdiv($numerator, (string) self::SECONDS_PER_YEAR, self::INTERNAL_SCALE);

        // Pembulatan half_up pada skala penyimpanan 10 desimal untuk mencegah drift negatif sistematis.
        $rawRounded = $this->roundHalfUp($rawExact, self::STORAGE_SCALE);
        $totalAvailable = bcadd($rawRounded, $this->formatScale($existingRemainder, self::STORAGE_SCALE), self::STORAGE_SCALE);

        $capitalizedStr = $this->floorString($totalAvailable);
        $remainderAfter = bcsub($totalAvailable, $capitalizedStr, self::STORAGE_SCALE);

        return [
            'raw_interest' => $rawRounded,
            'capitalized_amount' => (int) $capitalizedStr,
            'remainder_after' => $this->formatScale($remainderAfter, self::STORAGE_SCALE),
        ];
    }

    /**
     * Menghitung bunga deposito simple interest ACT/365 dengan pembulatan half_up.
     */
    public function calculateDepositInterestHalfUp(
        int $principal,
        string $annualRateDecimal,
        int $tenorDays,
    ): int {
        if ($principal <= 0 || $tenorDays <= 0 || bccomp($annualRateDecimal, '0', self::STORAGE_SCALE) <= 0) {
            return 0;
        }

        $pr = bcmul((string) $principal, $annualRateDecimal, self::INTERNAL_SCALE);
        $numerator = bcmul($pr, (string) $tenorDays, self::INTERNAL_SCALE);
        $raw = bcdiv($numerator, '365', self::INTERNAL_SCALE);

        return (int) $this->roundHalfUp($raw, 0);
    }

    /**
     * Menghitung suku bunga pencairan awal deposito (bunga kontrak dikurangi penalti 3% p.a., minimal 0%).
     */
    public function calculateEarlyWithdrawalRate(
        string $annualRateDecimal,
        string $penaltyRateDecimal = self::EARLY_WITHDRAWAL_PENALTY_RATE,
    ): string {
        $reduced = bcsub($annualRateDecimal, $penaltyRateDecimal, 6);

        return bccomp($reduced, '0', 6) > 0 ? $reduced : '0.000000';
    }

    /**
     * Estimasi bunga harian dalam bentuk desimal string (skala 2 desimal) untuk tampilan perkembangan harian.
     */
    public function calculateDailyInterestDecimal(int $principal, string $annualRateDecimal): string
    {
        if ($principal <= 0 || bccomp($annualRateDecimal, '0', self::STORAGE_SCALE) <= 0) {
            return '0.00';
        }

        $pr = bcmul((string) $principal, $annualRateDecimal, self::INTERNAL_SCALE);
        $daily = bcdiv($pr, '365', self::INTERNAL_SCALE);

        return $this->roundHalfUp($daily, 2);
    }

    public function roundHalfUp(string $value, int $precision = 0): string
    {
        $isNegative = str_starts_with($value, '-');
        $absValue = $isNegative ? substr($value, 1) : $value;

        $bump = $precision === 0
            ? '0.5'
            : '0.'.str_repeat('0', $precision).'5';

        $rounded = bcadd($absValue, $bump, $precision);

        return $isNegative && bccomp($rounded, '0', $precision) > 0
            ? '-'.$rounded
            : $rounded;
    }

    private function floorString(string $nonNegativeDecimal): string
    {
        $dotPos = strpos($nonNegativeDecimal, '.');

        return $dotPos === false ? $nonNegativeDecimal : substr($nonNegativeDecimal, 0, $dotPos);
    }

    private function formatScale(string $value, int $scale): string
    {
        return bcadd($value, '0', $scale);
    }
}
