<?php

namespace App\Services;

class MonthlyPayment
{
    /**
     * 원리금균등상환 방식의 월 납입금(원, 반올림).
     *
     *   월 납입금 = P × r × (1+r)^n ÷ ((1+r)^n − 1)
     *   P: 할부 원금, r: 월 금리(연 금리 ÷ 12), n: 할부 개월
     *
     * 무이자(0%)면 분모가 0이 되므로 원금을 개월 수로 나눈다.
     */
    public static function calculate(int $principal, int $months, float $annualRatePercent): int
    {
        if ($annualRatePercent == 0) {
            return (int) round($principal / $months);
        }

        $monthlyRate = $annualRatePercent / 100 / 12;
        $growth = (1 + $monthlyRate) ** $months;

        return (int) round($principal * $monthlyRate * $growth / ($growth - 1));
    }
}
