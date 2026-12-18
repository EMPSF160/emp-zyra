<?php
declare(strict_types=1);

require_once __DIR__ . '/validation.php';

function render_header(string $title): void
{
    $safeTitle = h($title);
    $user = auth_current_user();
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"/>';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1"/>';
    echo '<meta name="description" content="Secure Employee Self-Service Portal — Onboarding, Payroll & Document Management"/>';
    echo "<title>{$safeTitle} | Zyra</title>";
    echo '<link rel="icon" type="image/png" href="' . $basePath . '/favicon.png"/>';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">';
    echo '<style>
        :root {
            --blue-900: #14181d;
            --blue-800: #1e242b;
            --blue-700: #d95200;
            --blue-600: #ff6a00;
            --blue-500: #ff7f1a;
            --blue-400: #ff9a42;
            --blue-300: #ffb878;
            --blue-200: #ffd4ad;
            --blue-100: #ffe8d1;
            --blue-50:  #fff5eb;
            --white: #ffffff;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-200: #e2e8f0;
            --gray-300: #cbd5e1;
            --gray-400: #94a3b8;
            --gray-500: #64748b;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1e293b;
            --gray-900: #0f172a;
            --text: #1e293b;
            --text-light: #475569;
            --text-muted: #94a3b8;
            --danger: #dc2626;
            --danger-bg: #fef2f2;
            --success: #059669;
            --success-bg: #ecfdf5;
            --warning: #d97706;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.06);
            --shadow-lg: 0 10px 40px rgba(0,0,0,0.10), 0 4px 12px rgba(0,0,0,0.06);
            --shadow-xl: 0 20px 60px rgba(0,0,0,0.12), 0 8px 24px rgba(0,0,0,0.08);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: "Inter", Arial, Helvetica, sans-serif;
            margin: 0;
            color: var(--text);
            background: var(--gray-50);
            min-height: 100vh;
            font-size: 15px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        /* ============ TOPBAR / NAVBAR ============ */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: var(--white);
            border-bottom: 1px solid var(--gray-200);
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .topbar-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
            gap: 16px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .brand-logo {
            height: 52px;
            width: auto;
            object-fit: contain;
            background: transparent;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .brand-name {
            font-size: 17px;
            font-weight: 800;
            color: var(--blue-700);
            letter-spacing: -0.3px;
        }

        .brand-tagline {
            font-size: 11px;
            color: var(--gray-400);
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .nav a {
            color: var(--gray-600);
            text-decoration: none;
            padding: 8px 14px;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 500;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .nav a:hover {
            color: var(--blue-600);
            background: var(--blue-50);
        }

        .nav .active {
            color: var(--blue-700);
            background: var(--blue-50);
            font-weight: 600;
        }

        .nav .nav-btn {
            background: var(--blue-600);
            color: var(--white) !important;
            padding: 9px 18px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            margin-left: 8px;
            transition: background 0.15s ease, transform 0.1s ease, box-shadow 0.15s ease;
            box-shadow: 0 2px 8px rgba(255,106,0,0.25);
        }

        .nav .nav-btn:hover {
            background: var(--blue-700) !important;
            box-shadow: 0 4px 16px rgba(255,106,0,0.35);
            transform: translateY(-1px);
        }

        .nav .nav-btn-outline {
            border: 1.5px solid var(--blue-300);
            color: var(--blue-700) !important;
            background: transparent;
            padding: 8px 16px;
            margin-left: 4px;
        }

        .nav .nav-btn-outline:hover {
            background: var(--blue-50) !important;
        }

        /* ============ CONTAINER ============ */
        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 32px 24px;
        }
        .container.no-top-padding {
            padding-top: 0;
        }

        /* ============ HERO SECTIONS ============ */
        .page-hero {
            background: linear-gradient(135deg, #161a20 0%, #242b33 58%, #ff6a00 100%);
            color: var(--white);
            padding: 72px 24px 60px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .page-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 80% 60% at 20% 20%, rgba(255,255,255,0.08), transparent),
                radial-gradient(ellipse 60% 80% at 80% 80%, rgba(255,255,255,0.05), transparent);
            pointer-events: none;
        }

        .page-hero .hero-icon {
            width: 64px;
            height: 64px;
            background: rgba(255,255,255,0.15);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 28px;
            backdrop-filter: blur(8px);
        }

        .page-hero h1 {
            font-size: 2.4rem;
            font-weight: 800;
            margin: 0 0 16px;
            letter-spacing: -0.5px;
            line-height: 1.2;
            position: relative;
        }

        .page-hero p {
            font-size: 1.05rem;
            opacity: 0.87;
            max-width: 600px;
            margin: 0 auto;
            font-weight: 400;
            position: relative;
        }

        /* Home hero bigger */
        .home-hero {
            padding: 100px 24px 80px;
        }

        .home-hero h1 {
            font-size: 3rem;
        }

        .hero-badges {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 28px;
            position: relative;
        }

        .hero-badge {
            background: rgba(255,255,255,0.15);
            color: var(--white);
            border: 1px solid rgba(255,255,255,0.25);
            padding: 6px 16px;
            border-radius: 100px;
            font-size: 13px;
            font-weight: 500;
            backdrop-filter: blur(6px);
        }

        .hero-actions {
            display: flex;
            gap: 14px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 36px;
            position: relative;
        }

        /* ============ CARDS ============ */
        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 24px;
            margin: 0 0 20px 0;
            box-shadow: var(--shadow-sm);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }

        .card:hover {
            box-shadow: var(--shadow-md);
        }

        .card.soft {
            background: var(--gray-50);
            border-color: var(--gray-200);
        }

        .card.blue-soft {
            background: var(--blue-50);
            border-color: var(--blue-100);
        }

        .card.elevated {
            box-shadow: var(--shadow-lg);
        }

        .card h3 {
            font-size: 1rem;
            font-weight: 700;
            color: var(--text);
            margin: 0 0 16px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--blue-100);
            letter-spacing: -0.2px;
        }

        .card h4 {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--blue-700);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 20px 0 10px;
        }

        .card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: var(--blue-50);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 16px;
            color: var(--blue-600);
        }

        /* ============ FEATURE GRID ============ */
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin: 32px 0;
        }

        .feature-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 28px 24px;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--blue-600), var(--blue-400));
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .feature-card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-3px);
            border-color: var(--blue-200);
        }

        .feature-card:hover::before {
            opacity: 1;
        }

        .feature-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--blue-600), var(--blue-400));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(255,106,0,0.3);
        }

        .feature-card h3 {
            font-size: 1rem;
            font-weight: 700;
            color: var(--text);
            margin: 0 0 10px;
            border: none;
            padding: 0;
        }

        .feature-card p {
            font-size: 0.9rem;
            color: var(--text-light);
            margin: 0;
            line-height: 1.6;
        }

        /* ============ STAT CARDS ============ */
        .stat-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin: 24px 0;
        }

        .stat-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 20px 24px;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--blue-700);
            letter-spacing: -1px;
        }

        .stat-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 4px;
        }

        /* ============ QUICK ACCESS PANEL ============ */
        .quick-access {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 32px 0;
        }

        .qa-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 24px;
            box-shadow: var(--shadow-sm);
        }

        /* ============ AUTH LAYOUT ============ */
        .auth-page {
            min-height: calc(100vh - 68px);
            background: linear-gradient(160deg, #14181d 0%, #222931 55%, #ff6a00 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            overflow: hidden;
        }

        .auth-page::before {
            content: "";
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 70% 50% at 15% 30%, rgba(255,255,255,0.06), transparent),
                radial-gradient(ellipse 50% 70% at 85% 70%, rgba(255,255,255,0.04), transparent);
        }

        .auth-container {
            display: grid;
            grid-template-columns: 1fr 420px;
            gap: 48px;
            max-width: 960px;
            width: 100%;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .auth-left {
            color: var(--white);
        }

        .auth-left .auth-logo {
            width: auto;
            height: 54px;
            border-radius: 12px;
            object-fit: contain;
            background: #ffffff;
            padding: 8px 16px;
            margin-bottom: 28px;
            box-shadow: var(--shadow-md);
        }

        .auth-left h1 {
            font-size: 2.4rem;
            font-weight: 800;
            margin: 0 0 16px;
            letter-spacing: -0.5px;
            line-height: 1.2;
        }

        .auth-left p {
            font-size: 1rem;
            opacity: 0.8;
            margin: 0 0 32px;
            line-height: 1.65;
        }

        .auth-features {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .auth-features li {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.92rem;
            opacity: 0.9;
        }

        .auth-features li .check {
            width: 24px;
            height: 24px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }

        .auth-right {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: 40px 36px;
            box-shadow: var(--shadow-xl);
        }

        .auth-right h2 {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--text);
            margin: 0 0 6px;
        }

        .auth-right .auth-sub {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin: 0 0 28px;
        }

        /* ============ FORM ELEMENTS ============ */
        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 6px;
            margin-top: 16px;
        }

        input, select, textarea {
            width: 100%;
            padding: 11px 14px;
            border-radius: var(--radius-sm);
            border: 1.5px solid var(--gray-200);
            background: var(--white);
            color: var(--text);
            font-family: "Inter", Arial, sans-serif;
            font-size: 14px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            outline: none;
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--blue-500);
            box-shadow: 0 0 0 3px rgba(255,106,0,0.14);
        }

        input::placeholder, textarea::placeholder {
            color: var(--gray-400);
        }

        /* ============ BUTTONS ============ */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 11px 22px;
            background: var(--blue-600);
            color: var(--white);
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            border-radius: var(--radius-sm);
            border: none;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.1s ease, box-shadow 0.15s ease;
            box-shadow: 0 2px 8px rgba(255,106,0,0.22);
            font-family: "Inter", Arial, sans-serif;
            white-space: nowrap;
        }

        .btn:hover {
            background: var(--blue-700);
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(255,106,0,0.32);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn.secondary {
            background: var(--white);
            color: var(--text);
            border: 1.5px solid var(--gray-300);
            box-shadow: var(--shadow-sm);
        }

        .btn.secondary:hover {
            background: var(--gray-50);
            border-color: var(--gray-400);
            box-shadow: var(--shadow-md);
        }

        .btn.btn-white {
            background: var(--white);
            color: var(--blue-700);
            border: none;
            box-shadow: 0 2px 12px rgba(0,0,0,0.12);
        }

        .btn.btn-white:hover {
            background: var(--blue-50);
            box-shadow: 0 4px 20px rgba(0,0,0,0.18);
        }

        .btn.btn-ghost {
            background: rgba(255,255,255,0.15);
            color: var(--white);
            border: 1.5px solid rgba(255,255,255,0.3);
            box-shadow: none;
            backdrop-filter: blur(6px);
        }

        .btn.btn-ghost:hover {
            background: rgba(255,255,255,0.25);
            box-shadow: none;
        }

        .btn.btn-sm {
            padding: 7px 14px;
            font-size: 13px;
        }

        .btn.btn-danger {
            background: var(--danger);
            box-shadow: 0 2px 8px rgba(220,38,38,0.22);
        }

        .btn.btn-danger:hover {
            background: #b91c1c;
        }

        /* ============ TABLES ============ */
        .table-wrapper {
            border-radius: var(--radius-md);
            border: 1px solid var(--gray-200);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        thead tr {
            background: var(--gray-50);
            border-bottom: 2px solid var(--blue-100);
        }

        th {
            padding: 12px 16px;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            color: var(--blue-700);
            text-transform: uppercase;
            letter-spacing: 0.7px;
            white-space: nowrap;
        }

        td {
            padding: 13px 16px;
            text-align: left;
            font-size: 14px;
            color: var(--text);
            border-bottom: 1px solid var(--gray-100);
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: var(--blue-50);
        }

        /* Key-value pair in detail cards */
        .kv-table th {
            background: var(--gray-50);
            color: var(--text-muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            width: 200px;
            border-bottom: 1px solid var(--gray-100);
        }

        .kv-table td {
            font-size: 14px;
            font-weight: 500;
            border-bottom: 1px solid var(--gray-100);
        }

        /* ============ ALERTS / MESSAGES ============ */
        .error {
            background: var(--danger-bg);
            color: var(--danger);
            border: 1px solid #fecaca;
            border-radius: var(--radius-sm);
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 500;
            margin: 12px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .success {
            background: var(--success-bg);
            color: var(--success);
            border: 1px solid #a7f3d0;
            border-radius: var(--radius-sm);
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 500;
            margin: 12px 0;
        }

        .muted {
            color: var(--text-muted);
        }

        /* ============ PAGE HEADER ROW ============ */
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 24px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--gray-200);
        }

        .page-header h1 {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--text);
            margin: 0;
            letter-spacing: -0.5px;
        }

        .page-header .page-subtitle {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin: 4px 0 0;
        }

        .page-header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* ============ BREADCRUMB ============ */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 20px;
        }

        .breadcrumb a {
            color: var(--blue-600);
            text-decoration: none;
            font-weight: 500;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .breadcrumb-sep {
            color: var(--gray-300);
        }

        /* ============ BADGE / PILL ============ */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 100px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-blue   { background: var(--blue-50);  color: var(--blue-700);  border: 1px solid var(--blue-100); }
        .badge-green  { background: var(--success-bg); color: var(--success); border: 1px solid #a7f3d0; }
        .badge-red    { background: var(--danger-bg);  color: var(--danger);  border: 1px solid #fecaca; }
        .badge-gray   { background: var(--gray-100); color: var(--gray-600);  border: 1px solid var(--gray-200); }

        /* ============ SECTION TITLE ============ */
        .section-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text);
            margin: 0 0 6px;
        }

        .section-sub {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin: 0;
        }

        /* ============ ROW / COL LAYOUTS ============ */
        .row {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .col {
            flex: 1;
            min-width: 260px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        /* ============ SEPARATOR ============ */
        hr.sep {
            border: none;
            border-top: 1px solid var(--gray-100);
            margin: 20px 0;
        }

        /* ============ SECTION LABELS ============ */
        .section-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--blue-600);
            margin: 0 0 8px;
        }

        /* ============ INFO BOX ============ */
        .info-box {
            background: var(--blue-50);
            border: 1px solid var(--blue-100);
            border-left: 4px solid var(--blue-600);
            border-radius: var(--radius-sm);
            padding: 14px 16px;
            font-size: 14px;
            color: var(--blue-800);
            margin: 12px 0;
        }

        /* ============ FOOTER ============ */
        .footer {
            background: var(--white);
            border-top: 1px solid var(--gray-200);
            margin-top: 60px;
        }

        .footer-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 40px 24px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 40px;
        }

        .footer-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .footer-brand img {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            object-fit: contain;
        }

        .footer-brand span {
            font-size: 15px;
            font-weight: 700;
            color: var(--blue-700);
        }

        .footer-desc {
            font-size: 0.875rem;
            color: var(--text-muted);
            line-height: 1.6;
            margin: 0;
        }

        .footer-heading {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--text);
            margin: 0 0 16px;
        }

        .footer-links {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .footer-links a {
            font-size: 14px;
            color: var(--text-muted);
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .footer-links a:hover {
            color: var(--blue-600);
        }

        .footer-bottom {
            background: var(--gray-50);
            border-top: 1px solid var(--gray-200);
            padding: 16px 24px;
            text-align: center;
            font-size: 13px;
            color: var(--text-muted);
        }

        /* ============ ANIMATIONS ============ */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to   { opacity: 1; }
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .animate-fade-up  { animation: fadeInUp 0.5s ease both; }
        .animate-fade     { animation: fadeIn   0.4s ease both; }

        .delay-1 { animation-delay: 0.05s; }
        .delay-2 { animation-delay: 0.10s; }
        .delay-3 { animation-delay: 0.15s; }
        .delay-4 { animation-delay: 0.20s; }

        /* ============ CODE ============ */
        code {
            background: var(--gray-100);
            color: var(--blue-700);
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 12px;
            font-family: "Courier New", monospace;
        }

        /* ============ MOBILE ============ */
        @media (max-width: 768px) {
            .topbar-inner { padding: 0 12px; height: 56px; }
            .brand-logo { height: 42px; }
            .brand-tagline { display: none; }
            .container { padding: 20px 16px; }
            .page-hero { padding: 48px 16px 40px; }
            .page-hero h1 { font-size: 1.75rem; }
            .home-hero h1 { font-size: 2rem; }
            .auth-container { grid-template-columns: 1fr; }
            .auth-left { text-align: center; }
            .auth-left .auth-logo { margin: 0 auto 20px; }
            .auth-right { padding: 28px 22px; }
            .footer-inner { grid-template-columns: 1fr; gap: 28px; }
            .nav {
                overflow-x: auto;
                max-width: 62vw;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }
            .nav::-webkit-scrollbar { display: none; }
            .nav a { padding: 6px 8px; font-size: 12px; }
            .quick-access { grid-template-columns: 1fr; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .hero-actions { flex-direction: column; align-items: center; }
        }

        @media (max-width: 480px) {
            .topbar-inner { gap: 8px; }
            .brand-logo { height: 38px; }
            .container { padding: 16px 12px; }
            .nav { max-width: 58vw; }
            .nav .nav-btn { display: none; }
            .nav a { font-size: 11px; padding: 6px 7px; }
        }

        /* ============ SCROLLBAR ============ */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--gray-100); }
        ::-webkit-scrollbar-thumb { background: var(--blue-300); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--blue-500); }

        /* ============ SELECTION ============ */
        ::selection { background: rgba(255,106,0,0.18); color: var(--blue-800); }

        /* Legacy compatibility */
        .auth-hero, .grid-hero, .auth-wrap, .auth-illustration, .auth-bullets { all: unset; display: block; }
    </style></head><body>';

    // NAVBAR
    echo '<header class="topbar">';
    echo '<div class="topbar-inner">';
    echo '<a href="' . $basePath . '/" class="brand">';
    echo '<img src="' . $basePath . '/logo.png?v=2" alt="Zyra" class="brand-logo"/>';
    echo '</a>';

    echo '<nav class="nav">';
    $page = basename($_SERVER['PHP_SELF']);
    echo '<a ' . ($page === 'index.php' ? 'class="active"' : '') . ' href="index.php">Home</a>';

    if ($user) {
        if ($user['role'] === 'EMPLOYEE') {
            echo '<a ' . ($page === 'dashboard-employee.php' ? 'class="active"' : '') . ' href="dashboard-employee.php">My Dashboard</a>';
        } elseif (in_array($user['role'], ['MD', 'HR'])) {
            echo '<a ' . ($page === 'admin-employee-list.php' ? 'class="active"' : '') . ' href="admin-employee-list.php">Employees</a>';
            if ($user['role'] === 'MD') {
                echo '<a ' . ($page === 'register-hr.php' ? 'class="active"' : '') . ' href="register-hr.php">Register HR</a>';
                echo '<a ' . ($page === 'register-employee.php' ? 'class="active"' : '') . ' href="register-employee.php">+ Employee</a>';
            } else {
                echo '<a ' . ($page === 'register-employee.php' ? 'class="active"' : '') . ' href="register-employee.php">+ Employee</a>';
            }
        }
        $roleLabel = match($user['role'] ?? '') {
            'MD' => '👑 MD',
            'HR' => '🏢 HR',
            'EMPLOYEE' => '👤 ' . explode(' ', (string)($user['full_name'] ?? 'Employee'))[0],
            default => $user['role'] ?? 'User',
        };
        echo '<span style="font-size:13px;color:var(--text-muted);padding:0 8px;border-left:1px solid var(--gray-200);margin-left:4px;">' . h($roleLabel) . '</span>';
        echo '<a href="logout.php" class="nav-btn-outline" style="border:1.5px solid var(--gray-300);color:var(--gray-600)!important;padding:8px 16px;border-radius:8px;font-size:14px;font-weight:500;background:var(--white);margin-left:8px;transition:all .15s;">Logout</a>';
    } else {
        echo '<a ' . ($page === 'login-employee.php' ? 'class="active"' : '') . ' href="login-employee.php">Employee Login</a>';
        echo '<a ' . ($page === 'login-hr.php' ? 'class="active"' : '') . ' href="login-hr.php">HR Login</a>';
        echo '<a href="login-md.php" title="Admin Access" style="font-size:20px; padding:4px 8px; opacity:0.75; line-height:1;" aria-label="Admin">🔐</a>';
    }
    echo '</nav>';
    echo '</div></header>';
}

