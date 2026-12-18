<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

render_page('Upload Payslip (Old Employee)', function (): void {
    $user = rbac_require_roles(['MD', 'HR']);
    $pdo  = db();

    $error   = null;
    $success = null;

    // Get employee_id from GET
    $employeeId = v_str($_GET['employee_id'] ?? null);

    // Load old-employee list for dropdown (HR sees their own, MD sees all)
    $oldEmployees = [];
    try {
        if ($user['role'] === 'HR') {
            $stmt = $pdo->prepare("SELECT employee_id, full_name FROM employees WHERE employment_type='OLD' AND created_by_user_id=? ORDER BY full_name");
            $stmt->execute([(int)$user['id']]);
        } else {
            $stmt = $pdo->query("SELECT employee_id, full_name FROM employees WHERE employment_type='OLD' ORDER BY full_name");
        }
        $oldEmployees = $stmt->fetchAll();
    } catch (Throwable $e) { /* ignore */ }

    // Get payroll runs
    $runs = [];
    try {
        $stmt = $pdo->query("SELECT id, period_start, period_end FROM payroll_runs ORDER BY period_start DESC LIMIT 24");
        $runs = $stmt->fetchAll();
    } catch (Throwable $e) { /* ignore */ }

    // Handle POST upload
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            csrf_verify();
            $empId    = v_required($_POST['employee_id']    ?? null, 'employee_id');
            $runId    = v_required($_POST['payroll_run_id'] ?? null, 'payroll_run_id');
            $gross    = v_str($_POST['gross_amount']    ?? '0');
            $deduct   = v_str($_POST['deductions_amount'] ?? '0');
            $net      = v_str($_POST['net_amount']      ?? '0');

            // Verify the employee is OLD type
            $chk = $pdo->prepare("SELECT employment_type FROM employees WHERE employee_id=? LIMIT 1");
            $chk->execute([$empId]);
            $emp = $chk->fetch();
            if (!$emp || $emp['employment_type'] !== 'OLD') {
                throw new RuntimeException('This feature is only for OLD employees.');
            }

            if (!isset($_FILES['payslip_file']) || $_FILES['payslip_file']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Please select a valid file to upload (PDF or image).');
            }

            $file = $_FILES['payslip_file'];
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf','jpg','jpeg','png'], true)) {
                throw new RuntimeException('Only PDF, JPG, PNG files are allowed.');
            }
            if ($file['size'] > 10 * 1024 * 1024) {
                throw new RuntimeException('File too large. Max 10 MB.');
            }

            $uploadDir = __DIR__ . '/uploads/payslips/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fname    = 'payslip_' . $empId . '_run' . $runId . '_' . time() . '.' . $ext;
            $destPath = $uploadDir . $fname;
            if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                throw new RuntimeException('File upload failed. Check folder permissions.');
            }

            // Delete any existing payslip for this employee + run
            $pdo->prepare("DELETE FROM payslip_lines WHERE payslip_id IN (SELECT id FROM payslips WHERE employee_id=? AND payroll_run_id=?)")
                ->execute([$empId, (int)$runId]);
            $pdo->prepare("DELETE FROM payslips WHERE employee_id=? AND payroll_run_id=?")
                ->execute([$empId, (int)$runId]);

            $grossF  = (float)str_replace(',', '', $gross);
            $deductF = (float)str_replace(',', '', $deduct);
            $netF    = (float)str_replace(',', '', $net);

            $pdo->prepare("INSERT INTO payslips(employee_id, payroll_run_id, gross_amount, deductions_amount, net_amount, status, uploaded_file_path) VALUES(?,?,?,?,?,'UPLOADED',?)")
                ->execute([$empId, (int)$runId, $grossF, $deductF, $netF, 'uploads/payslips/' . $fname]);

            $success = 'Payslip uploaded successfully for Employee ' . $empId . '.';
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }

    // ── UI ─────────────────────────────────────────────────────────────────
    echo '<div class="breadcrumb">';
    echo '<a href="admin-employee-list.php">← Employees</a>';
    echo '<span class="breadcrumb-sep">/</span><span>Upload Payslip (Old Employee)</span>';
    echo '</div>';

    echo '<div class="page-header">';
    echo '<div><div class="section-label">Payroll Management</div>';
    echo '<h1>📤 Upload Payslip — Old Employee</h1>';
    echo '<p class="page-subtitle">Upload existing payslip files for old employees (PDF/image)</p></div>';
    echo '<a class="btn secondary" href="admin-employee-list.php">← Back</a>';
    echo '</div>';

    if ($error)   echo '<div class="error">⚠️ ' . h($error) . '</div>';
    if ($success) echo '<div class="success">✅ ' . h($success) . '</div>';

    if (!$oldEmployees) {
        echo '<div class="info-box">No OLD employees found. Register an employee with type "OLD" first.</div>';
        return;
    }

    echo '<div class="grid-2">';
    echo '<div class="card elevated animate-fade-up">';
    echo '<h3>📤 Upload Payslip File</h3>';
    echo '<p style="color:var(--text-muted);font-size:.875rem;margin-bottom:20px;">Select the old employee, the pay period, enter amounts and upload the payslip document (PDF or image).</p>';

    echo '<form method="post" enctype="multipart/form-data">';
    echo '<input type="hidden" name="' . h(csrf_input_name()) . '" value="' . h(csrf_token()) . '"/>';

    echo '<div style="margin-bottom:14px;"><label for="up_employee_id">Select Old Employee *</label>';
    echo '<select id="up_employee_id" name="employee_id" required style="margin-top:6px;">';
    echo '<option value="">— Choose Employee —</option>';
    foreach ($oldEmployees as $e) {
        $sel = ($e['employee_id'] === $employeeId) ? ' selected' : '';
        echo '<option value="' . h($e['employee_id']) . '"' . $sel . '>' . h($e['employee_id'] . ' — ' . $e['full_name']) . '</option>';
    }
    echo '</select></div>';

    echo '<div style="margin-bottom:14px;"><label for="up_run_id">Select Pay Period (Payroll Run) *</label>';
    echo '<select id="up_run_id" name="payroll_run_id" required style="margin-top:6px;">';
    echo '<option value="">— Choose Period —</option>';
    foreach ($runs as $r) {
        echo '<option value="' . h((string)$r['id']) . '">' . h($r['period_start'] . ' → ' . $r['period_end']) . '</option>';
    }
    echo '</select></div>';

    echo '<div class="grid-3" style="gap:12px;margin-bottom:14px;">';
    echo '<div><label for="up_gross">Gross Amount (₹)</label><input id="up_gross" name="gross_amount" type="number" step="0.01" min="0" value="0" style="margin-top:6px;" required/></div>';
    echo '<div><label for="up_ded">Deductions (₹)</label><input id="up_ded" name="deductions_amount" type="number" step="0.01" min="0" value="0" style="margin-top:6px;"/></div>';
    echo '<div><label for="up_net">Net Pay (₹)</label><input id="up_net" name="net_amount" type="number" step="0.01" min="0" value="0" style="margin-top:6px;" required/></div>';
    echo '</div>';

    echo '<div style="margin-bottom:24px;">';
    echo '<label for="up_file">Payslip File (PDF / JPG / PNG) *</label>';
    echo '<input id="up_file" name="payslip_file" type="file" accept=".pdf,.jpg,.jpeg,.png" required style="margin-top:6px;border:2px dashed var(--blue-300);padding:16px;background:var(--blue-50);border-radius:10px;cursor:pointer;"/>';
    echo '</div>';

    echo '<button class="btn" type="submit" style="width:100%;justify-content:center;padding:13px;">📤 Upload Payslip →</button>';
    echo '</form>';
    echo '</div>'; // card

    // Info panel
    echo '<div>';
    echo '<div class="card blue-soft animate-fade-up delay-1">';
    echo '<h3>ℹ️ How This Works</h3>';
    echo '<ol style="margin:0;padding-left:20px;color:var(--text-light);font-size:.9rem;line-height:2.2;">';
    echo '<li>Select the <strong>old employee</strong> from the list</li>';
    echo '<li>Choose the <strong>pay period</strong> (payroll run)</li>';
    echo '<li>Enter the <strong>salary amounts</strong> for record-keeping</li>';
    echo '<li>Upload the original payslip document</li>';
    echo '<li>The employee can <strong>view & download</strong> it from their dashboard</li>';
    echo '</ol>';
    echo '</div>';

    echo '<div class="card animate-fade-up delay-2">';
    echo '<h3>📋 Uploaded Payslips</h3>';
    try {
        if ($user['role'] === 'HR') {
            $stmt = $pdo->prepare("SELECT ps.id, ps.employee_id, e.full_name, ps.net_amount, ps.generated_at, pr.period_start, pr.period_end FROM payslips ps JOIN employees e ON e.employee_id=ps.employee_id JOIN payroll_runs pr ON pr.id=ps.payroll_run_id WHERE ps.status='UPLOADED' AND e.created_by_user_id=? ORDER BY ps.generated_at DESC LIMIT 10");
            $stmt->execute([(int)$user['id']]);
        } else {
            $stmt = $pdo->query("SELECT ps.id, ps.employee_id, e.full_name, ps.net_amount, ps.generated_at, pr.period_start, pr.period_end FROM payslips ps JOIN employees e ON e.employee_id=ps.employee_id JOIN payroll_runs pr ON pr.id=ps.payroll_run_id WHERE ps.status='UPLOADED' ORDER BY ps.generated_at DESC LIMIT 10");
        }
        $uploaded = $stmt->fetchAll();
        if (!$uploaded) {
            echo '<p class="muted">No uploaded payslips yet.</p>';
        } else {
            echo '<div class="table-wrapper"><table><thead><tr><th>Employee</th><th>Period</th><th>Net Pay</th><th>View</th></tr></thead><tbody>';
            foreach ($uploaded as $up) {
                echo '<tr>';
                echo '<td><strong>'.h($up['employee_id']).'</strong><br/><small class="muted">'.h($up['full_name']).'</small></td>';
                echo '<td style="font-size:12px;">'.h($up['period_start']).'<br/>→ '.h($up['period_end']).'</td>';
                echo '<td style="color:var(--success);font-weight:700;">₹'.number_format((float)$up['net_amount'],2).'</td>';
                echo '<td><a class="btn btn-sm" href="payslip-view.php?payslip_id='.urlencode((string)$up['id']).'">View</a></td>';
                echo '</tr>';
            }
            echo '</tbody></table></div>';
        }
    } catch (Throwable $e) {
        echo '<p class="muted">Error loading uploaded payslips.</p>';
    }
    echo '</div>';
    echo '</div>'; // right col
    echo '</div>'; // grid-2
});
