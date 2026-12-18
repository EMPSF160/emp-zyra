<?php
declare(strict_types=1);

function payroll_days_overlap(string $periodStart, string $periodEnd, string $empStart, ?string $empEnd): array
{
    $pStart = new DateTimeImmutable($periodStart);
    $pEnd = new DateTimeImmutable($periodEnd);
    $eStart = new DateTimeImmutable($empStart);
    $eEnd = $empEnd ? new DateTimeImmutable($empEnd) : $pEnd;

    // No overlap
    if ($eEnd < $pStart || $eStart > $pEnd) {
        return ['workedDays' => 0, 'totalDays' => (int) $pStart->diff($pEnd)->days + 1];
    }

    $overlapStart = $eStart > $pStart ? $eStart : $pStart;
    $overlapEnd = $eEnd < $pEnd ? $eEnd : $pEnd;

    $totalDays = (int) $pStart->diff($pEnd)->days + 1;
    $workedDays = (int) $overlapStart->diff($overlapEnd)->days + 1;

    if ($workedDays < 0) {
        $workedDays = 0;
    }
    if ($workedDays > $totalDays) {
        $workedDays = $totalDays;
    }

    return ['workedDays' => $workedDays, 'totalDays' => $totalDays];
}

function payroll_compute_payslip(array $salary, array $attendance): array
{
    $round2 = static fn(float $v): float => round($v, 2);

    // 1) Salary structure interpretation
    $salaryStructureType = strtoupper((string) ($salary['salary_structure_type'] ?? 'CTC'));
    if (!in_array($salaryStructureType, ['CTC', 'GROSS', 'NET'], true)) {
        $salaryStructureType = 'CTC';
    }
    $salaryPeriodType = strtoupper((string) ($salary['salary_period_type'] ?? 'MONTHLY'));
    if (!in_array($salaryPeriodType, ['MONTHLY', 'ANNUAL'], true)) {
        $salaryPeriodType = 'MONTHLY';
    }

    $inputAmount = max(0.0, (float) ($salary['salary_amount'] ?? 0.0));
    $monthlyCtc = $salaryPeriodType === 'ANNUAL' ? ($inputAmount / 12.0) : $inputAmount;
    $monthlyCtc = $round2($monthlyCtc);

    // In this engine, Gross/Net are accepted as structure flags while using salary_amount as monthly base.
    if ($salaryStructureType === 'GROSS' || $salaryStructureType === 'NET') {
        $monthlyCtc = $round2($inputAmount);
    }

    // 2) Component breakdown
    $basicPercent = max(0.0, min(100.0, (float) ($salary['basic_percent'] ?? 40.0)));
    $basic = round($monthlyCtc * ($basicPercent / 100.0), 0);

    $hraLocation = strtoupper((string) ($salary['hra_location'] ?? 'NON_METRO'));
    $hraPercent = $hraLocation === 'METRO' ? 0.50 : 0.40;
    if (isset($salary['hra_percent']) && is_numeric($salary['hra_percent'])) {
        $hp = (float) $salary['hra_percent'];
        if ($hp > 0) {
            $hraPercent = $hp / 100.0;
        }
    }
    $hra = $round2($basic * $hraPercent);

    $otherFixed = isset($salary['other_fixed']) && is_array($salary['other_fixed']) ? $salary['other_fixed'] : [];
    $conv = max(0.0, (float) ($otherFixed['travel'] ?? 0.0));
    $med = max(0.0, (float) ($otherFixed['medical'] ?? 0.0));
    $cca = max(0.0, (float) ($otherFixed['cca'] ?? 0.0));
    $fixedAllowancesTotal = $round2($conv + $med + $cca);

    $residual = $round2($monthlyCtc - ($basic + $hra + $fixedAllowancesTotal));
    // If residual is negative, we might need to adjust, but for now we follow the logic.
    if ($residual < 0) {
        $residual = 0;
    }

    $bonus = max(0.0, (float) ($salary['bonus_fixed'] ?? 0.0));
    $loanDeduction = max(0.0, (float) ($salary['loan_advance_deduction'] ?? 0.0));
    $ptState = (string) ($salary['pt_state'] ?? 'Tamil Nadu');

    // 3) Attendance engine
    $totalDays = max(0, (int) ($attendance['total_working_days'] ?? 0));
    $presentDays = max(0, (int) ($attendance['present_days'] ?? 0));
    $paidLeaves = max(0, (int) ($attendance['paid_leaves'] ?? 0));
    $paidDays = $presentDays + $paidLeaves;
    if ($paidDays > $totalDays) {
        $paidDays = $totalDays;
    }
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

    $perDaySalary = $monthlyCtc / $totalDays;
    $attendanceSalary = $round2($perDaySalary * $paidDays);
    $lopDeduction = $round2($perDaySalary * $lopDays);

    // 4) Overtime engine (Ignored in lines but kept for calculation if needed? No, user said only 6 items)
    $workingHoursPerDay = max(1.0, (float) ($salary['working_hours_per_day'] ?? 8.0));
    $overtimeHours = max(0.0, (float) ($attendance['overtime_hours'] ?? 0.0));
    $overtimeMultiplier = max(0.0, (float) ($attendance['overtime_multiplier'] ?? ($salary['overtime_multiplier'] ?? 1.0)));
    $perHourSalary = $monthlyCtc / ($totalDays * $workingHoursPerDay);
    $overtimePay = 0.0; // Overtime ignored per user request

    // 5) Adjusted components (attendance applied)
    $adjustmentFactor = $paidDays / $totalDays;
    $adjBasic = $round2($basic * $adjustmentFactor);
    $adjHra = $round2($hra * $adjustmentFactor);
    $adjConv = $round2($conv * $adjustmentFactor);
    $adjMed = $round2($med * $adjustmentFactor);
    $adjCca = $round2($cca * $adjustmentFactor);
    $adjSpecial = $round2($residual * $adjustmentFactor);

    $gross = $round2($adjBasic + $adjHra + $adjConv + $adjMed + $adjCca + $adjSpecial);
    
    // 6) Deductions are removed per user request "these are the only needed"
    $pfEmployee = 0.0;
    $pfEmployer = 0.0;
    $esiEmployee = 0.0;
    $esiEmployer = 0.0;
    $pt = 0.0;
    $tds = 0.0;
    $deductions = 0.0;
    $net = $gross;

    // Build payslip lines (EXACTLY 6 items)
    $lines = [];
    $lines[] = ['EARNING', 'Basic', $adjBasic];
    $lines[] = ['EARNING', 'H.R.A', $adjHra];
    $lines[] = ['EARNING', 'Conv. Allowance', $adjConv];
    $lines[] = ['EARNING', 'Med. Allowance', $adjMed];
    $lines[] = ['EARNING', 'Spl. Allowance', $adjSpecial];
    $lines[] = ['EARNING', 'CCA', $adjCca];

    return [
        'workedDays' => $paidDays,
        'paidDays' => $paidDays,
        'lopDays' => $lopDays,
        'totalDays' => $totalDays,
        'monthlyCtc' => $monthlyCtc,
        'salaryStructureType' => $salaryStructureType,
        'salaryPeriodType' => $salaryPeriodType,
        'hraPercent' => $round2($hraPercent * 100.0),
        'gross' => $gross,
        'deductions' => $deductions,
        'net' => $net,
        'pf_employee' => $pfEmployee,
        'pf_employer' => $pfEmployer,
        'esi_employee' => $esiEmployee,
        'esi_employer' => $esiEmployer,
        'pt' => 0.0,
        'tds' => 0.0,
        'lop_deduction' => 0.0,
        'lines' => $lines,
    ];

}

