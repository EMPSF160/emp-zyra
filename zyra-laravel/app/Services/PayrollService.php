<?php

namespace App\Services;

use DateTimeImmutable;

class PayrollService
{
    public function daysOverlap(string $periodStart, string $periodEnd, string $empStart, ?string $empEnd): array
    {
        $pStart = new DateTimeImmutable($periodStart);
        $pEnd = new DateTimeImmutable($periodEnd);
        $eStart = new DateTimeImmutable($empStart);
        $eEnd = $empEnd ? new DateTimeImmutable($empEnd) : $pEnd;

        $totalDays = (int) $pStart->diff($pEnd)->days + 1;
        if ($eEnd < $pStart || $eStart > $pEnd) {
            return ['workedDays' => 0, 'totalDays' => $totalDays];
        }

        $overlapStart = $eStart > $pStart ? $eStart : $pStart;
        $overlapEnd = $eEnd < $pEnd ? $eEnd : $pEnd;
        $workedDays = max(0, min($totalDays, (int) $overlapStart->diff($overlapEnd)->days + 1));

        return ['workedDays' => $workedDays, 'totalDays' => $totalDays];
    }

    public function computePayroll(array $salary, array $attendance): array
    {
        $round2 = static fn(float $v): float => round($v, 2);

        $salaryStructureType = strtoupper((string) ($salary['salary_structure_type'] ?? 'CTC'));
        if (!in_array($salaryStructureType, ['CTC', 'GROSS', 'NET'], true)) {
            $salaryStructureType = 'CTC';
        }
        $salaryPeriodType = strtoupper((string) ($salary['salary_period_type'] ?? 'MONTHLY'));
        if (!in_array($salaryPeriodType, ['MONTHLY', 'ANNUAL'], true)) {
            $salaryPeriodType = 'MONTHLY';
        }

        $inputAmount = max(0.0, (float) ($salary['salary_amount'] ?? 0.0));
        $monthlyCtc = $salaryPeriodType === 'ANNUAL' ? $round2($inputAmount / 12.0) : $round2($inputAmount);
        if ($salaryStructureType === 'GROSS' || $salaryStructureType === 'NET') {
            $monthlyCtc = $round2($inputAmount);
        }

        $basicPercent = max(0.0, min(100.0, (float) ($salary['basic_percent'] ?? 40.0)));
        $basic = round($monthlyCtc * ($basicPercent / 100.0), 0);

        $hraLocation = strtoupper((string) ($salary['hra_location'] ?? 'NON_METRO'));
        $hraPercent = $hraLocation === 'METRO' ? 0.50 : 0.40;
        if (isset($salary['hra_percent']) && is_numeric($salary['hra_percent']) && (float) $salary['hra_percent'] > 0) {
            $hraPercent = (float) $salary['hra_percent'] / 100.0;
        }
        $hra = $round2($basic * $hraPercent);

        $otherFixed = is_array($salary['other_fixed'] ?? null) ? $salary['other_fixed'] : [];
        $conv = max(0.0, (float) ($otherFixed['travel'] ?? 0.0));
        $med = max(0.0, (float) ($otherFixed['medical'] ?? 0.0));
        $cca = max(0.0, (float) ($otherFixed['cca'] ?? 0.0));
        $fixedAllowancesTotal = $round2($conv + $med + $cca);

        $residual = max(0.0, $round2($monthlyCtc - ($basic + $hra + $fixedAllowancesTotal)));

        $totalDays = max(0, (int) ($attendance['total_working_days'] ?? 0));
        $presentDays = max(0, (int) ($attendance['present_days'] ?? 0));
        $paidLeaves = max(0, (int) ($attendance['paid_leaves'] ?? 0));
        $paidDays = min($totalDays, $presentDays + $paidLeaves);
        $lopDays = max(0, $totalDays - $paidDays);

        if ($totalDays <= 0 || $paidDays <= 0 || $monthlyCtc <= 0.0) {
            return [
                'workedDays' => 0,
                'paidDays' => 0,
                'lopDays' => $lopDays,
                'totalDays' => $totalDays,
                'gross' => 0.0,
                'deductions' => 0.0,
                'net' => 0.0,
                'lines' => [],
            ];
        }

        $factor = $paidDays / $totalDays;
        $adjBasic = $round2($basic * $factor);
        $adjHra = $round2($hra * $factor);
        $adjConv = $round2($conv * $factor);
        $adjMed = $round2($med * $factor);
        $adjCca = $round2($cca * $factor);
        $adjSpecial = $round2($residual * $factor);

        $gross = $round2($adjBasic + $adjHra + $adjConv + $adjMed + $adjCca + $adjSpecial);

        return [
            'workedDays' => $paidDays,
            'paidDays' => $paidDays,
            'lopDays' => $lopDays,
            'totalDays' => $totalDays,
            'monthlyCtc' => $monthlyCtc,
            'gross' => $gross,
            'deductions' => 0.0,
            'net' => $gross,
            'lines' => [
                ['EARNING', 'Basic', $adjBasic],
                ['EARNING', 'H.R.A', $adjHra],
                ['EARNING', 'Conv. Allowance', $adjConv],
                ['EARNING', 'Med. Allowance', $adjMed],
                ['EARNING', 'Spl. Allowance', $adjSpecial],
                ['EARNING', 'CCA', $adjCca],
            ],
        ];
    }
}
