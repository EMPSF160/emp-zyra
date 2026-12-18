<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Number to Words converter (Indian System)
 */
function numToWords(float $amount): string
{
    $ones  = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
    $tens  = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];

    $int  = (int) floor($amount);
    $paise = (int) round(($amount - $int) * 100);

    $belowHundred = function (int $n, array $ones, array $tens) use (&$belowHundred): string {
        if ($n < 20)  return $ones[$n];
        return trim($tens[(int)($n/10)] . ' ' . $ones[$n%10]);
    };
    $belowThousand = function (int $n, array $ones, array $tens) use ($belowHundred): string {
        if ($n < 100) return $belowHundred($n, $ones, $tens);
        return $ones[(int)($n/100)] . ' Hundred' . ($n%100 ? ' ' . $belowHundred($n%100,$ones,$tens) : '');
    };

    if ($int === 0) return 'Zero Rupees Only';

    $parts = [];
    $crore = (int)floor($int / 10000000); $int %= 10000000;
    $lakh  = (int)floor($int / 100000);   $int %= 100000;
    $thou  = (int)floor($int / 1000);     $int %= 1000;
    $rem   = $int;

    if ($crore) $parts[] = $belowThousand($crore,$ones,$tens).' Crore';
    if ($lakh)  $parts[] = $belowThousand($lakh,$ones,$tens).' Lakh';
    if ($thou)  $parts[] = $belowThousand($thou,$ones,$tens).' Thousand';
    if ($rem)   $parts[] = $belowThousand($rem,$ones,$tens);

    $words = implode(' ', $parts);
    if ($paise) $words .= ' and ' . $belowHundred($paise,$ones,$tens) . ' Paise';
    return $words . ' only';
}

