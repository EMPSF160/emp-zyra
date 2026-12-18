<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

render_page('Welcome', function (): void {
    $user = auth_current_user();

    echo '</div>'; // close default container opened by render_page
    echo '<style>
        /* ============ ZYRA HOME REDESIGN ============ */
        .zyra-hero {
            position: relative;
            background: radial-gradient(circle at 85% 20%, rgba(255, 106, 0, 0.24), transparent 45%),
                        radial-gradient(circle at 15% 85%, rgba(255, 133, 27, 0.14), transparent 40%),
                        linear-gradient(135deg, #11151a 0%, #1c222a 55%, #232a34 100%);
            color: #ffffff;
            padding: 76px 24px 88px;
            overflow: hidden;
        }
        .zyra-hero::after {
            content: "";
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none;
        }
        .zyra-hero-inner {
            position: relative;
            z-index: 2;
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 48px;
            align-items: center;
        }
        .zyra-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 106, 0, 0.16);
            border: 1px solid rgba(255, 106, 0, 0.4);
            color: #ffa35c;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        .zyra-hero h1 {
            font-size: 3.1rem;
            font-weight: 900;
            line-height: 1.12;
            letter-spacing: -1.2px;
            margin: 0 0 18px;
        }
        .zyra-hero h1 span {
            background: linear-gradient(90deg, #ff6a00, #ffa347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .zyra-hero-sub {
            font-size: 1.08rem;
            color: #cbd5e1;
            max-width: 540px;
            margin: 0 0 28px;
            line-height: 1.65;
        }
        .zyra-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 28px;
        }
        .zyra-btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #ff6a00 0%, #ff851b 100%);
            color: #ffffff;
            padding: 13px 26px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 15px;
            text-decoration: none;
            box-shadow: 0 8px 24px rgba(255, 106, 0, 0.35);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .zyra-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(255, 106, 0, 0.45);
        }
        .zyra-btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.08);
            border: 1.5px solid rgba(255, 255, 255, 0.24);
            color: #ffffff;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 15px;
            text-decoration: none;
            backdrop-filter: blur(8px);
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .zyra-btn-secondary:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.45);
        }
        .zyra-trust-row {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            font-size: 13px;
            color: #94a3b8;
        }
        .zyra-trust-row span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .zyra-trust-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #ff6a00;
            display: inline-block;
        }

        /* Hero Right Preview Card */
        .zyra-preview-card {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 20px;
            padding: 24px;
            backdrop-filter: blur(16px);
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
        }
        .zyra-preview-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 16px;
            margin-bottom: 18px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .zyra-preview-logo {
            background: #ffffff;
            padding: 6px 12px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
        }
        .zyra-preview-logo img {
            height: 26px;
            width: auto;
        }
        .zyra-status-chip {
            font-size: 11px;
            font-weight: 700;
            color: #34d399;
            background: rgba(52, 211, 153, 0.14);
            border: 1px solid rgba(52, 211, 153, 0.3);
            padding: 4px 10px;
            border-radius: 999px;
        }
        .zyra-preview-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .zyra-mini-tile {
            background: rgba(17, 21, 26, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 14px;
        }
        .zyra-mini-tile .t-icon {
            font-size: 1.35rem;
            margin-bottom: 6px;
        }
        .zyra-mini-tile .t-title {
            font-size: 13px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 2px;
        }
        .zyra-mini-tile .t-desc {
            font-size: 11.5px;
            color: #94a3b8;
            line-height: 1.4;
        }

        /* Overlapping Highlights Strip */
        .zyra-highlights-wrap {
            max-width: 1200px;
            margin: -36px auto 0;
            padding: 0 24px;
            position: relative;
            z-index: 5;
        }
        .zyra-highlights {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }
        .zyra-hl-card {
            background: #ffffff;
            border: 1px solid var(--gray-200);
            border-top: 3px solid #ff6a00;
            border-radius: 14px;
            padding: 20px 18px;
            box-shadow: var(--shadow-md);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .zyra-hl-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }
        .zyra-hl-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--blue-50);
            color: #ff6a00;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 12px;
        }
        .zyra-hl-card h4 {
            margin: 0 0 4px;
            font-size: 14px;
            font-weight: 700;
            color: var(--text);
        }
        .zyra-hl-card p {
            margin: 0;
            font-size: 12.5px;
            color: var(--text-muted);
            line-height: 1.45;
        }

        /* Role Cards (2 balanced columns) */
        .zyra-role-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 52px;
        }
        .zyra-role-card {
            border-radius: 18px;
            padding: 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .zyra-role-card:hover {
            transform: translateY(-3px);
        }
        .zyra-role-light {
            background: #ffffff;
            border: 1px solid var(--gray-200);
            box-shadow: var(--shadow-md);
        }
        .zyra-role-dark {
            background: linear-gradient(145deg, #161a20 0%, #232a34 100%);
            color: #ffffff;
            border: 1px solid #2d3540;
            box-shadow: var(--shadow-lg);
        }
        .zyra-role-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 14px;
            width: fit-content;
        }
        .zyra-role-light .zyra-role-badge {
            background: var(--blue-50);
            color: var(--blue-700);
        }
        .zyra-role-dark .zyra-role-badge {
            background: rgba(255, 106, 0, 0.2);
            color: #ffa35c;
        }

        /* CTA Strip */
        .zyra-cta-banner {
            background: linear-gradient(135deg, #161a20 0%, #242b33 55%, #ff6a00 100%);
            border-radius: 20px;
            padding: 40px 36px;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 48px;
            box-shadow: var(--shadow-lg);
        }
        .zyra-cta-banner h3 {
            margin: 0 0 6px;
            font-size: 1.5rem;
            font-weight: 800;
        }
        .zyra-cta-banner p {
            margin: 0;
            color: #e2e8f0;
            font-size: 0.95rem;
        }

        @media (max-width: 960px) {
            .zyra-hero-inner { grid-template-columns: 1fr; text-align: center; }
            .zyra-hero-sub { margin-left: auto; margin-right: auto; }
            .zyra-hero-actions, .zyra-trust-row { justify-content: center; }
            .zyra-highlights { grid-template-columns: repeat(2, 1fr); }
            .zyra-role-grid { grid-template-columns: 1fr; }
            .zyra-cta-banner { flex-direction: column; text-align: center; }
        }
        @media (max-width: 560px) {
            .zyra-hero { padding: 52px 18px 68px; }
            .zyra-hero h1 { font-size: 2.1rem; }
            .zyra-highlights { grid-template-columns: 1fr; }
            .zyra-preview-grid { grid-template-columns: 1fr; }
        }
    </style>';

    // HERO SECTION
    echo '<section class="zyra-hero">';
    echo '  <div class="zyra-hero-inner">';
    echo '    <div class="animate-fade-up">';
    echo '      <div class="zyra-pill">✦ Zyra HR &amp; Payroll Suite</div>';
    echo '      <h1>Modern Workforce &amp; <span>Payroll Portal</span></h1>';
    echo '      <p class="zyra-hero-sub">Streamline employee onboarding, secure KYC &amp; bank verification, payroll runs, and instant self-service payslip downloads in one unified workspace.</p>';
    echo '      <div class="zyra-hero-actions">';
    if ($user) {
        if ($user['role'] === 'EMPLOYEE') {
            echo '        <a class="zyra-btn-primary" href="dashboard-employee.php">Go to My Dashboard →</a>';
        } else {
            echo '        <a class="zyra-btn-primary" href="admin-employee-list.php">Open Admin Panel →</a>';
        }
        echo '        <a class="zyra-btn-secondary" href="logout.php">Sign Out</a>';
    } else {
        echo '        <a class="zyra-btn-primary" href="login-employee.php">Employee Login →</a>';
        echo '        <a class="zyra-btn-secondary" href="login-hr.php">HR Manager Login</a>';
    }
    echo '      </div>';
    echo '      <div class="zyra-trust-row">';
    echo '        <span><i class="zyra-trust-dot"></i> Role-Based Security</span>';
    echo '        <span><i class="zyra-trust-dot"></i> Encrypted KYC Vault</span>';
    echo '        <span><i class="zyra-trust-dot"></i> Automated Payslips</span>';
    echo '      </div>';
    echo '    </div>';

    echo '    <div class="zyra-preview-card animate-fade-up" style="animation-delay:.1s;">';
    echo '      <div class="zyra-preview-top">';
    echo '        <span class="zyra-preview-logo"><img src="logo.png?v=2" alt="Zyra"/></span>';
    echo '        <span class="zyra-status-chip">● Portal Online</span>';
    echo '      </div>';
    echo '      <div class="zyra-preview-grid">';
    foreach ([
        ['🧑‍💼', 'Employee Profiles', 'Personal, statutory & bank records'],
        ['💰', 'Payroll Engine', 'Monthly salary runs & deductions'],
        ['📄', 'Instant Payslips', 'View & download PDF payslips'],
        ['🔒', 'Document Vault', 'PAN, Aadhaar, UAN & offer letters'],
    ] as [$ico, $t, $d]) {
        echo '        <div class="zyra-mini-tile">';
        echo '          <div class="t-icon">' . $ico . '</div>';
        echo '          <div class="t-title">' . h($t) . '</div>';
        echo '          <div class="t-desc">' . h($d) . '</div>';
        echo '        </div>';
    }
    echo '      </div>';
    echo '    </div>';
    echo '  </div>';
    echo '</section>';

    // HIGHLIGHTS STRIP
    echo '<div class="zyra-highlights-wrap">';
    echo '  <div class="zyra-highlights">';
    foreach ([
        ['🧑‍💼', 'Unified Profiles', 'Full personal, KYC & bank data in one place'],
        ['🔐', 'Role-Based Tiers', 'Dedicated Employee, HR & Admin access'],
        ['📁', 'Document Vault', 'Store and retrieve employee documents safely'],
        ['⚡', 'Fast Onboarding', 'Streamlined end-to-end employee registration'],
    ] as [$icon, $label, $sub]) {
        echo '    <div class="zyra-hl-card animate-fade-up">';
        echo '      <div class="zyra-hl-icon">' . $icon . '</div>';
        echo '      <h4>' . h($label) . '</h4>';
        echo '      <p>' . h($sub) . '</p>';
        echo '    </div>';
    }
    echo '  </div>';
    echo '</div>';

    // MAIN CONTAINER
    echo '<div class="container animate-fade-up" style="animation-delay:.1s;">';

    // FEATURES
    echo '<div style="text-align:center;margin:48px 0 12px;">';
    echo '  <div class="section-label">Platform Capabilities</div>';
    echo '  <h2 style="font-size:1.75rem;font-weight:800;color:var(--text);margin:8px 0 10px;letter-spacing:-.4px;">Everything your HR team needs</h2>';
    echo '  <p style="color:var(--text-muted);max-width:560px;margin:0 auto;font-size:.95rem;">Built for speed, clarity, and secure self-service across the entire employee lifecycle.</p>';
    echo '</div>';

    echo '<div class="feature-grid">';
    foreach ([
        ['🧑‍💼', 'Employee Onboarding', 'Register new or existing employees with personal info, KYC, education, bank details, and tax info.'],
        ['🏦', 'Bank & KYC Management', 'Securely store government IDs, PAN, bank account, IFSC, and PF/UAN/ESIC numbers.'],
        ['📋', 'Employee Records', 'Maintain complete, searchable employee records with statutory and employment history.'],
        ['📁', 'Document Vault', 'Upload, verify, and download KYC, educational, and office documents anytime.'],
        ['💰', 'Payroll & Payslips', 'Run monthly payroll and generate clean, print-ready employee payslips in seconds.'],
        ['👥', 'Role-Based Access', 'Strict access control so MD, HR, and Employees see only what they are authorized to view.'],
    ] as $i => [$icon, $title, $desc]) {
        echo '<div class="feature-card animate-fade-up" style="animation-delay:' . ($i * 0.05) . 's;">';
        echo '  <div class="feature-icon">' . $icon . '</div>';
        echo '  <h3>' . h($title) . '</h3>';
        echo '  <p>' . h($desc) . '</p>';
        echo '</div>';
    }
    echo '</div>';

    // QUICK ACCESS BY ROLE
    echo '<div style="margin:52px 0 16px;">';
    echo '  <div class="section-label">Get Started</div>';
    echo '  <h2 style="font-size:1.5rem;font-weight:800;color:var(--text);margin:8px 0 20px;">Choose Your Portal</h2>';
    echo '</div>';

    echo '<div class="zyra-role-grid">';
    echo '  <div class="zyra-role-card zyra-role-light">';
    echo '    <div>';
    echo '      <span class="zyra-role-badge">Self-Service</span>';
    echo '      <h3 style="margin:0 0 10px;font-size:1.35rem;font-weight:800;">👤 Employee Portal</h3>';
    echo '      <p style="margin:0 0 24px;color:var(--text-light);font-size:0.95rem;">View your personal profile, update payment details, access KYC documents, and download monthly payslips.</p>';
    echo '    </div>';
    echo '    <a class="btn" href="login-employee.php" style="width:100%;justify-content:center;padding:12px 20px;">Employee Login →</a>';
    echo '  </div>';

    echo '  <div class="zyra-role-card zyra-role-dark">';
    echo '    <div>';
    echo '      <span class="zyra-role-badge">Management</span>';
    echo '      <h3 style="margin:0 0 10px;font-size:1.35rem;font-weight:800;color:#ffffff;">🏢 HR Manager Portal</h3>';
    echo '      <p style="margin:0 0 24px;color:#cbd5e1;font-size:0.95rem;">Onboard employees, verify submitted documents, manage salary structures, and execute payroll runs.</p>';
    echo '    </div>';
    echo '    <a class="zyra-btn-primary" href="login-hr.php" style="width:100%;justify-content:center;">HR Login →</a>';
    echo '  </div>';
    echo '</div>';

    // BOTTOM CTA BANNER
    if (!$user) {
        echo '<div class="zyra-cta-banner">';
        echo '  <div>';
        echo '    <h3>Ready to access your Zyra workspace?</h3>';
        echo '    <p>Sign in with your Employee or HR credentials to get started.</p>';
        echo '  </div>';
        echo '  <div style="display:flex;gap:12px;flex-wrap:wrap;">';
        echo '    <a class="btn btn-white" href="login-employee.php">Employee Login</a>';
        echo '    <a class="zyra-btn-secondary" href="login-hr.php">HR Portal</a>';
        echo '  </div>';
        echo '</div>';
    }
});
