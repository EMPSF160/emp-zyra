<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function payslip_docx_template_path(): string
{
    // This helper lives in src/, templates live in project root.
    // Use `template.docx` when it looks compatible with our replacer; otherwise fall back.
    $root = dirname(__DIR__);
    $template = $root . DIRECTORY_SEPARATOR . 'template.docx';
    $ram = $root . DIRECTORY_SEPARATOR . 'Ram pay slip.docx';

    if (!file_exists($template) || !class_exists('ZipArchive')) {
        return $ram;
    }

    $zip = new ZipArchive();
    try {
        if ($zip->open($template) !== true) {
            return $ram;
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (!is_string($xml) || $xml === '') {
            return $ram;
        }

        // Heuristic: our code expects the template to contain these label needles.
        if (strpos($xml, 'Basic') !== false && strpos($xml, 'Net Salary') !== false) {
            return $template;
        }
    } catch (Throwable $e) {
        // Fall back silently.
    }

    return $ram;
}

function payslip_docx_output_path(int $payslipId): string
{
    $outDir = UPLOAD_DIR . DIRECTORY_SEPARATOR . 'payslips';
    if (!is_dir($outDir) && !mkdir($outDir, 0775, true) && !is_dir($outDir)) {
        throw new RuntimeException('Unable to create payslip output folder.');
    }
    return $outDir . DIRECTORY_SEPARATOR . 'payslip_' . $payslipId . '.docx';
}

function payslip_generate_docx(int $payslipId): string
{
    $pdo = db();

    $stmt = $pdo->prepare('
        SELECT p.*, e.employee_id, e.full_name, e.created_by_user_id, e.employment_type, e.dob
        FROM payslips p
        JOIN employees e ON e.employee_id = p.employee_id
        WHERE p.id = ?
        LIMIT 1
    ');
    $stmt->execute([$payslipId]);
    $payslip = $stmt->fetch();
    if (!$payslip) {
        throw new RuntimeException('Payslip not found.');
    }

    $employeeId = (string) ($payslip['employee_id'] ?? '');
    $employeeName = (string) ($payslip['full_name'] ?? '');
    $employeeDob = (string) ($payslip['dob'] ?? '');

    $formatDobWithOrdinal = function (string $ymd): string {
        // Expected YYYY-MM-DD
        $ymd = trim($ymd);
        if ($ymd === '') return '';
        try {
            $dt = new DateTimeImmutable($ymd);
        } catch (Throwable $e) {
            return '';
        }
        $day = (int) $dt->format('j');
        $suffix = 'th';
        if ($day % 100 < 11 || $day % 100 > 13) {
            switch ($day % 10) {
                case 1:
                    $suffix = 'st';
                    break;
                case 2:
                    $suffix = 'nd';
                    break;
                case 3:
                    $suffix = 'rd';
                    break;
            }
        }
        $month = $dt->format('F');
        $year = $dt->format('Y');
        return $day . $suffix . ' ' . $month . ' ' . $year;
    };

    $dobHuman = $formatDobWithOrdinal($employeeDob);

    $stmt = $pdo->prepare('
        SELECT name, amount
        FROM payslip_lines
        WHERE payslip_id = ?
        ORDER BY id ASC
    ');
    $stmt->execute([(int) $payslipId]);
    $lines = $stmt->fetchAll();

    $amountByName = [];
    foreach ($lines as $l) {
        $name = (string) ($l['name'] ?? '');
        $amountByName[$name] = (float) ($l['amount'] ?? 0);
    }

    $basic = (float) ($amountByName['Basic'] ?? 0);
    $hra = (float) ($amountByName['H.R.A'] ?? 0);
    $conv = (float) ($amountByName['Conv. Allowance'] ?? 0);
    $med = (float) ($amountByName['Med. Allowance'] ?? 0);
    $spl = (float) ($amountByName['Spl. Allowance'] ?? 0);
    $cca = (float) ($amountByName['CCA'] ?? 0);

    $net = (float) ($payslip['net_amount'] ?? 0);

    // Context for header fields (month, paid days, LOP, PAN, A/C no)
    $payrollRunId = (int) ($payslip['payroll_run_id'] ?? 0);
    $periodStart = null;
    try {
        $sRun = $pdo->prepare('SELECT period_start FROM payroll_runs WHERE id = ? LIMIT 1');
        $sRun->execute([$payrollRunId]);
        $rowRun = $sRun->fetch() ?: [];
        $periodStart = (string) ($rowRun['period_start'] ?? '');
    } catch (Throwable $e) {
        // Ignore and keep month empty.
    }
    $monthText = '';
    if ($periodStart !== '') {
        try {
            $monthText = date('F Y', (new DateTimeImmutable($periodStart))->getTimestamp());
        } catch (Throwable $e) {
            $monthText = '';
        }
    }

    // Attendance (paid days + LOP days)
    $paidDays = 0;
    $lopDays = 0;
    try {
        $sAtt = $pdo->prepare('
            SELECT present_days, paid_leaves, unpaid_leaves
            FROM employee_attendance_periods
            WHERE employee_id = ? AND payroll_run_id = ?
            LIMIT 1
        ');
        $sAtt->execute([$employeeId, $payrollRunId]);
        $att = $sAtt->fetch() ?: [];
        $presentDays = (int) ($att['present_days'] ?? 0);
        $paidLeaves = (int) ($att['paid_leaves'] ?? 0);
        $unpaidLeaves = (int) ($att['unpaid_leaves'] ?? 0);
        $paidDays = $presentDays + $paidLeaves;
        $lopDays = $unpaidLeaves;
    } catch (Throwable $e) {
        // Ignore
    }

    $department = '';
    // New model: department is stored per payroll run in employee_salary_periods.
    $stmt = $pdo->prepare('
        SELECT department
        FROM employee_salary_periods
        WHERE employee_id = ? AND payroll_run_id = ?
        LIMIT 1
    ');
    $stmt->execute([$employeeId, (int) ($payslip['payroll_run_id'] ?? 0)]);
    $pp = $stmt->fetch();
    if ($pp) {
        $department = (string) ($pp['department'] ?? '');
    }

    // PAN (from tax/statutory or KYC)
    $pan = '';
    try {
        $sPan = $pdo->prepare('SELECT tax_pan FROM employee_tax_statutory WHERE employee_id = ? LIMIT 1');
        $sPan->execute([$employeeId]);
        $t = $sPan->fetch() ?: [];
        $pan = (string) ($t['tax_pan'] ?? '');
    } catch (Throwable $e) {
        $pan = '';
    }
    if ($pan === '') {
        try {
            $sPan = $pdo->prepare('SELECT pan FROM employee_kyc WHERE employee_id = ? LIMIT 1');
            $sPan->execute([$employeeId]);
            $k = $sPan->fetch() ?: [];
            $pan = (string) ($k['pan'] ?? '');
        } catch (Throwable $e) {
            $pan = '';
        }
    }

    // A/C. NO. (bank account number)
    $bankAccountNumber = '';
    try {
        $sAcc = $pdo->prepare('SELECT bank_account_number FROM employee_bank_details WHERE employee_id = ? LIMIT 1');
        $sAcc->execute([$employeeId]);
        $b = $sAcc->fetch() ?: [];
        $bankAccountNumber = (string) ($b['bank_account_number'] ?? '');
    } catch (Throwable $e) {
        $bankAccountNumber = '';
    }

    // Prefer computed LOP deduction line from payroll engine.
    $lopAmount = (float) ($amountByName['LOP Deduction'] ?? 0.0);

    $formattedBasic = number_format(round($basic), 0, '', ',');
    $formattedHra = number_format(round($hra), 0, '', ',');
    $formattedSpecial = number_format(round($spl), 0, '', ',');
    $formattedTravel = number_format(round($conv), 0, '', ',');
    $formattedMedical = number_format(round($med), 0, '', ',');
    $formattedCca = number_format(round($cca), 0, '', ',');
    $formattedNet = number_format(round($net), 0, '', ',');
    $formattedPaidDays = (string) $paidDays;
    $formattedLopDays = (string) $lopDays;
    $formattedLopAmount = number_format(round($lopAmount), 0, '', ',');
    $formattedBankAccountNumber = $bankAccountNumber;
    $formattedPan = $pan;

    $templatePath = payslip_docx_template_path();
    if (!file_exists($templatePath)) {
        throw new RuntimeException('DOCX template not found.');
    }

    $outPath = payslip_docx_output_path($payslipId);
    if (file_exists($outPath)) {
        return $outPath;
    }

    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('ZipArchive extension is not enabled.');
    }

    if (!class_exists('DOMDocument')) {
        throw new RuntimeException('DOMDocument class not available.');
    }

    $zipTemplate = new ZipArchive();
    if ($zipTemplate->open($templatePath) !== true) {
        throw new RuntimeException('Unable to open DOCX template.');
    }

    $xml = $zipTemplate->getFromName('word/document.xml');
    $zipTemplate->close();
    if ($xml === false) {
        throw new RuntimeException('Unable to read DOCX XML.');
    }

    $dom = new DOMDocument();
    $dom->preserveWhiteSpace = true;
    $dom->formatOutput = false;
    $dom->loadXML((string) $xml);

    $xp = new DOMXPath($dom);
    $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

    $replaceRowAmountByLabel = function (string $labelNeedle, string $formattedAmount) use ($dom, $xp): void {
        $labelNodes = $xp->query("//w:t[contains(normalize-space(.), " . json_encode($labelNeedle) . ")]");
        if (!$labelNodes) {
            return;
        }

        foreach ($labelNodes as $tNode) {
            // Climb to the containing table row.
            $tr = $tNode;
            while ($tr && !($tr instanceof DOMElement && $tr->localName === 'tr')) {
                $tr = $tr->parentNode;
            }
            if (!$tr || !($tr instanceof DOMElement)) {
                continue;
            }

            $tcNodes = [];
            foreach ($tr->childNodes as $child) {
                if ($child instanceof DOMElement && $child->localName === 'tc') {
                    $tcNodes[] = $child;
                }
            }
            if (count($tcNodes) < 2) {
                continue;
            }

            // Find numeric cell with the highest digit count.
            $bestTc = null;
            $bestLen = -1;
            foreach ($tcNodes as $tc) {
                $texts = [];
                foreach ($tc->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 't') as $tn) {
                    $texts[] = trim((string) $tn->nodeValue);
                }
                $cellText = trim(implode('', $texts));
                if (preg_match('/^-?[\d,]+$/', $cellText) || preg_match('/^-?[\d,]+\\.(\\d+)?$/', $cellText)) {
                    $len = strlen(preg_replace('/[^0-9]/', '', $cellText));
                    if ($len > $bestLen) {
                        $bestLen = $len;
                        $bestTc = $tc;
                    }
                }
            }

            if (!$bestTc) {
                continue;
            }

            $tInTc = $xp->query('.//w:t', $bestTc);
            if (!$tInTc) {
                continue;
            }

            $replaced = false;
            /** @var DOMElement $tn */
            foreach ($tInTc as $tn) {
                $txt = (string) $tn->nodeValue;
                if (!$replaced && preg_match('/[\d,]/', $txt)) {
                    $tn->nodeValue = $formattedAmount;
                    $replaced = true;
                    continue;
                }
                if ($replaced && preg_match('/^\d[\d,]*$/', trim($txt))) {
                    $tn->nodeValue = '';
                }
            }
        }
    };

    // Replace sibling cell text (for non-numeric values like PAN / account number)
    $replaceRowTextByLabel = function (string $labelNeedle, string $newText) use ($dom, $xp): void {
        if ($newText === '') {
            return;
        }

        $labelNodes = $xp->query("//w:t[contains(normalize-space(.), " . json_encode($labelNeedle) . ")]");
        if (!$labelNodes) {
            return;
        }

        foreach ($labelNodes as $tNode) {
            // Climb to tr
            $tr = $tNode;
            while ($tr && !($tr instanceof DOMElement && $tr->localName === 'tr')) {
                $tr = $tr->parentNode;
            }
            if (!$tr || !($tr instanceof DOMElement)) continue;

            $tcNodes = [];
            foreach ($tr->childNodes as $child) {
                if ($child instanceof DOMElement && $child->localName === 'tc') {
                    $tcNodes[] = $child;
                }
            }
            if (count($tcNodes) < 2) continue;

            // Replace the cell with most text runs (usually value cell).
            $bestTc = null;
            $bestCount = -1;
            foreach ($tcNodes as $tc) {
                $tRuns = $tc->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 't');
                $cnt = ($tRuns && $tRuns->length > 0) ? $tRuns->length : 0;
                if ($cnt > $bestCount) {
                    $bestCount = $cnt;
                    $bestTc = $tc;
                }
            }
            if (!$bestTc) continue;

            $tInTc = $xp->query('.//w:t', $bestTc);
            if (!$tInTc) continue;

            $replaced = false;
            foreach ($tInTc as $tn) {
                /** @var DOMElement $tn */
                if (!$replaced) {
                    $tn->nodeValue = $newText;
                    $replaced = true;
                } else {
                    $tn->nodeValue = '';
                }
            }
        }
    };

    $replaceRowAmountByLabel('Basic', $formattedBasic);
    $replaceRowAmountByLabel('H.R.A', $formattedHra);
    $replaceRowAmountByLabel('Spl', $formattedSpecial);
    $replaceRowAmountByLabel('Conv', $formattedTravel);
    $replaceRowAmountByLabel('Med', $formattedMedical);
    $replaceRowAmountByLabel('CCA', $formattedCca);

    // Header detail replacements (values shown in the outer form)
    $replaceRowAmountByLabel('Paid Days', $formattedPaidDays);
    $replaceRowAmountByLabel('Loss of Pay', $formattedLopDays);
    $replaceRowAmountByLabel('LOP', $formattedLopDays);
    $replaceRowAmountByLabel('Loss of Pay Amount', $formattedLopAmount);
    $replaceRowAmountByLabel('LOP Amount', $formattedLopAmount);

    $replaceRowTextByLabel('Employee Code', $employeeId);
    $replaceRowTextByLabel('Employee Code:', $employeeId);
    if ($dobHuman !== '') {
        $replaceRowTextByLabel('Date of Birth', $dobHuman);
    }
    $replaceRowTextByLabel('Employee Name', $employeeName);
    $replaceRowTextByLabel('Employee Name:', $employeeName);
    $replaceRowTextByLabel('Department', $department);
    $replaceRowTextByLabel('Department:', $department);
    $replaceRowTextByLabel('PAN', $formattedPan);
    // Account number appears as A/C. NO in some templates
    $replaceRowTextByLabel('A/C', $formattedBankAccountNumber);
    $replaceRowTextByLabel('A/C.', $formattedBankAccountNumber);

    $netParas = $xp->query("//w:p[contains(., 'Net Salary')]");
    if ($netParas) {
        foreach ($netParas as $p) {
            $tNodes = $xp->query('.//w:t', $p);
            if (!$tNodes) {
                continue;
            }

            $rsNodeFound = false;
            /** @var DOMElement $tn */
            foreach ($tNodes as $tn) {
                $txt = (string) $tn->nodeValue;
                if (strpos($txt, 'Rs.') !== false) {
                    $prefix = '';
                    if (preg_match('/^(.*)Rs\\..*$/', $txt, $m)) {
                        $prefix = (string) $m[1];
                    }
                    $tn->nodeValue = $prefix . 'Rs.' . $formattedNet;
                    $rsNodeFound = true;
                    break;
                }
            }

            if ($rsNodeFound) {
                foreach ($tNodes as $tn2) {
                    $txt2 = trim((string) $tn2->nodeValue);
                    if ($txt2 === '') {
                        continue;
                    }
                    if (preg_match('/^-?[\d,]+$/', $txt2) && strpos((string) $tn2->nodeValue, 'Rs.') === false) {
                        $tn2->nodeValue = '';
                    }
                }
            }
        }
    }

    // Template includes sample values; replace them with computed ones.
    $nameNodes = $xp->query("//w:t[normalize-space(.)='RAMKUMAR N']");
    if ($nameNodes) {
        foreach ($nameNodes as $nn) {
            $nn->nodeValue = $employeeName;
        }
    }

    // Replace Month Year in the header paragraph.
    if ($monthText !== '') {
        $monthParas = $xp->query("//w:p[contains(., 'Pay Slip for the Month of')]");
        if ($monthParas) {
            foreach ($monthParas as $mp) {
                $tNodes = $xp->query('.//w:t', $mp);
                if (!$tNodes) continue;
                foreach ($tNodes as $tn) {
                    /** @var DOMElement $tn */
                    $txt = trim((string) $tn->nodeValue);
                    if (preg_match('/^[A-Za-z]+\\s+\\d{4}$/', $txt)) {
                        $tn->nodeValue = $monthText;
                    }
                }
            }
        }
    }

    $deptNodes = $xp->query("//w:t[normalize-space(.)='Development']");
    if ($deptNodes && $department !== '') {
        foreach ($deptNodes as $dn) {
            $dn->nodeValue = $department;
        }
    }

    $newXml = $dom->saveXML();
    if (!is_string($newXml) || $newXml === '') {
        throw new RuntimeException('Failed to build DOCX XML.');
    }

    $zipOut = new ZipArchive();
    if ($zipOut->open($outPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Unable to create output DOCX.');
    }

    $zipTemplate = new ZipArchive();
    if ($zipTemplate->open($templatePath) !== true) {
        throw new RuntimeException('Unable to reopen DOCX template.');
    }

    for ($i = 0; $i < $zipTemplate->numFiles; $i++) {
        $entryName = $zipTemplate->getNameIndex($i);
        if ($entryName === 'word/document.xml') {
            $zipOut->addFromString($entryName, $newXml);
            continue;
        }
        $entryData = $zipTemplate->getFromIndex($i);
        if ($entryData !== false) {
            $zipOut->addFromString($entryName, $entryData);
        }
    }

    $zipTemplate->close();
    $zipOut->close();

    return $outPath;
}