render_page('Payslip', function (): void {
    $user = auth_require_login();
    $pdo  = db();
    
    // 1. If no ID, show list
    $payslipId = $_GET['payslip_id'] ?? null;
    
    if ($payslipId === null) {
        $employeeId = ($user['role'] === 'EMPLOYEE') ? $user['employee_id'] : null;
        
        echo '<div class="page-header">';
        echo '<div><h1>Available Payslips</h1><p class="muted">Select a month to view details</p></div>';
        echo '</div>';
        
        try {
            if ($employeeId) {
                $stmt = $pdo->prepare('
                    SELECT p.id, p.generated_at, pr.period_start, pr.period_end, p.net_amount, p.status
                    FROM payslips p
                    JOIN payroll_runs pr ON pr.id = p.payroll_run_id
                    WHERE p.employee_id = ?
                    ORDER BY pr.period_start DESC
                ');
                $stmt->execute([$employeeId]);
            } else {
                echo '<div class="info-box">Please select an employee first to see their payslips.</div>';
                return;
            }
            
            $payslips = $stmt->fetchAll();
            if (!$payslips) {
                echo '<div class="info-box">No payslips found for your account.</div>';
            } else {
                echo '<div class="table-wrapper"><table><thead><tr>';
                echo '<th>Period</th><th>Generated</th><th>Net Amount</th><th>Action</th>';
                echo '</tr></thead><tbody>';
                foreach ($payslips as $p) {
                    $period = date('M Y', strtotime((string)$p['period_start']));
                    echo '<tr>';
                    echo '<td><strong>' . h($period) . '</strong></td>';
                    echo '<td>' . h((string)$p['generated_at']) . '</td>';
                    echo '<td>₹' . number_format((float)$p['net_amount'], 2) . '</td>';
                    echo '<td><a class="btn btn-sm" href="payslip-view.php?payslip_id=' . $p['id'] . '">View →</a></td>';
                    echo '</tr>';
                }
                echo '</tbody></table></div>';
            }
        } catch (Throwable $e) {
            echo '<div class="error">Error: ' . h($e->getMessage()) . '</div>';
        }
        return;
    }

    // 2. Load Specific Payslip
    try {
        $stmt = $pdo->prepare('
            SELECT ps.*,
                   e.employee_id, e.full_name, e.designation, e.department,
                   e.dob, e.date_of_joining, e.employment_type,
                   eb.bank_account_number,
                   pr.period_start, pr.period_end
            FROM payslips ps
            JOIN employees   e  ON e.employee_id  = ps.employee_id
            JOIN payroll_runs pr ON pr.id          = ps.payroll_run_id
            LEFT JOIN employee_bank_details eb ON eb.employee_id = ps.employee_id
            WHERE ps.id = ?
            LIMIT 1
        ');
        $stmt->execute([(int)$payslipId]);
        $ps = $stmt->fetch();
    } catch (Throwable $e) {
        echo '<div class="error">⚠️ DB error: '.h($e->getMessage()).'</div>'; return;
    }

    if (!$ps) { echo '<div class="error">⚠️ Payslip not found.</div>'; return; }

    // Access Control
    if ($user['role'] === 'EMPLOYEE') {
        if ((string)$user['employee_id'] !== (string)$ps['employee_id']) {
            http_response_code(403); echo '<div class="error">Access denied.</div>'; return;
        }
    }

    $net = (float)($ps['net_amount'] ?? 0);
    $isUploaded = ($ps['status'] ?? '') === 'UPLOADED';

    echo '<div style="display:flex;justify-content:flex-end;gap:10px;margin-bottom:20px;">';
    if ($isUploaded && !empty($ps['uploaded_file_path'])) {
        echo '<a class="btn" href="' . h($ps['uploaded_file_path']) . '" target="_blank">⬇ Open Uploaded File</a>';
    } else {
        echo '<button class="btn" onclick="window.print();">🖨️ Print Payslip</button>';
    }
    echo '<a class="btn secondary" href="dashboard-employee.php">Back</a>';
    echo '</div>';

    if ($isUploaded && !empty($ps['uploaded_file_path'])) {
        echo '<div class="card" style="text-align:center;">';
        echo '<h3>📄 Uploaded Payslip Image/PDF</h3>';
        $fp = $ps['uploaded_file_path'];
        $ext = strtolower(pathinfo($fp, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png'])) {
            echo '<img src="'.h($fp).'" style="max-width:100%; border-radius:8px; box-shadow:var(--shadow-md);"/>';
        } else {
            echo '<iframe src="'.h($fp).'" style="width:100%;height:800px;border:none;"></iframe>';
        }
        echo '</div>';
    } else {
        // GENERATED UI (Zyra Style)
        $monthLabel = date('F Y', strtotime((string)$ps['period_start']));
        ?>
        <style>
            @media print { .no-print, .topbar, .footer { display:none!important; } .container { width:100%!important; padding:0!important; margin:0!important; } }
            .payslip-container { position: relative; padding: 20px; }
            .payslip-box { 
                position: relative;
                max-width: 800px; 
                margin: 0 auto; 
                background: #fff; 
                border: 1px solid #000; 
                padding: 0; 
                font-family: Arial, sans-serif; 
                font-size: 13px; 
                color: #000; 
                overflow: hidden;
            }
            .ps-watermark {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 350px;
                height: 350px;
                background: url('logo.png') no-repeat center;
                background-size: contain;
                opacity: 0.1;
                z-index: 0;
                pointer-events: none;
            }
            .ps-content { position: relative; z-index: 1; }
            .ps-h { 
                padding: 20px; 
                display: flex; 
                justify-content: center; 
                align-items: center; 
                gap: 20px; 
                border-bottom: 2px solid #fff; /* matching image borderless look but with gap */
            }
            .ps-h img { width: 70px; height: 70px; }
            .ps-cname { font-size: 28px; font-weight: 800; color: #ff6a00; display: flex; flex-direction: column; line-height: 1; }
            .ps-ctag { font-size: 12px; font-style: italic; color: #333; font-weight: 400; margin-top: 5px; }
            
            .ps-title { 
                text-align: center; 
                font-weight: 700; 
                text-decoration: underline; 
                padding: 10px 0; 
                font-size: 14px;
            }
            
            .ps-grid { width: 100%; border-collapse: collapse; }
            .ps-grid td { border: 1px solid #000; padding: 6px 12px; height: 28px; }
            .ps-label { font-weight: 700; width: 25%; }
            
            .ps-table { width: 100%; border-collapse: collapse; margin-top: -1px; }
            .ps-table th { border: 1px solid #000; padding: 8px 12px; text-align: left; font-size: 13px; }
            .ps-table td { border: 1px solid #000; padding: 6px 12px; vertical-align: middle; height: 35px; }
            .ps-table tr td:first-child { width: 50px; text-align: center; }
            .ps-total { font-weight: 700; background: #fff; }
            
            .ps-net-salary { padding: 15px 12px; font-weight: 700; font-size: 14px; border-top: 1px solid #000; }
            .ps-disclaimer { text-align: center; font-size: 11px; font-weight: 700; padding: 15px 0; border-top: none; }
            .ps-footer-addr { 
                border-top: 2px dashed #000; 
                padding: 15px; 
                text-align: center; 
                font-size: 12px; 
                line-height: 1.5;
            }
            .ps-footer-addr strong { font-size: 16px; }
            .ps-footer-addr a { color: #000; text-decoration: underline; }
        </style>
        
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
        <script>
            function downloadPDF() {
                const element = document.getElementById('payslip-to-print');
                const opt = {
                    margin:       0.5,
                    filename:     'Payslip-<?= h((string)$ps['full_name']) ?>-<?= h($monthLabel) ?>.pdf',
                    image:        { type: 'jpeg', quality: 1.0 },
                    html2canvas:  { scale: 2, useCORS: true, logging: true },
                    jsPDF:        { unit: 'in', format: 'a4', orientation: 'portrait' }
                };
                html2pdf().set(opt).from(element).save();
            }
        </script>

        <div class="payslip-container">
            <div id="payslip-to-print" class="payslip-box">
                <div class="ps-watermark"></div>
                <div class="ps-content">
                    <div class="ps-h">
                        <img src="logo.png" style="width:280px; height:auto;" alt="Logo"/>
                    </div>
                    
                    <div class="ps-title">Pay Slip for the Month of <?= h($monthLabel) ?></div>
                    
                    <table class="ps-grid">
                        <?php
                        // Paid Days Calculation
                        $pPaid = 0;
                        try {
                            $sp = $pdo->prepare('SELECT present_days, paid_leaves FROM employee_attendance_periods WHERE employee_id = ? AND payroll_run_id = ?');
                            $sp->execute([(string)$ps['employee_id'], (int)$ps['payroll_run_id']]);
                            $rowP = $sp->fetch() ?: [];
                            $pPaid = (int)($rowP['present_days'] ?? 0) + (int)($rowP['paid_leaves'] ?? 0);
                        } catch (Throwable $e) {}
                        if ($pPaid <= 0) $pPaid = 31; // Fallback to 31 as seen in image
                        ?>
                        <?php
                        $formatDateWithOrdinal = function (?string $ymd): string {
                            if (!$ymd) return '';
                            try {
                                $dt = new DateTime($ymd);
                                $day = (int)$dt->format('j');
                                $suffix = 'th';
                                if (!in_array($day, [11, 12, 13])) {
                                    switch ($day % 10) {
                                        case 1: $suffix = 'st'; break;
                                        case 2: $suffix = 'nd'; break;
                                        case 3: $suffix = 'rd'; break;
                                    }
                                }
                                return $day . $suffix . ' ' . $dt->format('F Y');
                            } catch (Throwable $e) { return $ymd; }
                        };
                        ?>
                        <tr>
                            <td class="ps-label">Employee Name:</td>
                            <td><strong><?= h(strtoupper((string)$ps['full_name'])) ?></strong></td>
                            <td class="ps-label">Employee Code:</td>
                            <td><strong><?= h((string)$ps['employee_id']) ?></strong></td>
                        </tr>
                        <tr>
                            <td class="ps-label">Designation:</td>
                            <td><strong><?= h(strtoupper((string)$ps['designation'])) ?></strong></td>
                            <td class="ps-label">Date of Birth:</td>
                            <td><?= h($formatDateWithOrdinal($ps['dob'])) ?></td>
                        </tr>
                        <tr>
                            <td class="ps-label">Date of Joining:</td>
                            <td><?= h($formatDateWithOrdinal($ps['date_of_joining'])) ?></td>
                            <td class="ps-label">Paid Days:</td>
                            <td><?= $pPaid ?></td>
                        </tr>
                        <tr>
                            <td class="ps-label">Department:</td>
                            <td><?= h((string)$ps['department']) ?></td>
                            <td class="ps-label">Bank A/C:</td>
                            <td>— HIDDEN —</td>
                        </tr>
                    </table>

                    <table class="ps-table">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Earnings Details</th>
                                <th style="text-align:right;">Amount(INR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $lines = [];
                            try {
                                $sl = $pdo->prepare('SELECT name, amount FROM payslip_lines WHERE payslip_id = ? ORDER BY id ASC');
                                $sl->execute([(int)$ps['id']]);
                                $lines = $sl->fetchAll();
                            } catch (Throwable $e) {}
                            
                            $totalEarnings = 0;
                            for ($i = 0; $i < 6; $i++) {
                                $name = $lines[$i]['name'] ?? '&nbsp;';
                                $amount = '';
                                if (isset($lines[$i]['amount'])) {
                                    $amount = number_format((float)$lines[$i]['amount'], 0, '', '');
                                    $totalEarnings += (float)$lines[$i]['amount'];
                                }
                                echo "<tr><td>" . ($i + 1) . "</td><td>" . h($name) . "</td><td style='text-align:right;'>" . ($amount ? $amount : '') . "</td></tr>";
                            }
                            ?>
                            <tr class="ps-total">
                                <td></td>
                                <td>Total</td>
                                <td style="text-align:right;"><?= number_format($totalEarnings, 0, '', '') ?></td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="ps-net-salary">
                        Net Salary Payable : Rs.<?= number_format($net, 0, '', ',') ?> /- (<?= h(numToWords($net)) ?>).
                    </div>
                    
                    <div class="ps-disclaimer">
                        THIS IS COMPUTER GENERATED DOCUMENT, THERE IS NO SIGNATURE REQUIRED.
                    </div>
                    
                    <div class="ps-footer-addr">
                        <strong>ZYRA</strong><br/>
                        TVT BABA TEMPLE · 712, Tiruvottiyur High Road, Ambattur
                    </div>
                </div>
            </div>
        </div>
        
        <script>
            // Update the Print button to use our PDF generator
            document.querySelectorAll('button').forEach(btn => {
                if (btn.innerText.includes('Print Payslip')) {
                    btn.innerHTML = '📄 Download PDF';
                    btn.onclick = downloadPDF;
                }
            });
        </script>
        <?php
    }
});
