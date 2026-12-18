<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

render_page('Employee Payment Setup', function (): void {
    $user = rbac_require_roles(['MD', 'HR']);
    $pdo = db();

    $error = null;
    $success = null;

    $employeeId = v_required($_GET['employee_id'] ?? null, 'employee_id');

    // HR can only access employees they created; MD can access all.
    try {
        if ($user['role'] === 'HR') {
            $stmt = $pdo->prepare('SELECT * FROM employees WHERE employee_id = ? AND created_by_user_id = ? LIMIT 1');
            $stmt->execute([$employeeId, (int) $user['id']]);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM employees WHERE employee_id = ? LIMIT 1');
            $stmt->execute([$employeeId]);
        }
        $employee = $stmt->fetch();
        if (!$employee) {
            echo '<div class="error">Employee not found or you do not have permission.</div>';
            return;
        }
    } catch (Throwable $e) {
        echo '<div class="error">Database error: ' . h($e->getMessage()) . '</div>';
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            csrf_verify();

            // Bank details
            $bankAccountNumberRaw = v_required($_POST['bank_account_number'] ?? null, 'bank_account_number');
            $bankAccountNumber = v_bank_account_digits($bankAccountNumberRaw, 'bank_account_number', 6, 20);
            $ifscCodeRaw = v_required($_POST['ifsc_code'] ?? null, 'ifsc_code');
            $ifscCode = v_ifsc($ifscCodeRaw, 'ifsc_code');

            // Tax/statutory
            $taxPanRaw = v_required($_POST['tax_pan'] ?? null, 'tax_pan');
            $taxPan = v_pan($taxPanRaw, 'tax_pan');

            $pfAccountNumberRaw = v_str($_POST['pf_account_number'] ?? null);
            $pfAccountNumber = $pfAccountNumberRaw !== '' ? v_bank_account_digits($pfAccountNumberRaw, 'pf_account_number', 6, 20) : '';

            $uanRaw = v_str($_POST['uan'] ?? null);
            $uan = $uanRaw !== '' ? v_bank_account_digits($uanRaw, 'uan', 6, 20) : '';

            $esicRaw = v_str($_POST['esic_number'] ?? null);
            $esic = $esicRaw !== '' ? v_bank_account_digits($esicRaw, 'esic_number', 0, 20) : '';

            $pdo->beginTransaction();

            // employee_bank_details: replace for simplicity
            $delBank = $pdo->prepare('DELETE FROM employee_bank_details WHERE employee_id = ?');
            $delBank->execute([$employeeId]);
            $insBank = $pdo->prepare('
                INSERT INTO employee_bank_details(employee_id, bank_account_number, ifsc_code)
                VALUES(?, ?, ?)
            ');
            $insBank->execute([$employeeId, $bankAccountNumber, $ifscCode]);

            // employee_tax_statutory: upsert based on unique key
            $insTax = $pdo->prepare('
                INSERT INTO employee_tax_statutory(employee_id, tax_pan, pf_account_number, uan, esic_number)
                VALUES(?, ?, NULLIF(?, \'\'), NULLIF(?, \'\'), NULLIF(?, \'\'))
                ON DUPLICATE KEY UPDATE
                    tax_pan = VALUES(tax_pan),
                    pf_account_number = VALUES(pf_account_number),
                    uan = VALUES(uan),
                    esic_number = VALUES(esic_number)
            ');
            $insTax->execute([
                $employeeId,
                $taxPan,
                $pfAccountNumber,
                $uan,
                $esic,
            ]);

            $pdo->commit();

            $success = 'Bank and Tax details updated successfully.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }

    // Load existing values for convenience
    $existingBank = null;
    $existingTax = null;
    try {
        $s1 = $pdo->prepare('SELECT bank_account_number, ifsc_code FROM employee_bank_details WHERE employee_id = ? LIMIT 1');
        $s1->execute([$employeeId]);
        $existingBank = $s1->fetch() ?: null;

        $s2 = $pdo->prepare('SELECT tax_pan, pf_account_number, uan, esic_number FROM employee_tax_statutory WHERE employee_id = ? LIMIT 1');
        $s2->execute([$employeeId]);
        $existingTax = $s2->fetch() ?: null;
    } catch (Throwable $e) {
        // ignore; will just show empty defaults
    }

    echo '<h1>Employee Payment Setup</h1>';
    echo '<p class="muted">Employee ID: ' . h($employeeId) . '</p>';
    echo '<p><a class="btn secondary" href="admin-employee-details.php?employee_id=' . urlencode($employeeId) . '">Back to Employee Details</a> ';
    echo '<a class="btn secondary" href="logout.php">Logout</a></p>';

    if ($error) {
        echo '<div class="error">' . h($error) . '</div>';
    }
    if ($success) {
        echo '<div class="success">' . h($success) . '</div>';
    }

    echo '<form method="post" enctype="multipart/form-data">';
    echo '<input type="hidden" name="' . h(csrf_input_name()) . '" value="' . h(csrf_token()) . '"/>';

    echo '<div class="card"><h3>Bank Details</h3>';
    $bankAcc = is_array($_POST) ? (string) ($_POST['bank_account_number'] ?? '') : (string) ($existingBank['bank_account_number'] ?? '');
    $ifsc = is_array($_POST) ? (string) ($_POST['ifsc_code'] ?? '') : (string) ($existingBank['ifsc_code'] ?? '');
    echo '<label>Bank Account Number</label>';
    echo '<input id="bank_account_number" name="bank_account_number" required value="' . h($bankAcc) . '" />';
    echo '<label>IFSC Code</label>';
    echo '<input id="ifsc_code" name="ifsc_code" required value="' . h($ifsc) . '" />';
    echo '</div>';

    echo '<div class="card"><h3>Tax & Statutory Info</h3>';
    $taxPan = is_array($_POST) ? (string) ($_POST['tax_pan'] ?? '') : (string) ($existingTax['tax_pan'] ?? '');
    $pfAccount = is_array($_POST) ? (string) ($_POST['pf_account_number'] ?? '') : (string) ($existingTax['pf_account_number'] ?? '');
    $uan = is_array($_POST) ? (string) ($_POST['uan'] ?? '') : (string) ($existingTax['uan'] ?? '');
    $esic = is_array($_POST) ? (string) ($_POST['esic_number'] ?? '') : (string) ($existingTax['esic_number'] ?? '');

    echo '<label>PAN (tax)</label>';
    echo '<input id="tax_pan" name="tax_pan" required data-validate="pan" value="' . h($taxPan) . '" />';
    echo '<label>PF Account Number (optional)</label>';
    echo '<input name="pf_account_number" value="' . h($pfAccount) . '" />';
    echo '<label>UAN (optional)</label>';
    echo '<input name="uan" value="' . h($uan) . '" />';
    echo '<label>ESIC Number (optional)</label>';
    echo '<input name="esic_number" value="' . h($esic) . '" />';
    echo '</div>';
    echo '<button class="btn" type="submit">Save Payment Setup</button>';
    echo '</form>';
});
