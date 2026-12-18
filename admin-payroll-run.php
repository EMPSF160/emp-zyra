<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/payroll.php';
require_once __DIR__ . '/src/payslip_docx.php';

render_page('Payroll Run', function (): void {
    $user         = rbac_require_roles(['MD', 'HR']);
    $error        = null;
    $success      = null;
    $createdRunId = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            csrf_verify();
            $periodStart = v_required($_POST['period_start'] ?? null, 'period_start');
            $periodEnd   = v_required($_POST['period_end']   ?? null, 'period_end');
            if ($periodEnd < $periodStart) {
                throw new InvalidArgumentException('Period end date must be on or after period start date.');
            }
            $pdo  = db();
            $stmt = $pdo->prepare('INSERT INTO payroll_runs(period_start, period_end, status, created_by_user_id) VALUES(?, ?, \'DRAFT\', ?)');
            $stmt->execute([$periodStart, $periodEnd, (int) $user['id']]);
            $createdRunId = (int) $pdo->lastInsertId();
            $success = 'Payroll run created successfully as <strong>DRAFT</strong>.';
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }

    // ── PAGE HEADER ────────────────────────────────────────────────────────
    echo '<div class="breadcrumb">';
    echo '<a href="admin-employee-list.php">← Employee Directory</a>';
    echo '<span class="breadcrumb-sep">/</span><span>Payroll Run</span>';
    echo '</div>';

    echo '<div class="page-header">';
    echo '<div>';
    echo '<div class="section-label">Payroll Management</div>';
    echo '<h1>Create Payroll Run</h1>';
    echo '<p class="page-subtitle">Role: <strong>' . h((string)$user['role']) . '</strong> &nbsp;·&nbsp; Define a pay period and enter salary data</p>';
    echo '</div>';
    echo '<div class="page-header-actions">';
    echo '<a class="btn secondary" href="admin-employee-list.php">👥 Employee List</a>';
    echo '<a class="btn secondary" href="logout.php" style="color:var(--danger);border-color:var(--danger);">Logout</a>';
    echo '</div></div>';

    // ── STATUS MESSAGES ────────────────────────────────────────────────────
    if ($error) {
        echo '<div class="error">⚠️ ' . h($error) . '</div>';
    }
    if ($success) {
        echo '<div class="success" style="display:flex;align-items:center;gap:12px;">';
        echo '<span style="font-size:1.5rem;">✅</span>';
        echo '<div><p style="margin:0;font-weight:600;">' . $success . '</p>';
        echo '<p style="margin:4px 0 0;font-size:13px;color:var(--success);">Now enter salary & attendance for each employee in this run.</p></div>';
        echo '</div>';
        if ($createdRunId !== null) {
            echo '<div style="margin:16px 0;">';
            echo '<a class="btn" href="admin-payroll-run-edit.php?run_id=' . urlencode((string)$createdRunId) . '">⚡ Enter Salary & Attendance →</a>';
            echo '</div>';
        }
        echo '<hr class="sep">';
    }

    // ── FORM ──────────────────────────────────────────────────────────────
    echo '<div class="grid-2">';

    echo '<div class="card elevated animate-fade-up">';
    echo '<h3>📅 New Payroll Run</h3>';
    echo '<p style="color:var(--text-muted);font-size:.875rem;margin-bottom:20px;">Select the pay period for this payroll run. You\'ll be able to enter individual salary and attendance data in the next step.</p>';

    echo '<form method="post">';
    echo '<input type="hidden" name="' . h(csrf_input_name()) . '" value="' . h(csrf_token()) . '"/>';

    echo '<div style="margin-bottom:16px;">';
    echo '<label for="period_start">Period Start Date</label>';
    echo '<input id="period_start" name="period_start" type="date" required style="margin-top:6px;"/>';
    echo '</div>';

    echo '<div style="margin-bottom:24px;">';
    echo '<label for="period_end">Period End Date</label>';
    echo '<input id="period_end" name="period_end" type="date" required style="margin-top:6px;"/>';
    echo '</div>';

    echo '<button class="btn" type="submit" style="width:100%;justify-content:center;padding:13px;">Create Payroll Run →</button>';
    echo '</form>';
    echo '</div>';

    // ── INFO PANEL ────────────────────────────────────────────────────────
    echo '<div>';
    echo '<div class="card blue-soft animate-fade-up delay-1">';
    echo '<h3>ℹ️ How Payroll Runs Work</h3>';
    echo '<ol style="margin:0;padding-left:20px;color:var(--text-light);font-size:.9rem;line-height:2.2;">';
    echo '<li><strong>Create Run</strong> — define the pay period (start & end dates)</li>';
    echo '<li><strong>Enter Salary & Attendance</strong> — set days worked, LOP, allowances</li>';
    echo '<li><strong>System Calculates</strong> — prorated salary, PF, ESI, PT, TDS, loans</li>';
    echo '<li><strong>Generate Payslips</strong> — DOCX payslips created automatically</li>';
    echo '<li><strong>Employees Download</strong> — payslips appear on employee dashboards</li>';
    echo '</ol>';
    echo '</div>';

    echo '<div class="card animate-fade-up delay-2" style="margin-top:0;">';
    echo '<h3>📊 Deductions Covered</h3>';
    echo '<div style="display:flex;flex-wrap:wrap;gap:8px;">';
    foreach (['Provident Fund (PF)', 'ESI', 'Professional Tax (PT)', 'TDS', 'Loan & Advance', 'Loss of Pay (LOP)', 'Prorated Salary'] as $tag) {
        echo '<span class="badge badge-blue">' . h($tag) . '</span>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>'; // right col

    echo '</div>'; // grid-2
});
