<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

// --- CSV EXPORT LOGIC (Must happen before render_page) ---
if (isset($_GET['export']) && $_GET['export'] === '1') {
    $user = rbac_require_roles(['MD', 'HR']);
    $pdo  = db();
    $search = trim((string)($_GET['search'] ?? ''));
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Complete_Employee_Report_' . date('Ymd_His') . '.csv');
    $output = fopen('php://output', 'w');
    
    // Headers
    fputcsv($output, [
        'Employee ID', 'Full Name', 'DOB', 'Gender',
        'Email', 'Mobile', 'Alt Phone', 'Permanent Address',
        'Designation', 'Joining Date', 'Relieving Date', 'Monthly Salary', 'Annual Salary',
        'Ref Name', 'Ref Phone', 'Ref Amount', 'Paid Amount', 'Balance'
    ]);

    $sql = "SELECT employee_id, full_name, dob, gender,
                   email, phone, alternate_phone, permanent_address,
                   designation, date_of_joining, date_of_relieving, monthly_salary, annual_salary,
                   ref_name, ref_phone, ref_amount, paid_amount, balance_amount
            FROM employees";
    $where = [];
    $params = [];
    if ($user['role'] === 'HR') {
        $where[] = "created_by_user_id = ?";
        $params[] = (int)$user['id'];
    }
    if ($search !== '') {
        $where[] = "(employee_id LIKE ? OR full_name LIKE ? OR phone LIKE ? OR ref_name LIKE ? OR department LIKE ? OR designation LIKE ?)";
        $sh = "%$search%";
        $params = array_merge($params, [$sh, $sh, $sh, $sh, $sh, $sh]);
    }

    if ($where) $sql .= " WHERE " . implode(" AND ", $where);
    $sql .= " ORDER BY employee_id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    // Force phone/ID numbers as text in Excel by prefixing with tab
    $textCols = ['phone', 'alternate_phone', 'ref_phone'];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $out = [];
        foreach ($row as $col => $val) {
            if (in_array($col, $textCols) && $val !== null && $val !== '') {
                $out[] = "\t" . $val; // Tab prefix forces Excel to treat as text
            } else {
                $out[] = $val;
            }
        }
        fputcsv($output, $out);
    }
    fclose($output);
    exit;
}

/**
 * Enhanced Employee List with Search, Sort, and Export
 */
