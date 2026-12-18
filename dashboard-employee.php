<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

/**
 * Enhanced Employee Dashboard
 * - Logo integration (logo.png)
 * - Fixed robust tab system
 * - Side-by-side data rows (Label on left, Styled Value on right)
 * - Print per tab (Personal/Employment)
 */
render_page('My Dashboard', function (): void {
    $user       = rbac_require_roles(['EMPLOYEE']);
    $employeeId = (string)$user['employee_id'];
    $pdo        = db();

    try {
        $stmt = $pdo->prepare('SELECT * FROM employees WHERE employee_id = ? LIMIT 1');
        $stmt->execute([$employeeId]);
        $emp = $stmt->fetch();
    } catch (Throwable $e) {
        echo '<div class="error">⚠️ ' . h($e->getMessage()) . '</div>';
        return;
    }

    if (!$emp) {
        echo '<div class="error">⚠️ Profile not found.</div>';
        return;
    }

    $fullName    = (string)($emp['full_name'] ?? 'Unknown');
    $initial     = mb_strtoupper(mb_substr($fullName, 0, 1));
    $logoFile    = 'logo.png';
    $companyName = 'Zyra';
    $companyAddr = '712, Tiruvottiyur High Road, Ambattur';
    $companyLoc  = '';
    $companyCall = '';
    $companyEmail= '';

    // Profile pic
    $picUrl = null;
    $stmt = $pdo->prepare('SELECT id FROM employee_documents WHERE employee_id=? AND doc_type=? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$employeeId, 'profile_photo']);
    $picRow = $stmt->fetch();
    if ($picRow) $picUrl = 'download-document.php?doc_id=' . $picRow['id'];

    // Group docs
    $stmt = $pdo->prepare('SELECT id, doc_type, uploaded_at FROM employee_documents WHERE employee_id=? ORDER BY id DESC');
    $stmt->execute([$employeeId]);
    $docsByType = [];
    while($d = $stmt->fetch()) $docsByType[$d['doc_type']][] = $d;

    // ── STYLES ────────────────────────────────────────────────────────────
    echo '<style>
    /* DASHBOARD HERO */
    .dash-hero {
        background: linear-gradient(135deg, var(--blue-900) 0%, var(--blue-800) 60%, var(--blue-700) 100%);
        color: #fff; padding: 40px 0; border-bottom: none;
    }
    .dash-hero-inner {
        max-width: 1280px; margin: 0 auto; padding: 0 24px;
        display: flex; justify-content: space-between; align-items: center;
    }
    .dash-profile { display: flex; align-items: center; gap: 24px; }
    .dash-avatar {
        width: 110px; height: 110px; border-radius: 24px; object-fit: cover;
        border: 4px solid rgba(255,255,255,0.25); box-shadow: 0 8px 32px rgba(0,0,0,0.2);
        display: flex; align-items: center; justify-content: center; font-size: 3rem; font-weight: 900;
    }

    /* TAB SYSTEM */
    .tab-nav { display: flex; border-bottom: 2px solid var(--gray-200); margin-bottom: 0; background: #fff; }
    .tab-btn {
        padding: 18px 28px; font-size: 14px; font-weight: 800; color: var(--gray-500);
        border: none; background: transparent; cursor: pointer; border-bottom: 3px solid transparent;
        transition: all 0.2s;
    }
    .tab-btn.active { color: var(--blue-700); border-bottom-color: var(--blue-600); }
    .tab-panel { display: none; padding-top: 24px; }
    .tab-panel.active { display: block; }

    /* DATA ROWS (Side by Side) */
    .data-row { display: flex; align-items: flex-start; padding: 16px 0; border-bottom: 1px solid var(--gray-100); }
    .data-label { width: 280px; font-size: 12px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: .8px; flex-shrink: 0; padding-right: 32px; padding-top: 2px; }
    .data-value {
        flex: 1; font-size: 15px; font-weight: 700; color: var(--text); line-height: 1.5;
    }
    .data-value.big { font-size: 18px; font-weight: 900; color: var(--blue-700); }

    /* PRINT */
    .print-only { display: none; }
    @media print {
        .no-print, .dash-hero, .tab-nav, .topbar, .footer { display: none !important; }
        .tab-panel:not(.active) { display: none !important; }
        .tab-panel.active { display: block !important; border: none !important; box-shadow: none !important; padding: 0 !important; }
        .print-only { display: block !important; }
        @page { margin: 20mm; }
    }

    .print-header {
        display: flex; justify-content: space-between; align-items: center;
        border-bottom: 3px solid var(--blue-900); padding-bottom: 20px; margin-bottom: 30px;
    }
    </style>';

    // ── JAVASCRIPT (Placed high for reliability) ──────────────────────────
    echo '<script>
        function switchTab(t, btn) {
            console.log("Switching to tab:", t);
            // Panels
            document.querySelectorAll(".tab-panel").forEach(p => p.classList.remove("active"));
            const target = document.getElementById("panel-" + t);
            if (target) target.classList.add("active");

            // Buttons
            document.querySelectorAll(".tab-btn").forEach(b => b.classList.remove("active"));
            if (btn) {
                btn.classList.add("active");
            } else {
                const fallback = document.querySelector(".tab-btn[onclick*=\'" + t + "\']");
                if (fallback) fallback.classList.add("active");
            }
        }
    </script>';

    // ── HERO ─────────────────────────────────────────────────────────────
    echo '</div>'; // Close render_page container
    echo '<div class="dash-hero no-print">';
    echo '<div class="dash-hero-inner">';
    echo '<div class="dash-profile">';
    if ($picUrl) echo '<img src="'.h($picUrl).'" class="dash-avatar">';
    else echo '<div class="dash-avatar">'.h($initial).'</div>';
    echo '<div>';
    echo '<div style="font-size:11px; font-weight:700; opacity:0.6; text-transform:uppercase; letter-spacing:1px; margin-bottom:5px;">Employee Dashboard</div>';
    echo '<h1 style="margin:0; font-size:2rem; font-weight:900;">'.h($fullName).'</h1>';
    echo '<div style="margin-top:8px; display:flex; gap:10px;">';
    echo '<span style="background:rgba(255,255,255,0.1); padding:4px 12px; border-radius:100px; font-size:12px; font-weight:600;">ID: '.h($employeeId).'</span>';
    echo '<span style="background:rgba(255,255,255,0.1); padding:4px 12px; border-radius:100px; font-size:12px;">'.h($emp['designation']??'—').'</span>';
    echo '</div></div></div>';
    echo '<div style="display:flex; align-items:center; gap:20px;">';
    echo '<a href="logout.php" class="btn btn-white btn-sm">Logout</a>';
    echo '</div></div></div>';

    echo '<div class="container" style="padding-top:0;">';

    // ── TABS NAV ──────────────────────────────────────────────────────────
    echo '<div class="tab-nav no-print">';
    echo '<button class="tab-btn active" onclick="switchTab(\'personal\', this)">Personal Details</button>';
    echo '<button class="tab-btn" onclick="switchTab(\'employment\', this)">Employment Details</button>';
    echo '<button class="tab-btn" onclick="switchTab(\'identity\', this)">My Documents</button>';
    echo '<button class="tab-btn" onclick="switchTab(\'records\', this)">Office Records</button>';
    echo '</div>';

    $printHead = '
    <div class="print-only">
        <div class="print-header" style="display:flex; justify-content:center; align-items:center; border-bottom:3px solid #000; padding-bottom:15px; margin-bottom:25px;">
            <img src="'.h($logoFile).'" style="height:90px; width:auto;">
        </div>
    </div>';

    // ── PRINT FOOTER HELPER ──────────────────────────────────────────────
    $printFoot = '
    <div class="print-only">
        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #000; text-align: center; font-size: 11px; line-height: 1.6;">
            <div style="font-weight: 900; font-size: 14px; margin-bottom: 5px;">ZYRA</div>
            <div>TVT BABA TEMPLE · 712, Tiruvottiyur High Road, Ambattur</div>
            <div style="margin-top: 10px; font-style: italic; color: #666;">
                This is a computer-generated record and does not require a physical signature.
            </div>
        </div>
    </div>';

    // ── TAB: PERSONAL ─────────────────────────────────────────────────────
    echo '<div class="tab-panel active card" id="panel-personal" style="margin-top:0;">';
    echo $printHead;
    echo '<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0;">';
    echo '<div><h2 style="margin:0; font-size:1.2rem; font-weight:900;">👤 Personal Information</h2></div>';
    echo '<div style="display:flex; align-items:center; gap:20px;">';
    if($picUrl) echo '<img src="'.h($picUrl).'" style="height:90px; width:90px; border-radius:12px; object-fit:cover; border:1px solid var(--gray-200); margin-bottom:10px;">';
    echo '<button class="btn btn-sm secondary no-print" onclick="window.print()">🖨️ Print Details</button>';
    echo '</div></div>';
    $pData = [
        'Full Name'     => $emp['full_name'],
        'Email ID'      => $emp['email'],
        'Mobile Number' => $emp['phone'],
        'Date of Birth' => $emp['dob'],
        'Gender'        => $emp['gender'],
        'Marital Status'=> $emp['marital_status'],
        'Permanent Address'=> $emp['permanent_address'],
        'Current Address'  => $emp['current_address'],
    ];
    foreach($pData as $l=>$v) {
        echo '<div class="data-row"><div class="data-label">'.h($l).'</div><div class="data-value">'.nl2br(h((string)$v)).'</div></div>';
    }
    echo $printFoot;
    echo '</div>';

    // ── TAB: EMPLOYMENT ───────────────────────────────────────────────────
    echo '<div class="tab-panel card" id="panel-employment" style="margin-top:0;">';
    echo $printHead;
    echo '<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0;">';
    echo '<div><h2 style="margin:0; font-size:1.2rem; font-weight:900;">💼 Employment Details</h2></div>';
    echo '<div style="display:flex; align-items:center; gap:20px;">';
    if($picUrl) echo '<img src="'.h($picUrl).'" style="height:90px; width:90px; border-radius:12px; object-fit:cover; border:1px solid var(--gray-200); margin-bottom:10px;">';
    echo '<button class="btn btn-sm secondary no-print" onclick="window.print()">🖨️ Print Details</button>';
    echo '</div></div>';
    $eData = [
        'Employee ID'   => $employeeId,
        'Department'    => $emp['department'],
        'Designation'   => $emp['designation'],
        'Joining Date'  => $emp['date_of_joining'],
        'Monthly salary' => '₹'.number_format((float)$emp['monthly_salary'], 2),
    ];
    foreach($eData as $l=>$v) {
        echo '<div class="data-row"><div class="data-label">'.h($l).'</div><div class="data-value">'.h((string)$v).'</div></div>';
    }
    echo $printFoot;
    echo '</div>';

    // ── TAB: DOCUMENTS (IDENTITY) ──────────────────────────────────────────
    echo '<div class="tab-panel card" id="panel-identity" style="margin-top:0;">';
    echo '<h2 style="margin-bottom:20px; font-size:1.2rem; font-weight:900;">📄 Personal Documents</h2>';
    $iData = [
        'Aadhar Number' => $emp['aadhaar_number'],
        'PAN Number'    => $emp['pan_number'],
        'SSLC Number'   => $emp['sslc_number'],
        'HSC Number'    => $emp['hsc_number'],
    ];
    foreach($iData as $l=>$v) {
        if(!empty($v)) echo '<div class="data-row"><div class="data-label">'.h($l).'</div><div class="data-value">'.h((string)$v).'</div></div>';
    }
    echo '<div style="margin-top:30px; display:grid; grid-template-columns:repeat(auto-fill, minmax(200px,1fr)); gap:15px;">';
    $dTypes = ['aadhaar_doc'=>'Aadhar','pan_doc'=>'PAN','sslc_doc'=>'SSLC','hsc_doc'=>'HSC','resume'=>'Resume'];
    foreach($dTypes as $t=>$l) {
        if(!empty($docsByType[$t])) {
            foreach($docsByType[$t] as $d) {
                echo '<div style="padding:15px; background:var(--gray-50); border:1.5px solid var(--gray-200); border-radius:12px; text-align:center;">';
                echo '<div style="font-size:12px; font-weight:700; margin-bottom:10px;">'.h($l).'</div>';
                echo '<a href="download-document.php?doc_id='.$d['id'].'" class="btn btn-sm" target="_blank">Download</a>';
                echo '</div>';
            }
        }
    }
    echo '</div></div>';

    // ── TAB: RECORDS (OFFICE) ─────────────────────────────────────────────
    echo '<div class="tab-panel card" id="panel-records" style="margin-top:0;">';
    echo '<h2 style="margin-bottom:20px; font-size:1.2rem; font-weight:900;">🏢 Office Records</h2>';
    echo '<div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(240px,1fr)); gap:15px;">';
    $oTypes = ['offer_letter'=>'Offer Letter','hike_letter'=>'Hike Letter','experience_letter'=>'Experience Letter'];
    for($i=1;$i<=6;$i++) $oTypes["payslip_month_$i"] = "Payslip Month $i";
    foreach($oTypes as $t=>$l) {
        if(!empty($docsByType[$t])) {
            foreach($docsByType[$t] as $d) {
                echo '<div style="padding:15px; background:var(--gray-50); border:1.5px solid var(--gray-200); border-radius:12px; display:flex; justify-content:space-between; align-items:center;">';
                echo '<div style="font-weight:700; font-size:13px;">'.h($l).'</div>';
                echo '<a href="download-document.php?doc_id='.$d['id'].'" class="btn btn-sm" target="_blank">Download</a>';
                echo '</div>';
            }
        }
    }
    echo '</div></div>';

    echo '</div>'; // End Container
});