function render_footer(): void
{
    $year = date('Y');
    echo '<footer class="footer">';
    echo '<div class="footer-inner">';

    // Brand column
    echo '<div>';
    echo '<div class="footer-brand"><img src="logo.png?v=2" style="height:60px; width:auto;" alt="Zyra"/></div>';
    echo '<p class="footer-desc">A secure, modern HR platform for employee onboarding, payroll management, and employee self-service.</p>';
    echo '</div>';

    // Quick links
    echo '<div>';
    echo '<div class="footer-heading">Quick Access</div>';
    echo '<ul class="footer-links">';
    echo '<li><a href="index.php">Home</a></li>';
    echo '<li><a href="login-employee.php">Employee Login</a></li>';
    echo '<li><a href="login-hr.php">HR Portal</a></li>';
    echo '</ul>';
    echo '</div>';

    // Contact
    echo '<div>';
    echo '<div class="footer-heading">Contact</div>';
    echo '<ul class="footer-links" style="color:var(--gray-500); font-size:13px; line-height:1.8;">';
    echo '<li style="font-weight:700; color:var(--text);">TVT BABA TEMPLE</li>';
    echo '<li>4/5 Justdial (44) · Hindu temple</li>';
    echo '<li>712, Tiruvottiyur High Road, Ambattur</li>';
    echo '</ul>';
    echo '</div>';

    echo '</div>';
    echo '<div class="footer-bottom">';
    echo '© ' . h((string)$year) . ' Zyra. All rights reserved. &nbsp;·&nbsp; Secure HR & Payroll Management System';
    echo '</div>';
    echo '</footer>';
    echo '</body></html>';
}

function render_page(string $title, callable $body): void
{
    render_header($title);
    $page = basename($_SERVER['PHP_SELF'] ?? '');
    $containerClass = 'container animate-fade-up';
    if ($page === 'index.php') {
        $containerClass .= ' no-top-padding';
    }
    echo '<div class="' . h($containerClass) . '">';
    $body();
    echo '</div>';
    render_footer();
}