render_page('Employee List', function (): void {
    $user = rbac_require_roles(['MD', 'HR']);
    $pdo  = db();

    // --- SEARCH / SORT PARAMS ---
    $search = trim((string)($_GET['search'] ?? ''));
    $sort   = (string)($_GET['sort'] ?? 'employee_id');
    $order  = (string)($_GET['order'] ?? 'ASC');
    $validSorts = ['employee_id', 'full_name', 'designation', 'created_at'];
    if (!in_array($sort, $validSorts)) $sort = 'employee_id';
    $order = ($order === 'DESC') ? 'DESC' : 'ASC';

    try {
        $sql = "SELECT employee_id, full_name, designation, phone, ref_name, created_at FROM employees";
        $where = [];
        $params = [];

        if ($user['role'] === 'HR') {
            $where[] = "created_by_user_id = ?";
            $params[] = (int)$user['id'];
        }

        if ($search !== '') {
            $where[] = "(employee_id LIKE ? OR full_name LIKE ? OR phone LIKE ? OR ref_name LIKE ? OR designation LIKE ?)";
            $sh = "%$search%";
            $params = array_merge($params, [$sh, $sh, $sh, $sh, $sh]);
        }

        if ($where) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " ORDER BY $sort $order";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $totalCount = count($rows);
    } catch (Throwable $e) {
        echo '<div class="error">⚠️ Database error: '.h($e->getMessage()).'</div>';
        return;
    }

    $roleLabel = $user['role'] === 'MD' ? '👑 MD — Full Access' : '🏢 HR — My Employees';

    // ── PAGE HEADER ────────────────────────────────────────────────────────
    echo '<div class="page-header">';
    echo '<div>';
    echo '<div class="section-label">Admin Panel</div>';
    echo '<h1>Employee Directory</h1>';
    echo '<p class="page-subtitle">'.h($roleLabel).' &nbsp;·&nbsp; '.$totalCount.' employees found</p>';
    echo '</div>';
    echo '<div class="page-header-actions">';
    echo '<a class="btn secondary" href="admin-employee-list.php?export=1&search='.urlencode($search).'&sort='.$sort.'&order='.$order.'">📊 Export to Excel</a>';
    echo '<a class="btn" href="register-employee.php">+ Register Employee</a>';
    echo '</div></div>';

    // ── SEARCH & TOOLS ──────────────────────────────────────────────────
    echo '<div class="card elevated" style="margin-bottom:20px; padding:20px;">';
    echo '<form method="get" style="display:flex; gap:16px; align-items:center; flex-wrap:wrap;">';
    echo '<div style="flex:1; position:relative;">';
    echo '<input name="search" placeholder="Search by ID, Name, Mobile, or Reference..." value="'.h($search).'" style="padding-left:40px;"/>';
    echo '<span style="position:absolute; left:14px; top:50%; transform:translateY(-50%); opacity:.5;">🔍</span>';
    echo '</div>';
    echo '<select name="sort" style="width:160px;">';
    foreach($validSorts as $vs) {
        $sel = ($sort === $vs) ? 'selected' : '';
        echo '<option value="'.$vs.'" '.$sel.'>Order by: '.ucwords(str_replace('_', ' ', $vs)).'</option>';
    }
    echo '</select>';
    echo '<select name="order" style="width:120px;">';
    echo '<option value="ASC" '.($order==='ASC'?'selected':'').'>Ascending</option>';
    echo '<option value="DESC" '.($order==='DESC'?'selected':'').'>Descending</option>';
    echo '</select>';
    echo '<button class="btn" type="submit">Filter Results</button>';
    if($search !== '') echo '<a href="admin-employee-list.php" class="btn secondary">Reset</a>';
    echo '</form>';
    echo '</div>';

    // ── TABLE ─────────────────────────────────────────────────────────────
    echo '<div class="card" style="padding:0;overflow:hidden;margin-top:0;">';

    if (!$rows) {
        echo '<div style="padding:60px;text-align:center;">';
        echo '<div style="font-size:3rem;margin-bottom:12px;">🤷‍♂️</div>';
        echo '<p style="font-weight:700;font-size:1rem;margin:0 0 6px;">No employees found</p>';
        echo '<p class="muted" style="margin:0;">Try adjusting your search or filters.</p>';
        echo '</div>';
    } else {
        echo '<div class="table-wrapper" style="border:none;border-radius:0;box-shadow:none;">';
        echo '<table><thead><tr>';
        echo '<th>Employee ID</th><th>Full Name</th><th>Designation</th><th>Mobile</th><th>Reference Name</th><th>Registered</th><th>Action</th>';
        echo '</tr></thead><tbody>';
        foreach ($rows as $r) {
            $empId = (string)($r['employee_id']??'');
            echo '<tr>';
            echo '<td><code style="background:var(--blue-50);color:var(--blue-700);padding:3px 8px;border-radius:5px;font-size:13px;font-weight:700;">'.h($empId).'</code></td>';
            echo '<td style="font-weight:600;">'.h((string)($r['full_name']??'')).'</td>';
            echo '<td style="color:var(--text-muted);">'.h((string)($r['designation']??'—')).'</td>';
            echo '<td style="color:var(--text-muted);">'.h((string)($r['phone']??'—')).'</td>';
            echo '<td style="color:var(--text-muted);">'.h((string)($r['ref_name']??'—')).'</td>';
            echo '<td style="color:var(--text-muted);font-size:13px;">'.h(substr((string)($r['created_at']??''),0,10)).'</td>';
            echo '<td>';
            echo '<div style="display:flex;gap:6px;">';
            echo '<a class="btn btn-sm" href="admin-employee-details.php?employee_id='.urlencode($empId).'">View</a>';
            echo '<a class="btn btn-sm secondary" href="admin-employee-edit.php?employee_id='.urlencode($empId).'">Edit</a>';
            if ($user['role'] === 'MD') {
                echo '<a class="btn btn-sm" href="admin-employee-delete.php?employee_id='.urlencode($empId).'" style="background:var(--danger);border-color:var(--danger)!important;" onclick="return confirm(\'Delete this employee forever?\')">Delete</a>';
            }
            echo '</div>';
            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</div>';
});
