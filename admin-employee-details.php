<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

render_page('Employee Details', function (): void {
    $user       = rbac_require_roles(['MD', 'HR']);
    $employeeId = v_str($_GET['employee_id'] ?? null);
    $pdo        = db();

    if ($employeeId === '') {
        echo '<div class="error">⚠️ Missing employee_id.</div>';
        return;
    }

    try {
        if ($user['role'] === 'HR') {
            $stmt = $pdo->prepare('SELECT * FROM employees WHERE employee_id = ? AND created_by_user_id = ? LIMIT 1');
            $stmt->execute([$employeeId, (int) $user['id']]);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM employees WHERE employee_id = ? LIMIT 1');
            $stmt->execute([$employeeId]);
        }
        $emp = $stmt->fetch();
    } catch (Throwable $e) {
        echo '<div class="error">⚠️ ' . h($e->getMessage()) . '</div>';
        return;
    }

    if (!$emp) {
        echo '<div class="error">⚠️ Employee not found or access denied.</div>';
        return;
    }

    $fullName   = (string)($emp['full_name'] ?? 'Unknown');
    $initial    = mb_strtoupper(mb_substr($fullName, 0, 1));
    $isActive   = empty($emp['date_of_relieving']) && empty($emp['resigned_date']);

    // Profile pic
    $stmt = $pdo->prepare('SELECT id FROM employee_documents WHERE employee_id=? AND doc_type=? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$employeeId, 'profile_photo']);
    $picRow = $stmt->fetch();
    $picUrl = $picRow ? 'download-document.php?doc_id=' . $picRow['id'] : null;

    // All documents grouped
    $stmt = $pdo->prepare('SELECT id, doc_type, uploaded_at FROM employee_documents WHERE employee_id=? ORDER BY id DESC');
    $stmt->execute([$employeeId]);
    $allDocs = $stmt->fetchAll();
    $docsByType = [];
    foreach ($allDocs as $d) {
        $docsByType[$d['doc_type']][] = $d;
    }

    // Company info
    $companyName = 'Zyra';
    $companyAddr = 'TVT BABA TEMPLE, 712, Tiruvottiyur High Road, Ambattur';
    $companyLoc  = '';
    $companyCall = '';
    $companyEmail= '';
    $logoFile    = 'logo.png';
    $generatedDate = date('d M Y');

    // ── PRINT STYLES ─────────────────────────────────────────────────────
    echo '<style>
    /* ── TAB SYSTEM ── */
    .emp-tabs-nav { display:flex; gap:0; border-bottom:2px solid var(--gray-200); margin-bottom:0; flex-wrap:wrap; }
    .emp-tab-btn {
        display:inline-flex; align-items:center; gap:8px; padding:14px 22px;
        font-size:14px; font-weight:600; color:var(--gray-500);
        border:none; background:transparent; cursor:pointer;
        border-bottom:3px solid transparent; margin-bottom:-2px;
        transition:all 0.2s ease; white-space:nowrap;
    }
    .emp-tab-btn:hover { color:var(--blue-600); background:var(--blue-50); }
    .emp-tab-btn.active {
        color:var(--blue-700); border-bottom-color:var(--blue-600);
        background:var(--white);
    }
    .emp-tab-btn .tab-icon { font-size:16px; }

    .emp-tab-panel { display:none; }
    .emp-tab-panel.active { display:block; }

    /* ── PROFILE CARD ── */
    .profile-hero {
        background:linear-gradient(135deg, var(--blue-900) 0%, var(--blue-700) 60%, var(--blue-500) 100%);
        color:#fff; padding:40px 0; margin-bottom:0;
    }
    .profile-hero-inner {
        max-width:1280px; margin:0 auto; padding:0 24px;
        display:flex; align-items:flex-start; justify-content:space-between; gap:24px; flex-wrap:wrap;
    }
    .profile-left { display:flex; align-items:center; gap:28px; }
    .profile-avatar {
        width:110px; height:110px; border-radius:20px;
        border:3px solid rgba(255,255,255,.35); box-shadow:0 8px 32px rgba(0,0,0,.25);
        object-fit:cover; flex-shrink:0; background:rgba(255,255,255,.1);
        display:flex; align-items:center; justify-content:center;
        font-size:3rem; font-weight:900; color:#fff;
    }
    .profile-info h1 { margin:0 0 8px; font-size:2rem; font-weight:900; letter-spacing:-.5px; }
    .profile-badges { display:flex; gap:8px; flex-wrap:wrap; margin-top:12px; }
    .profile-badge {
        background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.25);
        padding:4px 14px; border-radius:100px; font-size:12px; font-weight:600;
        backdrop-filter:blur(6px);
    }
    .profile-badge.active-badge { background:rgba(74,222,128,.2); border-color:rgba(74,222,128,.4); color:#86efac; }
    .profile-badge.resigned-badge { background:rgba(239,68,68,.2); border-color:rgba(239,68,68,.4); color:#fca5a5; }
    .profile-actions { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }

    /* ── KV TABLE ── */
    .kv-grid {
        display:grid; grid-template-columns:repeat(auto-fit, minmax(280px,1fr));
        gap:0;
    }
    .kv-row {
        display:flex; padding:14px 0;
        border-bottom:1px solid var(--gray-100);
    }
    .kv-row:last-child { border-bottom:none; }
    .kv-label {
        min-width:160px; font-size:12px; font-weight:700; color:var(--text-muted);
        text-transform:uppercase; letter-spacing:.5px; padding-right:16px; flex-shrink:0;
    }
    .kv-value { font-size:14px; color:var(--text); font-weight:500; }
    .kv-value.highlight { font-size:16px; font-weight:800; color:var(--blue-700); }
    
    /* ── DOC TILE ── */
    .doc-tiles { display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:14px; margin-top:8px; }
    .doc-tile {
        background:var(--gray-50); border:1.5px solid var(--gray-200);
        border-radius:14px; padding:18px 16px; text-align:center;
        transition:all .2s ease; cursor:pointer;
    }
    .doc-tile:hover { border-color:var(--blue-400); background:var(--blue-50); transform:translateY(-2px); box-shadow:var(--shadow-md); }
    .doc-tile-icon { font-size:2rem; margin-bottom:10px; }
    .doc-tile-name { font-size:12px; font-weight:700; color:var(--text); margin-bottom:6px; }
    .doc-tile-date { font-size:11px; color:var(--text-muted); }
    .doc-tile a { color:inherit; text-decoration:none; display:block; }

    /* ── PRINT ── */
    .print-btn {
        display:inline-flex; align-items:center; gap:6px; padding:9px 18px;
        background:var(--white); color:var(--blue-700); border:1.5px solid var(--blue-300);
        border-radius:var(--radius-sm); font-size:13px; font-weight:600; cursor:pointer;
        transition:all .15s ease; text-decoration:none;
    }
    .print-btn:hover { background:var(--blue-50); border-color:var(--blue-500); }

    /* ── SECTION HEADER ── */
    .section-hdr {
        display:flex; align-items:center; justify-content:space-between;
        margin-bottom:24px; padding-bottom:16px; border-bottom:2px solid var(--blue-50);
    }
    .section-hdr h2 { margin:0; font-size:1.15rem; font-weight:800; color:var(--text); }

    @media print {
        .profile-hero, .emp-tabs-nav, .topbar, .print-btn,
        .breadcrumb, .page-header, nav, .no-print { display:none !important; }
        body { background:white; }
        .emp-tab-panel { display:block !important; }
        .print-header { display:block !important; }
        .print-page-break { page-break-before:always; }
        @page { margin:20mm; }
    }

    .print-header {
        display:none;
        border-bottom:3px solid #1349a6; padding-bottom:15px; margin-bottom:20px;
    }
    .print-header-inner {
        display:flex; justify-content:space-between; align-items:flex-start;
    }
    .print-header h2 { margin:0; color:#1349a6; font-size:1.3rem; }
    .print-header .print-meta { font-size:11px; color:#475569; text-align:right; }
    .print-photo {
        width:90px; height:90px; border-radius:12px;
        object-fit:cover; border:2px solid #e2e8f0;
    }
    .print-photo-placeholder {
        width:90px; height:90px; border-radius:12px;
        background:#dbeafe; display:flex; align-items:center; justify-content:center;
        font-size:2.5rem; font-weight:800; color:#1349a6; border:2px solid #e2e8f0;
    }
    </style>';

    // ── HERO PROFILE STRIP ───────────────────────────────────────────────
    echo '</div>'; // close default container
    echo '<div class="profile-hero no-print">';
    echo '<div class="profile-hero-inner">';
    echo '<div class="profile-left">';

    // Big profile photo
    if ($picUrl) {
        echo '<img src="'.h($picUrl).'" class="profile-avatar" alt="'.h($fullName).'">';
    } else {
        echo '<div class="profile-avatar">'.h($initial).'</div>';
    }

    echo '<div class="profile-info">';
    echo '<div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:2px;opacity:.7;margin-bottom:6px;">ID: '.h($employeeId).'</div>';
    echo '<h1>'.h($fullName).'</h1>';
    echo '<div style="opacity:.85;font-size:14px;">'.h($emp['designation']??'Staff').' &nbsp;—&nbsp; '.h($emp['department']??'General').'</div>';
    echo '<div class="profile-badges">';
    echo '<span class="profile-badge '.($isActive?'active-badge':'resigned-badge').'">'.($isActive?'✅ Active':'🔴 Resigned').'</span>';
    if (!empty($emp['email'])) echo '<span class="profile-badge">✉️ '.h($emp['email']).'</span>';
    if (!empty($emp['phone'])) echo '<span class="profile-badge">📞 '.h($emp['phone']).'</span>';
    echo '</div></div></div>';

    // Action buttons
    echo '<div class="profile-actions">';
    echo '<a class="btn btn-ghost" href="admin-employee-list.php">← Back</a>';
    echo '<a class="btn btn-white" href="admin-employee-edit.php?employee_id='.urlencode($employeeId).'">✏️ Edit</a>';
    echo '</div>';
    echo '</div></div>';

    echo '<div class="container" style="padding-top:0;">';

    // ── TAB NAVIGATION ────────────────────────────────────────────────────
    $tabs = [
        'personal'  => ['icon'=>'👤', 'label'=>'Personal Details'],
        'employment'=> ['icon'=>'💼', 'label'=>'Employment'],
        'reference' => ['icon'=>'🤝', 'label'=>'Reference'],
        'personal_docs' => ['icon'=>'📄', 'label'=>'Personal Documents'],
        'office_docs'   => ['icon'=>'🏢', 'label'=>'Office Documents'],
    ];
    echo '<div class="emp-tabs-nav" style="margin-top:0;">';
    foreach ($tabs as $key => $t) {
        echo '<button class="emp-tab-btn" data-tab="'.$key.'" onclick="switchTab(\''.$key.'\')">';
        echo '<span class="tab-icon">'.$t['icon'].'</span> '.$t['label'];
        echo '</button>';
    }
    echo '</div>';

    // ── Shared print header snippet (shown only when printing) ────────────
    $printHeaderHtml = '
    <div class="print-header" id="print-header-block">
      <div class="print-header-inner">
        <img src="'.h($logoFile).'" style="height:75px; width:auto;" alt="Logo">
        <div style="display:flex;gap:16px;align-items:center;">
          <div style="text-align:right;font-size:12px;color:#334155;">
            <div style="font-size:16px;font-weight:800;color:#0a2550;margin-bottom:2px;">'.h($fullName).'</div>
            <div>ID: '.h($employeeId).' &nbsp;|&nbsp; Generated: '.$generatedDate.'</div>
            <div>'.h($emp['designation']??'—').'</div>
          </div>';
    if ($picUrl) {
        $printHeaderHtml .= '<img src="'.h($picUrl).'" class="print-photo" alt="Photo">';
    } else {
        $printHeaderHtml .= '<div class="print-photo-placeholder">'.h($initial).'</div>';
    }
    $printHeaderHtml .= '
        </div>
      </div>
    </div>';

    // ============================================================
    // TAB 1: PERSONAL DETAILS
    // ============================================================
    echo '<div class="emp-tab-panel card" id="tab-personal" style="border-radius:0 var(--radius-lg) var(--radius-lg) var(--radius-lg);margin-top:0;">';
    echo $printHeaderHtml;
    echo '<div class="section-hdr">';
    echo '<h2>👤 Personal Details</h2>';
    echo '<button class="print-btn" onclick="printTab(\'personal\')">🖨️ Print / Download</button>';
    echo '</div>';

    $personalFields = [
        'Full Name'               => $emp['full_name']         ?? '—',
        'Date of Birth'           => $emp['dob']               ?? '—',
        'Gender'                  => $emp['gender']            ?? '—',
        'Marital Status'          => $emp['marital_status']    ?? '—',
        'Email ID'                => $emp['email']             ?? '—',
        'Mobile Number'           => $emp['phone']             ?? '—',
        'Alternate Mobile'        => $emp['alternate_phone']   ?? '—',
        'Permanent Address'       => $emp['permanent_address'] ?? '—',
        'Communication Address'   => $emp['communication_address'] ?? $emp['current_address'] ?? '—',
        'Notes'                   => $emp['personal_notes']    ?? '—',
    ];
    echo '<div class="kv-grid">';
    foreach ($personalFields as $label => $val) {
        echo '<div class="kv-row">';
        echo '<span class="kv-label">'.h($label).'</span>';
        echo '<span class="kv-value">'.nl2br(h((string)$val)).'</span>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';

    // ============================================================
    // TAB 2: EMPLOYMENT DETAILS
    // ============================================================
    echo '<div class="emp-tab-panel card" id="tab-employment" style="border-radius:0 var(--radius-lg) var(--radius-lg) var(--radius-lg);margin-top:0;">';
    echo $printHeaderHtml;
    echo '<div class="section-hdr">';
    echo '<h2>💼 Employment Details</h2>';
    echo '<button class="print-btn" onclick="printTab(\'employment\')">🖨️ Print / Download</button>';
    echo '</div>';

    $statusHtml = $isActive ? '✅ Active' : '🔴 Resigned';
    $employmentFields = [
        'Employee ID'        => $employeeId,
        'Department'         => $emp['department']      ?? '—',
        'Designation'        => $emp['designation']     ?? '—',
        'Status'             => $statusHtml,
        'Date of Joining'    => $emp['date_of_joining'] ?? '—',
        'Date of Relieving'  => $emp['date_of_relieving'] ?? $emp['resigned_date'] ?? '—',
        'Monthly Salary'     => '₹'.number_format((float)($emp['monthly_salary']??0), 2),
        'Annual Salary'      => '₹'.number_format((float)($emp['annual_salary']??0), 2),
        'Bank Name'          => $emp['bank_name']            ?? '—',
        'Bank Account No.'   => $emp['bank_account_number']  ?? '—',
        'IFSC Code'          => $emp['ifsc_code']            ?? '—',
        'Notes'              => $emp['employment_notes']     ?? '—',
    ];
    echo '<div class="kv-grid">';
    foreach ($employmentFields as $label => $val) {
        $isHighlight = in_array($label, ['Monthly Salary','Annual Salary']);
        echo '<div class="kv-row">';
        echo '<span class="kv-label">'.h($label).'</span>';
        echo '<span class="kv-value'.($isHighlight?' highlight':'').'">'.$val.'</span>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';

    // ============================================================
    // TAB 3: REFERENCE DETAILS
    // ============================================================
    echo '<div class="emp-tab-panel card" id="tab-reference" style="border-radius:0 var(--radius-lg) var(--radius-lg) var(--radius-lg);margin-top:0;">';
    echo $printHeaderHtml;
    echo '<div class="section-hdr">';
    echo '<h2>🤝 Reference Details</h2>';
    echo '<button class="print-btn" onclick="printTab(\'reference\')">🖨️ Print / Download</button>';
    echo '</div>';

    $refFields = [
        'Reference Name'    => $emp['ref_name']      ?? '—',
        'Reference Mobile'  => $emp['ref_phone']     ?? '—',
        'Reference Amount'  => '₹'.number_format((float)($emp['ref_amount']??0), 2),
        'Paid Amount'       => '₹'.number_format((float)($emp['paid_amount']??0), 2),
        'Balance Amount'    => '₹'.number_format((float)($emp['balance_amount']??0), 2),
    ];
    echo '<div class="kv-grid">';
    foreach ($refFields as $label => $val) {
        echo '<div class="kv-row">';
        echo '<span class="kv-label">'.h($label).'</span>';
        echo '<span class="kv-value">'.$val.'</span>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';

    // ============================================================
    // TAB 4: PERSONAL DOCUMENTS
    // ============================================================
    echo '<div class="emp-tab-panel card" id="tab-personal_docs" style="border-radius:0 var(--radius-lg) var(--radius-lg) var(--radius-lg);margin-top:0;">';
    echo $printHeaderHtml;
    echo '<div class="section-hdr">';
    echo '<h2>📄 Employee Personal Documents</h2>';
    echo '<button class="print-btn" onclick="printTab(\'personal_docs\')">🖨️ Print / Download</button>';
    echo '</div>';

    // Identity numbers
    $idFields = [
        'Aadhar Number' => $emp['aadhaar_number'] ?? '—',
        'PAN Number'    => $emp['pan_number']     ?? '—',
        'SSLC Number'   => $emp['sslc_number']    ?? '—',
        'HSC Number'    => $emp['hsc_number']     ?? '—',
        'UG Number'     => $emp['ug_number']      ?? '—',
        'PG Number'     => $emp['pg_number']      ?? '—',
        'Doc Notes'     => $emp['personal_doc_notes'] ?? '—',
    ];
    echo '<h4 style="font-size:12px;font-weight:700;color:var(--blue-600);text-transform:uppercase;letter-spacing:1px;margin:0 0 12px;">Identity Numbers</h4>';
    echo '<div class="kv-grid">';
    foreach ($idFields as $label => $val) {
        echo '<div class="kv-row">';
        echo '<span class="kv-label">'.h($label).'</span>';
        echo '<span class="kv-value">'.h((string)$val).'</span>';
        echo '</div>';
    }
    echo '</div>';

    // Document files
    $personalDocTypes = ['aadhaar_doc','pan_doc','sslc_doc','hsc_doc','ug_doc','pg_doc','profile_photo','resume'];
    $personalDocLabels = [
        'aadhaar_doc'   => 'Aadhar Card',
        'pan_doc'       => 'PAN Card',
        'sslc_doc'      => 'SSLC',
        'hsc_doc'       => 'HSC',
        'ug_doc'        => 'UG Certificate',
        'pg_doc'        => 'PG Certificate',
        'profile_photo' => 'Profile Photo',
        'resume'        => 'Resume',
    ];
    $personalDocIcons = [
        'aadhaar_doc'=>'🪪','pan_doc'=>'💳','sslc_doc'=>'🎓','hsc_doc'=>'🎓',
        'ug_doc'=>'🎓','pg_doc'=>'🎓','profile_photo'=>'🖼️','resume'=>'📝',
    ];

    echo '<h4 style="font-size:12px;font-weight:700;color:var(--blue-600);text-transform:uppercase;letter-spacing:1px;margin:24px 0 12px;">Uploaded Files</h4>';
    echo '<div class="doc-tiles">';
    $hasPersonalDoc = false;
    foreach ($personalDocTypes as $type) {
        if (!empty($docsByType[$type])) {
            $hasPersonalDoc = true;
            foreach ($docsByType[$type] as $d) {
                echo '<div class="doc-tile">';
                echo '<a href="download-document.php?doc_id='.h($d['id']).'" target="_blank">';
                echo '<div class="doc-tile-icon">'.($personalDocIcons[$type]??'📎').'</div>';
                echo '<div class="doc-tile-name">'.h($personalDocLabels[$type]??$type).'</div>';
                echo '<div class="doc-tile-date">'.h(substr($d['uploaded_at'],0,10)).'</div>';
                echo '<div style="margin-top:10px;font-size:11px;font-weight:700;color:var(--blue-600);">Open →</div>';
                echo '</a></div>';
            }
        }
    }
    if (!$hasPersonalDoc) {
        echo '<div style="grid-column:1/-1;padding:32px;text-align:center;color:var(--text-muted);">No personal documents uploaded yet.</div>';
    }
    echo '</div>';
    echo '</div>';

    // ============================================================
    // TAB 5: OFFICE DOCUMENTS
    // ============================================================
    echo '<div class="emp-tab-panel card" id="tab-office_docs" style="border-radius:0 var(--radius-lg) var(--radius-lg) var(--radius-lg);margin-top:0;">';
    echo $printHeaderHtml;
    echo '<div class="section-hdr">';
    echo '<h2>🏢 Office Documents</h2>';
    echo '<button class="print-btn" onclick="printTab(\'office_docs\')">🖨️ Print / Download</button>';
    echo '</div>';

    echo '<div style="margin-bottom:20px;display:flex;gap:12px;">';
    echo '<a class="btn secondary" href="payslip-upload.php?employee_id='.urlencode($employeeId).'">📤 Upload Documents</a>';
    echo '<a class="btn secondary" href="admin-payroll-run.php">💰 Payroll Runs</a>';
    echo '</div>';

    $officeDocTypes = ['offer_letter','hike_letter','experience_letter','form16_pf'];
    $officeDocLabels = [
        'offer_letter'      => 'Offer Letter',
        'hike_letter'       => 'Hike Letter',
        'experience_letter' => 'Experience Letter',
        'form16_pf'         => 'Form 16 / PF',
    ];
    $officeDocIcons = [
        'offer_letter'=>'📋','hike_letter'=>'📈','experience_letter'=>'🏅','form16_pf'=>'📊',
    ];

    echo '<h4 style="font-size:12px;font-weight:700;color:var(--blue-600);text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;">Office Documents</h4>';
    echo '<div class="doc-tiles">';
    $hasOfficeDoc = false;
    foreach ($officeDocTypes as $type) {
        if (!empty($docsByType[$type])) {
            $hasOfficeDoc = true;
            foreach ($docsByType[$type] as $d) {
                echo '<div class="doc-tile">';
                echo '<a href="download-document.php?doc_id='.h($d['id']).'" target="_blank">';
                echo '<div class="doc-tile-icon">'.($officeDocIcons[$type]??'📎').'</div>';
                echo '<div class="doc-tile-name">'.h($officeDocLabels[$type]??$type).'</div>';
                echo '<div class="doc-tile-date">'.h(substr($d['uploaded_at'],0,10)).'</div>';
                echo '<div style="margin-top:10px;font-size:11px;font-weight:700;color:var(--blue-600);">Open →</div>';
                echo '</a></div>';
            }
        }
    }
    if (!$hasOfficeDoc) {
        echo '<div style="grid-column:1/-1;padding:32px;text-align:center;color:var(--text-muted);">No office documents uploaded yet.</div>';
    }
    echo '</div>';

    // Payslips
    echo '<h4 style="font-size:12px;font-weight:700;color:var(--blue-600);text-transform:uppercase;letter-spacing:1px;margin:28px 0 12px;">Payslips (Last 6 Months)</h4>';
    $officeDocNotes = $emp['office_doc_notes'] ?? '—';
    echo '<div class="doc-tiles">';
    $hasPayslip = false;
    for ($i = 1; $i <= 6; $i++) {
        $type = "payslip_month_$i";
        if (!empty($docsByType[$type])) {
            $hasPayslip = true;
            foreach ($docsByType[$type] as $d) {
                echo '<div class="doc-tile">';
                echo '<a href="download-document.php?doc_id='.h($d['id']).'" target="_blank">';
                echo '<div class="doc-tile-icon">💰</div>';
                echo '<div class="doc-tile-name">Month '.$i.' Payslip</div>';
                echo '<div class="doc-tile-date">'.h(substr($d['uploaded_at'],0,10)).'</div>';
                echo '<div style="margin-top:10px;font-size:11px;font-weight:700;color:var(--blue-600);">Open →</div>';
                echo '</a></div>';
            }
        }
    }
    if (!$hasPayslip) {
        echo '<div style="grid-column:1/-1;padding:32px;text-align:center;color:var(--text-muted);">No payslips uploaded yet.</div>';
    }
    echo '</div>';

    if ($officeDocNotes !== '—') {
        echo '<div style="margin-top:20px;" class="kv-row">';
        echo '<span class="kv-label">Notes</span>';
        echo '<span class="kv-value">'.h($officeDocNotes).'</span>';
        echo '</div>';
    }

    echo '</div>'; // end tab-office_docs

    echo '</div>'; // end container

    // ── JAVASCRIPT ───────────────────────────────────────────────────────
    echo '<script>
    var activeTab = null;

    function switchTab(tabKey) {
        // Hide all panels and deactivate buttons
        document.querySelectorAll(".emp-tab-panel").forEach(p => p.classList.remove("active"));
        document.querySelectorAll(".emp-tab-btn").forEach(b => b.classList.remove("active"));

        // Activate selected
        var panel = document.getElementById("tab-" + tabKey);
        if (panel) panel.classList.add("active");
        var btn = document.querySelector("[data-tab=\"" + tabKey + "\"]");
        if (btn) btn.classList.add("active");

        activeTab = tabKey;
    }

    function printTab(tabKey) {
        // Make only this tab visible for printing
        document.querySelectorAll(".emp-tab-panel").forEach(function(p) {
            p.style.setProperty("display", "none", "important");
        });
        var panel = document.getElementById("tab-" + tabKey);
        if (panel) panel.style.setProperty("display", "block", "important");

        // Show the print header inside this panel
        var hdr = panel ? panel.querySelector(".print-header") : null;
        if (hdr) hdr.style.setProperty("display", "block", "important");

        window.print();

        // Restore after print
        setTimeout(function() {
            document.querySelectorAll(".emp-tab-panel").forEach(function(p) {
                p.style.removeProperty("display");
            });
            // Re-activate the current tab
            switchTab(tabKey);
        }, 1000);
    }

    // Activate first tab on load
    switchTab("personal");
    </script>';
});
