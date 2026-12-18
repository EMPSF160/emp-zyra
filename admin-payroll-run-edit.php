<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/payroll.php';
require_once __DIR__ . '/src/payslip_docx.php';

render_page('Payroll Run — Salary & Attendance', function (): void {
    $user      = rbac_require_roles(['MD', 'HR']);
    $pdo       = db();
    $error     = null;
    $success   = null;

    $runId    = v_required($_GET['run_id'] ?? null, 'run_id');
    $runIdInt = (int) $runId;

    // Load run
    $run = null;
    try {
        if ($user['role'] === 'HR') {
            $stmt = $pdo->prepare('SELECT * FROM payroll_runs WHERE id = ? AND created_by_user_id = ? LIMIT 1');
            $stmt->execute([$runIdInt, (int) $user['id']]);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM payroll_runs WHERE id = ? LIMIT 1');
            $stmt->execute([$runIdInt]);
        }
        $run = $stmt->fetch() ?: null;
        if (!$run) { echo '<div class="error">⚠️ Payroll run not found or access denied.</div>'; return; }
    } catch (Throwable $e) {
        echo '<div class="error">⚠️ DB error: ' . h($e->getMessage()) . '</div>'; return;
    }

    $periodStart = (string) ($run['period_start'] ?? '');
    $periodEnd   = (string) ($run['period_end']   ?? '');
    $runStatus   = (string) ($run['status']        ?? 'DRAFT');

    // Load employees
    $employees = [];
    try {
        if ($user['role'] === 'HR') {
            $stmt = $pdo->prepare('SELECT employee_id, full_name FROM employees WHERE created_by_user_id = ? ORDER BY created_at DESC');
            $stmt->execute([(int) $user['id']]);
        } else {
            $stmt = $pdo->query('SELECT employee_id, full_name FROM employees ORDER BY created_at DESC');
        }
        $employees = $stmt->fetchAll();
    } catch (Throwable $e) {
        echo '<div class="error">⚠️ ' . h($e->getMessage()) . '</div>'; return;
    }

    // Prefill
    $salaryByEmp = $attendanceByEmp = [];
    try {
        $stmt = $pdo->prepare('SELECT * FROM employee_salary_periods WHERE payroll_run_id = ?');
        $stmt->execute([$runIdInt]);
        foreach ($stmt->fetchAll() as $r) { $salaryByEmp[(string)($r['employee_id'] ?? '')] = $r; }
        $stmt = $pdo->prepare('SELECT * FROM employee_attendance_periods WHERE payroll_run_id = ?');
        $stmt->execute([$runIdInt]);
        foreach ($stmt->fetchAll() as $r) { $attendanceByEmp[(string)($r['employee_id'] ?? '')] = $r; }
    } catch (Throwable $e) { /* fresh run */ }

    $nv = fn(array $a, string $k, mixed $d): mixed => (array_key_exists($k, $a) && $a[$k] !== null && $a[$k] !== '') ? $a[$k] : $d;

    // ── HANDLE POST ───────────────────────────────────────────────────────
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            csrf_verify();
            if ($runStatus === 'FINALIZED') {
                throw new InvalidArgumentException('This payroll run is already FINALIZED.');
            }
            $postedEmp = $_POST['emp'] ?? [];
            if (!is_array($postedEmp) || count($postedEmp) === 0) {
                throw new InvalidArgumentException('No employee inputs found.');
            }

            $pdo->beginTransaction();

            foreach ($postedEmp as $empId => $fields) {
                $empIdStr = (string) $empId;
                if ($empIdStr === '') continue;
                $salary     = $fields['salary']     ?? [];
                $attendance = $fields['attendance'] ?? [];

                $department          = v_str($salary['department'] ?? null);
                $salaryStructureType = strtoupper(v_str($salary['salary_structure_type'] ?? 'CTC'));
                if (!in_array($salaryStructureType, ['CTC','GROSS','NET'], true)) throw new InvalidArgumentException('Invalid salary structure type.');
                $salaryPeriodType    = strtoupper(v_str($salary['salary_period_type'] ?? 'MONTHLY'));
                if (!in_array($salaryPeriodType, ['MONTHLY','ANNUAL'], true)) throw new InvalidArgumentException('Invalid salary period type.');

                $salaryAmount = v_decimal_nonneg(($r = v_str($salary['salary_amount'] ?? null)) !== '' ? $r : '0', 'salary_amount');
                $basicPercent = v_decimal_nonneg(($r = v_str($salary['basic_percent']  ?? null)) !== '' ? $r : '40', 'basic_percent');
                if ($basicPercent <= 0 || $basicPercent > 100) throw new InvalidArgumentException('Basic % must be 1–100.');

                $hraLocation = strtoupper(v_str($salary['hra_location'] ?? 'NON_METRO'));
                if (!in_array($hraLocation, ['METRO','NON_METRO'], true)) throw new InvalidArgumentException('Invalid HRA location.');

                $travel   = v_decimal_nonneg(($r = v_str($salary['travel_allowance']  ?? null)) !== '' ? $r : '1600', 'travel_allowance');
                $medical  = v_decimal_nonneg(($r = v_str($salary['medical_allowance'] ?? null)) !== '' ? $r : '1250', 'medical_allowance');
                $cca      = v_decimal_nonneg(($r = v_str($salary['cca_allowance']     ?? null)) !== '' ? $r : '0',    'cca_allowance');
                $ptState  = v_str($salary['pt_state'] ?? 'Tamil Nadu');
                $otMult   = v_decimal_nonneg(v_str($attendance['overtime_multiplier'] ?? ($salary['overtime_multiplier'] ?? '1')), 'overtime_multiplier');
                $wkHrs    = v_decimal_nonneg(v_str($salary['working_hours_per_day'] ?? '8'), 'working_hours_per_day');
                if ($wkHrs <= 0) throw new InvalidArgumentException('Working hours must be > 0.');

                $totalWD   = max(0, (int) v_str($attendance['total_working_days'] ?? '0'));
                $presentD  = v_decimal_nonneg(v_str($attendance['present_days']   ?? '0'), 'present_days');
                $paidL     = v_decimal_nonneg(v_str($attendance['paid_leaves']    ?? '0'), 'paid_leaves');
                $unpaidL   = v_decimal_nonneg(v_str($attendance['unpaid_leaves']  ?? '0'), 'unpaid_leaves');
                $otHours   = v_decimal_nonneg(v_str($attendance['overtime_hours'] ?? '0'), 'overtime_hours');

                if ($totalWD <= 0) throw new InvalidArgumentException('Total working days must be > 0 for ' . $empIdStr);
                if (($presentD + $paidL) > $totalWD) throw new InvalidArgumentException('Present days + paid leaves cannot exceed total working days for ' . $empIdStr);

                $pdo->prepare('INSERT INTO employee_salary_periods(employee_id,payroll_run_id,department,salary_structure_type,salary_period_type,salary_amount,basic_percent,hra_location,travel_allowance,medical_allowance,cca_allowance,loan_advance_deduction,bonus_fixed,pt_state,overtime_multiplier,working_hours_per_day) VALUES(?,?,?,?,?,?,?,?,?,?,?,0,0,?,?,?) ON DUPLICATE KEY UPDATE department=VALUES(department),salary_structure_type=VALUES(salary_structure_type),salary_period_type=VALUES(salary_period_type),salary_amount=VALUES(salary_amount),basic_percent=VALUES(basic_percent),hra_location=VALUES(hra_location),travel_allowance=VALUES(travel_allowance),medical_allowance=VALUES(medical_allowance),cca_allowance=VALUES(cca_allowance),loan_advance_deduction=0,bonus_fixed=0,pt_state=VALUES(pt_state),overtime_multiplier=VALUES(overtime_multiplier),working_hours_per_day=VALUES(working_hours_per_day)')
                    ->execute([$empIdStr,$runIdInt,$department,$salaryStructureType,$salaryPeriodType,$salaryAmount,$basicPercent,$hraLocation,$travel,$medical,$cca,$ptState,$otMult,$wkHrs]);

                $pdo->prepare('INSERT INTO employee_attendance_periods(employee_id,payroll_run_id,total_working_days,present_days,paid_leaves,unpaid_leaves,overtime_hours,overtime_multiplier) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE total_working_days=VALUES(total_working_days),present_days=VALUES(present_days),paid_leaves=VALUES(paid_leaves),unpaid_leaves=VALUES(unpaid_leaves),overtime_hours=VALUES(overtime_hours),overtime_multiplier=VALUES(overtime_multiplier)')
                    ->execute([$empIdStr,$runIdInt,$totalWD,(int)$presentD,(int)$paidL,(int)$unpaidL,$otHours,$otMult]);
            }

            $pdo->prepare('UPDATE payroll_runs SET status=\'FINALIZED\' WHERE id=?')->execute([$runIdInt]);
            $pdo->prepare('DELETE FROM payslip_lines WHERE payslip_id IN (SELECT id FROM payslips WHERE payroll_run_id=?)')->execute([$runIdInt]);
            $pdo->prepare('DELETE FROM payslips WHERE payroll_run_id=?')->execute([$runIdInt]);

            $generatedIds = [];
            foreach ($postedEmp as $empId => $fields) {
                $empIdStr   = (string) $empId;
                if ($empIdStr === '') continue;
                $salary     = $fields['salary']     ?? [];
                $attendance = $fields['attendance'] ?? [];

                $salaryPayload = [
                    'department'           => v_str($salary['department'] ?? ''),
                    'salary_structure_type'=> strtoupper(v_str($salary['salary_structure_type'] ?? 'CTC')),
                    'salary_period_type'   => strtoupper(v_str($salary['salary_period_type'] ?? 'MONTHLY')),
                    'salary_amount'        => v_decimal_nonneg(v_str($salary['salary_amount'] ?? '0'), 'sa'),
                    'basic_percent'        => v_decimal_nonneg(v_str($salary['basic_percent'] ?? '40'), 'bp'),
                    'hra_location'         => strtoupper(v_str($salary['hra_location'] ?? 'NON_METRO')),
                    'other_fixed'          => ['travel' => v_decimal_nonneg(($r = v_str($salary['travel_allowance'] ?? null)) !== '' ? $r : '1600','t'), 'medical' => v_decimal_nonneg(($r = v_str($salary['medical_allowance'] ?? null)) !== '' ? $r : '1250','m'), 'cca' => v_decimal_nonneg(($r = v_str($salary['cca_allowance'] ?? null)) !== '' ? $r : '0','c')],
                    'loan_advance_deduction'=> 0,
                    'bonus_fixed'          => 0,
                    'pt_state'             => v_str($salary['pt_state'] ?? 'Tamil Nadu'),
                    'overtime_multiplier'  => v_decimal_nonneg(v_str($attendance['overtime_multiplier'] ?? '1'), 'otm'),
                    'working_hours_per_day'=> v_decimal_nonneg(v_str($salary['working_hours_per_day'] ?? '8'), 'whd'),
                ];
                $attendancePayload = [
                    'total_working_days'  => (int) v_str($attendance['total_working_days'] ?? '0'),
                    'present_days'        => (int) v_decimal_nonneg(v_str($attendance['present_days']   ?? '0'), 'pd'),
                    'paid_leaves'         => (int) v_decimal_nonneg(v_str($attendance['paid_leaves']    ?? '0'), 'pl'),
                    'unpaid_leaves'       => (int) v_decimal_nonneg(v_str($attendance['unpaid_leaves']  ?? '0'), 'ul'),
                    'overtime_hours'      => v_decimal_nonneg(v_str($attendance['overtime_hours'] ?? '0'), 'oth'),
                    'overtime_multiplier' => v_decimal_nonneg(v_str($attendance['overtime_multiplier'] ?? (string)$salaryPayload['overtime_multiplier']), 'otma'),
                ];

                $computed   = payroll_compute_payslip($salaryPayload, $attendancePayload);
                $gross      = (float) ($computed['gross']      ?? 0);
                $deductions = (float) ($computed['deductions'] ?? 0);
                $net        = (float) ($computed['net']        ?? 0);

                $pdo->prepare('INSERT INTO payslips(employee_id,payroll_run_id,gross_amount,deductions_amount,net_amount,status) VALUES(?,?,?,?,?,\'GENERATED\')')
                    ->execute([$empIdStr, $runIdInt, $gross, $deductions, $net]);
                $payslipId = (int) $pdo->lastInsertId();

                $lineInsert = $pdo->prepare('INSERT INTO payslip_lines(payslip_id,line_type,name,amount) VALUES(?,?,?,?)');
                foreach (($computed['lines'] ?? []) as $line) {
                    $lt = (string)($line[0] ?? ''); $nm = (string)($line[1] ?? ''); $am = (float)($line[2] ?? 0);
                    if ($lt === '' || $nm === '') continue;
                    $lineInsert->execute([$payslipId, $lt, $nm, $am]);
                }
                $generatedIds[] = $payslipId;
            }

            $pdo->commit();

            $docxOk = 0;
            foreach ($generatedIds as $pid) {
                try { payslip_generate_docx((int)$pid); $docxOk++; } catch (Throwable $e) { /* per-emp ok */ }
            }
            $success = '✅ Payroll finalized! ' . count($generatedIds) . ' payslip(s) generated. DOCX files: ' . $docxOk . '.';
            $runStatus = 'FINALIZED';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        }
    }

    // ── UI ────────────────────────────────────────────────────────────────
    echo '<div class="breadcrumb">';
    echo '<a href="admin-employee-list.php">← Employees</a>';
    echo '<span class="breadcrumb-sep">/</span>';
    echo '<a href="admin-payroll-run.php">Payroll Runs</a>';
    echo '<span class="breadcrumb-sep">/</span>';
    echo '<span>Run #' . h((string)$runIdInt) . '</span>';
    echo '</div>';

    echo '<div class="page-header">';
    echo '<div>';
    echo '<div class="section-label">Payroll Management</div>';
    echo '<h1>Salary & Attendance Entry</h1>';
    echo '<div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:8px;">';
    echo '<span style="background:var(--blue-50);color:var(--blue-700);border:1px solid var(--blue-100);padding:4px 12px;border-radius:100px;font-size:13px;font-weight:600;">📅 ' . h($periodStart) . ' → ' . h($periodEnd) . '</span>';
    $statusColor = $runStatus === 'FINALIZED' ? 'badge-green' : 'badge-blue';
    echo '<span class="badge ' . $statusColor . '" style="font-size:13px;">' . h($runStatus) . '</span>';
    echo '<span style="background:var(--gray-100);color:var(--gray-600);border:1px solid var(--gray-200);padding:4px 12px;border-radius:100px;font-size:13px;">Run ID: #' . h((string)$runIdInt) . '</span>';
    echo '</div></div>';
    echo '<div class="page-header-actions">';
    echo '<a class="btn secondary" href="admin-payroll-run.php">← All Runs</a>';
    echo '</div></div>';

    if ($error)   echo '<div class="error">⚠️ ' . h($error) . '</div>';
    if ($success) echo '<div class="success" style="font-size:1rem;font-weight:600;">' . h($success) . '</div>';

    if ($runStatus === 'FINALIZED') {
        echo '<div class="card blue-soft" style="text-align:center;padding:40px;">';
        echo '<div style="font-size:3rem;margin-bottom:12px;">✅</div>';
        echo '<h3 style="font-size:1.25rem;border:none;padding:0;margin-bottom:8px;">Payroll Run Finalized</h3>';
        echo '<p style="color:var(--text-muted);margin-bottom:20px;">This run has been completed and payslips are generated. Employees can download their payslips.</p>';
        echo '<a class="btn" href="admin-employee-list.php">View Employees →</a>';
        echo '</div>';
        return;
    }

    echo '<div class="info-box" style="margin-bottom:20px;">';
    echo '<strong>ℹ️ How to use:</strong> Fill in salary and attendance for each employee below. <em>Worked Days = Present Days + Paid Leaves.</em> Payroll is prorated using Total Working Days.';
    echo '</div>';

    echo '<form method="post">';
    echo '<input type="hidden" name="' . h(csrf_input_name()) . '" value="' . h(csrf_token()) . '"/>';

    if (!$employees) {
        echo '<div class="card" style="text-align:center;padding:40px;">';
        echo '<div style="font-size:3rem;margin-bottom:12px;">👥</div>';
        echo '<p style="color:var(--text-muted);">No employees found. Register employees first.</p>';
        echo '<a class="btn" href="register-employee.php">Register Employee</a>';
        echo '</div>';
    } else {
        foreach ($employees as $emp) {
            $empId   = (string)($emp['employee_id'] ?? '');
            $empName = (string)($emp['full_name']   ?? '');
            if ($empId === '') continue;

            $sal = (isset($salaryByEmp[$empId]) && is_array($salaryByEmp[$empId])) ? $salaryByEmp[$empId] : [];
            $att = (isset($attendanceByEmp[$empId]) && is_array($attendanceByEmp[$empId])) ? $attendanceByEmp[$empId] : [];

            $dept     = (string) $nv($sal, 'department',           '');
            $sst      = (string) $nv($sal, 'salary_structure_type', 'CTC');
            if ($sst === 'MONTHLY') $sst = 'CTC';
            $spt      = (string) $nv($sal, 'salary_period_type',   'MONTHLY');
            $salAmt   = (string) $nv($sal, 'salary_amount',         '0');
            $basicPct = (string) $nv($sal, 'basic_percent',         '40');
            $hraLoc   = (string) $nv($sal, 'hra_location',          'NON_METRO');
            $travel   = (string) $nv($sal, 'travel_allowance',      '0');
            $medical  = (string) $nv($sal, 'medical_allowance',     '0');
            $cca      = (string) $nv($sal, 'cca_allowance',         '0');
            $ptState  = (string) $nv($sal, 'pt_state',              'Tamil Nadu');
            $otMulS   = (string) $nv($sal, 'overtime_multiplier',   '1.00');
            $wkHrs    = (string) $nv($sal, 'working_hours_per_day', '8');

            $totalWD  = (string) $nv($att, 'total_working_days', '30');
            $presentD = (string) $nv($att, 'present_days',       '30');
            $paidL    = (string) $nv($att, 'paid_leaves',         '0');
            $unpaidL  = (string) $nv($att, 'unpaid_leaves',       '0');
            $otHrs    = (string) $nv($att, 'overtime_hours',      '0');
            $otMulA   = (string) $nv($att, 'overtime_multiplier',  $otMulS);

            $initial = mb_strtoupper(mb_substr($empName, 0, 1));

            echo '<div class="card animate-fade-up" style="margin-bottom:20px;">';
            // Employee header
            echo '<div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid var(--gray-100);">';
            echo '<div style="width:44px;height:44px;background:var(--blue-600);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.1rem;font-weight:800;flex-shrink:0;">' . h($initial) . '</div>';
            echo '<div>';
            echo '<div style="font-size:1rem;font-weight:700;color:var(--text);">' . h($empName) . '</div>';
            echo '<div style="font-size:12px;color:var(--text-muted);font-family:monospace;">' . h($empId) . '</div>';
            echo '</div>';
            echo '</div>';

            echo '<input type="hidden" name="emp[' . h($empId) . '][employee_id]" value="' . h($empId) . '"/>';

            echo '<div class="grid-2" style="gap:16px;">';

            // ── SALARY ──────────────────────────────────────────
            echo '<div>';
            echo '<div class="section-label" style="margin-bottom:12px;">💵 Salary Configuration</div>';

            echo '<div class="grid-2" style="gap:12px;">';
            echo '<div>';
            echo '<label>Department</label>';
            echo '<input name="emp[' . h($empId) . '][salary][department]" value="' . h($dept) . '" placeholder="e.g. Engineering"/>';
            echo '</div>';
            echo '<div>';
            echo '<label>PT State</label>';
            echo '<input name="emp[' . h($empId) . '][salary][pt_state]" value="' . h($ptState) . '" placeholder="Tamil Nadu"/>';
            echo '</div>';
            echo '</div>';

            echo '<div class="grid-2" style="gap:12px;margin-top:12px;">';
            echo '<div><label>Salary Structure Type</label>';
            echo '<select name="emp[' . h($empId) . '][salary][salary_structure_type]">';
            foreach (['CTC' => 'CTC', 'GROSS' => 'Gross', 'NET' => 'Net'] as $v => $l) {
                echo '<option value="' . $v . '"' . ($sst === $v ? ' selected' : '') . '>' . $l . '</option>';
            }
            echo '</select></div>';

            echo '<div><label>Salary Period</label>';
            echo '<select name="emp[' . h($empId) . '][salary][salary_period_type]">';
            echo '<option value="MONTHLY"' . ($spt === 'MONTHLY' ? ' selected' : '') . '>Monthly</option>';
            echo '<option value="ANNUAL"'  . ($spt === 'ANNUAL'  ? ' selected' : '') . '>Annual</option>';
            echo '</select></div>';
            echo '</div>';

            echo '<div class="grid-2" style="gap:12px;margin-top:12px;">';
            echo '<div><label>Salary Amount (₹)</label>';
            echo '<input name="emp[' . h($empId) . '][salary][salary_amount]" type="number" step="0.01" min="0" value="' . h($salAmt) . '" placeholder="0.00"/></div>';

            echo '<div><label>Basic % of Gross</label>';
            echo '<input name="emp[' . h($empId) . '][salary][basic_percent]" type="number" step="0.01" min="1" max="100" value="' . h($basicPct) . '"/></div>';
            echo '</div>';

            echo '<div style="margin-top:12px;"><label>HRA Location</label>';
            echo '<select name="emp[' . h($empId) . '][salary][hra_location]">';
            echo '<option value="NON_METRO"' . ($hraLoc === 'NON_METRO' ? ' selected' : '') . '>Non-Metro (40%)</option>';
            echo '<option value="METRO"'     . ($hraLoc === 'METRO'     ? ' selected' : '') . '>Metro (50%)</option>';
            echo '</select></div>';

            echo '<div class="grid-2" style="gap:12px;margin-top:12px;">';
            echo '<div><label>Conv. Allowance (₹)</label><input name="emp[' . h($empId) . '][salary][travel_allowance]"  type="number" step="0.01" min="0" value="' . h($travel)  . '"/></div>';
            echo '<div><label>Medical Allowance (₹)</label><input name="emp[' . h($empId) . '][salary][medical_allowance]" type="number" step="0.01" min="0" value="' . h($medical) . '"/></div>';
            echo '</div>';

            echo '<div class="grid-2" style="gap:12px;margin-top:12px;">';
            echo '<div><label>CCA Allowance (₹)</label><input name="emp[' . h($empId) . '][salary][cca_allowance]"       type="number" step="0.01" min="0" value="' . h($cca)    . '"/></div>';
            echo '<div><label>Working Hrs/Day</label><input name="emp[' . h($empId) . '][salary][working_hours_per_day]" type="number" step="0.01" min="1" value="' . h($wkHrs)  . '"/></div>';
            echo '</div>';
            echo '</div>'; // salary col

            // ── ATTENDANCE ──────────────────────────────────────
            echo '<div>';
            echo '<div class="section-label" style="margin-bottom:12px;">📅 Attendance Details</div>';

            echo '<div class="grid-2" style="gap:12px;">';
            echo '<div><label>Total Working Days</label><input name="emp[' . h($empId) . '][attendance][total_working_days]" type="number" step="1" min="1" value="' . h($totalWD)  . '"/></div>';
            echo '<div><label>Present Days</label><input       name="emp[' . h($empId) . '][attendance][present_days]"       type="number" step="1" min="0" value="' . h($presentD) . '"/></div>';
            echo '</div>';

            echo '<div class="grid-2" style="gap:12px;margin-top:12px;">';
            echo '<div><label>Paid Leaves</label><input    name="emp[' . h($empId) . '][attendance][paid_leaves]"    type="number" step="1" min="0" value="' . h($paidL)  . '"/></div>';
            echo '<div><label>Unpaid / LOP</label><input   name="emp[' . h($empId) . '][attendance][unpaid_leaves]"  type="number" step="1" min="0" value="' . h($unpaidL) . '"/></div>';
            echo '</div>';

            echo '<div class="grid-2" style="gap:12px;margin-top:12px;">';
            echo '<div><label>Overtime Hours</label><input      name="emp[' . h($empId) . '][attendance][overtime_hours]"       type="number" step="0.01" min="0" value="' . h($otHrs)  . '"/></div>';
            echo '<div><label>Overtime Multiplier</label><input name="emp[' . h($empId) . '][attendance][overtime_multiplier]"  type="number" step="0.01" min="0" value="' . h($otMulA) . '"/></div>';
            echo '</div>';

            // Attendance summary box
            echo '<div style="margin-top:16px;background:var(--blue-50);border:1px solid var(--blue-100);border-radius:10px;padding:14px;">';
            echo '<div style="font-size:12px;font-weight:700;color:var(--blue-700);text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Calculation Preview</div>';
            echo '<div style="font-size:13px;color:var(--text-light);">Worked Days = Present Days + Paid Leaves</div>';
            echo '<div style="font-size:13px;color:var(--text-light);margin-top:4px;">LOP Days reduce prorated salary</div>';
            echo '</div>';
            echo '</div>'; // attendance col

            echo '</div>'; // grid-2
            echo '</div>'; // card
        }

        echo '<div style="position:sticky;bottom:0;background:var(--white);border-top:2px solid var(--blue-200);padding:16px 0;margin-top:8px;z-index:10;">';
        echo '<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">';
        echo '<div>';
        echo '<p style="margin:0;font-weight:700;color:var(--text);">Ready to finalize?</p>';
        echo '<p style="margin:4px 0 0;font-size:13px;color:var(--text-muted);">This will generate payslips for all ' . count($employees) . ' employee(s) above.</p>';
        echo '</div>';
        echo '<button class="btn" type="submit" style="padding:14px 28px;font-size:1rem;">⚡ Finalize & Generate Payslips</button>';
        echo '</div></div>';
    }

    echo '</form>';
});
