<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta name="description" content="Zyra — Secure Employee Self-Service Portal, Onboarding & Payroll Management"/>
    <title>@yield('title', 'Welcome') | Zyra</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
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
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.06);
            --shadow-lg: 0 10px 40px rgba(0,0,0,0.10), 0 4px 12px rgba(0,0,0,0.06);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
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
            display: flex;
            flex-direction: column;
        }
        .topbar {
            position: sticky; top: 0; z-index: 100;
            background: var(--white);
            border-bottom: 1px solid var(--gray-200);
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .topbar-inner {
            max-width: 1280px; margin: 0 auto; padding: 0 24px;
            display: flex; align-items: center; justify-content: space-between;
            height: 64px; gap: 16px;
        }
        .brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .brand-logo { height: 48px; width: auto; object-fit: contain; }
        .nav { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .nav a {
            color: var(--gray-600); text-decoration: none; padding: 8px 14px;
            border-radius: var(--radius-sm); font-size: 14px; font-weight: 500;
            transition: all 0.15s ease; white-space: nowrap;
        }
        .nav a:hover { color: var(--blue-600); background: var(--blue-50); }
        .nav .active { color: var(--blue-700); background: var(--blue-50); font-weight: 600; }
        .container { max-width: 1200px; width: 100%; margin: 0 auto; padding: 32px 24px; flex: 1; }
        .card {
            background: var(--white); border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg); padding: 24px; box-shadow: var(--shadow-sm);
            margin-bottom: 20px;
        }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 18px; border-radius: var(--radius-sm);
            background: var(--blue-600); color: var(--white); text-decoration: none;
            font-weight: 600; font-size: 14px; border: none; cursor: pointer;
            box-shadow: 0 2px 8px rgba(255,106,0,0.22); transition: all 0.15s ease;
        }
        .btn:hover { background: var(--blue-700); transform: translateY(-1px); }
        .btn.secondary { background: var(--white); color: var(--text); border: 1.5px solid var(--gray-300); box-shadow: none; }
        .btn.secondary:hover { background: var(--gray-100); }
        .btn.danger { background: var(--danger); box-shadow: none; }
        .btn.danger:hover { background: #b91c1c; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        .btn-white { background: var(--white); color: var(--blue-700); }
        .btn-white:hover { background: var(--blue-50); }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .feature-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin: 28px 0; }
        .feature-card {
            background: var(--white); border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg); padding: 24px; box-shadow: var(--shadow-sm);
        }
        .feature-icon {
            width: 44px; height: 44px; border-radius: 12px; background: var(--blue-50);
            display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin-bottom: 14px;
        }
        .feature-card h3 { margin: 0 0 8px; font-size: 1.05rem; font-weight: 700; }
        .feature-card p { margin: 0; font-size: 0.9rem; color: var(--text-light); }
        .section-label {
            font-size: 12px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.8px; color: var(--blue-600);
        }
        .page-header {
            display: flex; align-items: flex-end; justify-content: space-between;
            gap: 16px; margin-bottom: 24px; flex-wrap: wrap;
        }
        .page-header h1 { margin: 4px 0; font-size: 1.75rem; font-weight: 800; }
        .page-subtitle { margin: 0; color: var(--text-muted); font-size: 0.9rem; }
        .page-header-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        label { display: block; font-size: 13px; font-weight: 600; color: var(--gray-700); margin-bottom: 6px; }
        input, select, textarea {
            width: 100%; padding: 10px 12px; border: 1.5px solid var(--gray-300);
            border-radius: var(--radius-sm); font-family: inherit; font-size: 14px;
            background: var(--white); color: var(--text);
        }
        input:focus, select:focus, textarea:focus {
            outline: none; border-color: var(--blue-600);
            box-shadow: 0 0 0 3px rgba(255,106,0,0.14);
        }
        .error {
            background: var(--danger-bg); color: var(--danger);
            border: 1px solid #fecaca; padding: 12px 16px; border-radius: var(--radius-sm);
            margin-bottom: 16px; font-size: 14px; font-weight: 500;
        }
        .success {
            background: var(--success-bg); color: var(--success);
            border: 1px solid #a7f3d0; padding: 12px 16px; border-radius: var(--radius-sm);
            margin-bottom: 16px; font-size: 14px; font-weight: 500;
        }
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 12px 14px; border-bottom: 1px solid var(--gray-200); }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--gray-500); background: var(--gray-50); }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge-blue { background: var(--blue-50); color: var(--blue-700); border: 1px solid var(--blue-100); }
        .badge-green { background: var(--success-bg); color: var(--success); border: 1px solid #a7f3d0; }
        .auth-page {
            min-height: calc(100vh - 64px);
            background: linear-gradient(160deg, #14181d 0%, #222931 55%, #ff6a00 100%);
            display: flex; align-items: center; justify-content: center; padding: 40px 20px;
        }
        .auth-container {
            display: grid; grid-template-columns: 1fr 420px; gap: 48px;
            max-width: 960px; width: 100%; align-items: center;
        }
        .auth-left { color: var(--white); }
        .auth-left .auth-logo {
            width: auto; height: 54px; border-radius: 12px; object-fit: contain;
            background: #ffffff; padding: 8px 16px; margin-bottom: 24px; box-shadow: var(--shadow-md);
        }
        .auth-left h2 { font-size: 2rem; font-weight: 800; margin: 0 0 12px; }
        .auth-left p { color: #cbd5e1; margin: 0 0 20px; }
        .auth-right {
            background: var(--white); border-radius: var(--radius-lg);
            padding: 32px; box-shadow: var(--shadow-lg);
        }
        .footer { background: var(--white); border-top: 1px solid var(--gray-200); margin-top: auto; }
        .footer-inner {
            max-width: 1280px; margin: 0 auto; padding: 40px 24px;
            display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 40px;
        }
        .footer-heading {
            font-size: 12px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.8px; color: var(--text); margin: 0 0 14px;
        }
        .footer-links { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px; }
        .footer-links a { font-size: 14px; color: var(--text-muted); text-decoration: none; }
        .footer-links a:hover { color: var(--blue-600); }
        .footer-bottom {
            background: var(--gray-50); border-top: 1px solid var(--gray-200);
            padding: 16px 24px; text-align: center; font-size: 13px; color: var(--text-muted);
        }
        @media (max-width: 900px) {
            .grid-2, .grid-3, .feature-grid, .auth-container, .footer-inner { grid-template-columns: 1fr; }
        }
    </style>
    @stack('styles')
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="{{ route('home') }}" class="brand">
            <img src="{{ asset('logo.png?v=2') }}" alt="Zyra" class="brand-logo"/>
        </a>
        <nav class="nav">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
            @if($portalUser)
                @if($portalUser->isEmployee())
                    <a href="{{ route('employee.dashboard') }}" class="{{ request()->routeIs('employee.dashboard') ? 'active' : '' }}">My Dashboard</a>
                @else
                    <a href="{{ route('admin.employees.index') }}" class="{{ request()->routeIs('admin.employees.index') ? 'active' : '' }}">Employees</a>
                    <a href="{{ route('admin.employees.create') }}" class="{{ request()->routeIs('admin.employees.create') ? 'active' : '' }}">+ Employee</a>
                    <a href="{{ route('admin.payroll.index') }}" class="{{ request()->routeIs('admin.payroll.*') ? 'active' : '' }}">Payroll</a>
                    @if($portalUser->isMd())
                        <a href="{{ route('admin.hr.create') }}" class="{{ request()->routeIs('admin.hr.*') ? 'active' : '' }}">Register HR</a>
                    @endif
                @endif
                <span style="font-size:13px;color:var(--text-muted);padding:0 8px;border-left:1px solid var(--gray-200);margin-left:4px;">
                    {{ $portalUser->role === 'MD' ? '👑 MD' : ($portalUser->role === 'HR' ? '🏢 HR' : '👤 ' . explode(' ', $portalUser->full_name ?: 'Employee')[0]) }}
                </span>
                <form method="POST" action="{{ route('logout') }}" style="display:inline;margin:0;">
                    @csrf
                    <button type="submit" class="btn secondary btn-sm" style="margin-left:6px;">Logout</button>
                </form>
            @else
                <a href="{{ route('login.employee') }}" class="{{ request()->routeIs('login.employee') ? 'active' : '' }}">Employee Login</a>
                <a href="{{ route('login.hr') }}" class="{{ request()->routeIs('login.hr') ? 'active' : '' }}">HR Login</a>
                <a href="{{ route('login.md') }}" title="Admin Access" style="font-size:18px;padding:4px 8px;opacity:0.75;" aria-label="Admin">🔐</a>
            @endif
        </nav>
    </div>
</header>

@hasSection('full_bleed')
    @yield('content')
@else
    <main class="container">
        @if(session('success'))
            <div class="success">✅ {{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="error">⚠️ {{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="error">
                @foreach($errors->all() as $err)
                    <div>⚠️ {{ $err }}</div>
                @endforeach
            </div>
        @endif
        @yield('content')
    </main>
@endif

<footer class="footer">
    <div class="footer-inner">
        <div>
            <div style="margin-bottom:12px;">
                <img src="{{ asset('logo.png?v=2') }}" style="height:54px;width:auto;" alt="Zyra"/>
            </div>
            <p style="font-size:0.875rem;color:var(--text-muted);margin:0;">
                A secure, modern HR platform for employee onboarding, payroll management, and employee self-service.
            </p>
        </div>
        <div>
            <div class="footer-heading">Quick Access</div>
            <ul class="footer-links">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('login.employee') }}">Employee Login</a></li>
                <li><a href="{{ route('login.hr') }}">HR Portal</a></li>
            </ul>
        </div>
        <div>
            <div class="footer-heading">Contact</div>
            <ul class="footer-links" style="color:var(--gray-500);font-size:13px;line-height:1.8;">
                <li style="font-weight:700;color:var(--text);">TVT BABA TEMPLE</li>
                <li>4/5 Justdial (44) · Hindu temple</li>
                <li>712, Tiruvottiyur High Road, Ambattur</li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        © {{ date('Y') }} Zyra. All rights reserved. &nbsp;·&nbsp; Secure HR &amp; Payroll Management System
    </div>
</footer>
</body>
</html>
