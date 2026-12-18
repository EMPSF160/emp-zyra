@extends('layouts.app')

@section('title', 'Welcome')
@section('full_bleed', true)

@push('styles')
<style>
    .zyra-hero {
        position: relative;
        background: radial-gradient(circle at 85% 20%, rgba(255, 106, 0, 0.24), transparent 45%),
                    radial-gradient(circle at 15% 85%, rgba(255, 133, 27, 0.14), transparent 40%),
                    linear-gradient(135deg, #11151a 0%, #1c222a 55%, #232a34 100%);
        color: #ffffff;
        padding: 76px 24px 88px;
        overflow: hidden;
    }
    .zyra-hero-inner {
        position: relative; z-index: 2; max-width: 1200px; margin: 0 auto;
        display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 48px; align-items: center;
    }
    .zyra-pill {
        display: inline-flex; align-items: center; gap: 8px;
        background: rgba(255, 106, 0, 0.16); border: 1px solid rgba(255, 106, 0, 0.4);
        color: #ffa35c; padding: 6px 14px; border-radius: 999px;
        font-size: 12px; font-weight: 700; letter-spacing: 0.7px; text-transform: uppercase; margin-bottom: 20px;
    }
    .zyra-hero h1 { font-size: 3.1rem; font-weight: 900; line-height: 1.12; letter-spacing: -1.2px; margin: 0 0 18px; }
    .zyra-hero h1 span {
        background: linear-gradient(90deg, #ff6a00, #ffa347);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    }
    .zyra-hero-sub { font-size: 1.08rem; color: #cbd5e1; max-width: 540px; margin: 0 0 28px; line-height: 1.65; }
    .zyra-hero-actions { display: flex; flex-wrap: wrap; gap: 14px; margin-bottom: 28px; }
    .zyra-btn-primary {
        display: inline-flex; align-items: center; gap: 8px;
        background: linear-gradient(135deg, #ff6a00 0%, #ff851b 100%);
        color: #ffffff; padding: 13px 26px; border-radius: 10px; font-weight: 700; font-size: 15px;
        text-decoration: none; box-shadow: 0 8px 24px rgba(255, 106, 0, 0.35);
    }
    .zyra-btn-secondary {
        display: inline-flex; align-items: center; gap: 8px;
        background: rgba(255, 255, 255, 0.08); border: 1.5px solid rgba(255, 255, 255, 0.24);
        color: #ffffff; padding: 12px 24px; border-radius: 10px; font-weight: 600; font-size: 15px; text-decoration: none;
    }
    .zyra-trust-row { display: flex; flex-wrap: wrap; gap: 18px; font-size: 13px; color: #94a3b8; }
    .zyra-trust-dot { width: 7px; height: 7px; border-radius: 50%; background: #ff6a00; display: inline-block; margin-right: 6px; }
    .zyra-preview-card {
        background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 20px; padding: 24px; backdrop-filter: blur(16px); box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
    }
    .zyra-preview-top {
        display: flex; align-items: center; justify-content: space-between;
        padding-bottom: 16px; margin-bottom: 18px; border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    .zyra-preview-logo { background: #ffffff; padding: 6px 12px; border-radius: 8px; display: inline-flex; }
    .zyra-preview-logo img { height: 26px; width: auto; }
    .zyra-status-chip {
        font-size: 11px; font-weight: 700; color: #34d399;
        background: rgba(52, 211, 153, 0.14); border: 1px solid rgba(52, 211, 153, 0.3);
        padding: 4px 10px; border-radius: 999px;
    }
    .zyra-preview-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .zyra-mini-tile {
        background: rgba(17, 21, 26, 0.55); border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px; padding: 14px;
    }
    .zyra-highlights-wrap { max-width: 1200px; margin: -36px auto 0; padding: 0 24px; position: relative; z-index: 5; }
    .zyra-highlights { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
    .zyra-hl-card {
        background: #ffffff; border: 1px solid var(--gray-200); border-top: 3px solid #ff6a00;
        border-radius: 14px; padding: 20px 18px; box-shadow: var(--shadow-md);
    }
    .zyra-role-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 48px; }
    .zyra-role-card { border-radius: 18px; padding: 32px; display: flex; flex-direction: column; justify-content: space-between; }
    .zyra-role-dark { background: linear-gradient(145deg, #161a20 0%, #232a34 100%); color: #ffffff; border: 1px solid #2d3540; }
    @media (max-width: 960px) {
        .zyra-hero-inner, .zyra-role-grid { grid-template-columns: 1fr; }
        .zyra-highlights { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 560px) {
        .zyra-highlights, .zyra-preview-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<section class="zyra-hero">
    <div class="zyra-hero-inner">
        <div>
            <div class="zyra-pill">✦ Zyra HR &amp; Payroll Suite</div>
            <h1>Modern Workforce &amp; <span>Payroll Portal</span></h1>
            <p class="zyra-hero-sub">Streamline employee onboarding, secure KYC &amp; bank verification, payroll runs, and self-service document access in one unified workspace.</p>
            <div class="zyra-hero-actions">
                @if($portalUser)
                    @if($portalUser->isEmployee())
                        <a class="zyra-btn-primary" href="{{ route('employee.dashboard') }}">Go to My Dashboard →</a>
                    @else
                        <a class="zyra-btn-primary" href="{{ route('admin.employees.index') }}">Open Admin Panel →</a>
                    @endif
                @else
                    <a class="zyra-btn-primary" href="{{ route('login.employee') }}">Employee Login →</a>
                    <a class="zyra-btn-secondary" href="{{ route('login.hr') }}">HR Manager Login</a>
                @endif
            </div>
            <div class="zyra-trust-row">
                <span><i class="zyra-trust-dot"></i> Role-Based Security</span>
                <span><i class="zyra-trust-dot"></i> Encrypted KYC Vault</span>
                <span><i class="zyra-trust-dot"></i> Streamlined Payroll</span>
            </div>
        </div>
        <div class="zyra-preview-card">
            <div class="zyra-preview-top">
                <span class="zyra-preview-logo"><img src="{{ asset('logo.png?v=2') }}" alt="Zyra"/></span>
                <span class="zyra-status-chip">● Laravel Portal Online</span>
            </div>
            <div class="zyra-preview-grid">
                <div class="zyra-mini-tile"><div style="font-size:1.35rem;margin-bottom:6px;">🧑‍💼</div><div style="font-size:13px;font-weight:700;">Employee Profiles</div><div style="font-size:11.5px;color:#94a3b8;">Personal, statutory &amp; bank records</div></div>
                <div class="zyra-mini-tile"><div style="font-size:1.35rem;margin-bottom:6px;">💰</div><div style="font-size:13px;font-weight:700;">Payroll Engine</div><div style="font-size:11.5px;color:#94a3b8;">Monthly salary runs &amp; attendance</div></div>
                <div class="zyra-mini-tile"><div style="font-size:1.35rem;margin-bottom:6px;">📄</div><div style="font-size:13px;font-weight:700;">Office Records</div><div style="font-size:11.5px;color:#94a3b8;">Offer, hike &amp; experience letters</div></div>
                <div class="zyra-mini-tile"><div style="font-size:1.35rem;margin-bottom:6px;">🔒</div><div style="font-size:13px;font-weight:700;">Document Vault</div><div style="font-size:11.5px;color:#94a3b8;">PAN, Aadhaar &amp; education files</div></div>
            </div>
        </div>
    </div>
</section>

<div class="zyra-highlights-wrap">
    <div class="zyra-highlights">
        <div class="zyra-hl-card"><div style="font-size:1.3rem;margin-bottom:8px;">🧑‍💼</div><h4 style="margin:0 0 4px;font-size:14px;">Unified Profiles</h4><p style="margin:0;font-size:12.5px;color:var(--text-muted);">Full personal, KYC &amp; bank data in one place</p></div>
        <div class="zyra-hl-card"><div style="font-size:1.3rem;margin-bottom:8px;">🔐</div><h4 style="margin:0 0 4px;font-size:14px;">Role-Based Tiers</h4><p style="margin:0;font-size:12.5px;color:var(--text-muted);">Dedicated Employee, HR &amp; Admin access</p></div>
        <div class="zyra-hl-card"><div style="font-size:1.3rem;margin-bottom:8px;">📁</div><h4 style="margin:0 0 4px;font-size:14px;">Document Vault</h4><p style="margin:0;font-size:12.5px;color:var(--text-muted);">Store and retrieve employee documents safely</p></div>
        <div class="zyra-hl-card"><div style="font-size:1.3rem;margin-bottom:8px;">⚡</div><h4 style="margin:0 0 4px;font-size:14px;">Fast Onboarding</h4><p style="margin:0;font-size:12.5px;color:var(--text-muted);">Streamlined end-to-end employee registration</p></div>
    </div>
</div>

<div class="container">
    <div style="text-align:center;margin:32px 0 12px;">
        <div class="section-label">Platform Capabilities</div>
        <h2 style="font-size:1.75rem;font-weight:800;margin:8px 0 10px;">Everything your HR team needs</h2>
        <p style="color:var(--text-muted);max-width:560px;margin:0 auto;font-size:.95rem;">Built for speed, clarity, and secure self-service across the entire employee lifecycle.</p>
    </div>

    <div class="feature-grid">
        <div class="feature-card"><div class="feature-icon">🧑‍💼</div><h3>Employee Onboarding</h3><p>Register new or existing employees with personal info, KYC, education, and bank details.</p></div>
        <div class="feature-card"><div class="feature-icon">🏦</div><h3>Bank &amp; KYC Management</h3><p>Securely store government IDs, PAN, bank account, IFSC, and PF/UAN/ESIC numbers.</p></div>
        <div class="feature-card"><div class="feature-icon">📋</div><h3>Employee Records</h3><p>Maintain complete, searchable employee records with statutory and employment history.</p></div>
        <div class="feature-card"><div class="feature-icon">📁</div><h3>Document Vault</h3><p>Upload, verify, and download KYC, educational, and office documents anytime.</p></div>
        <div class="feature-card"><div class="feature-icon">💰</div><h3>Payroll Management</h3><p>Run monthly payroll with prorated salary, statutory details, and attendance tracking.</p></div>
        <div class="feature-card"><div class="feature-icon">👥</div><h3>Role-Based Access</h3><p>Strict access control so MD, HR, and Employees see only what they are authorized to view.</p></div>
    </div>

    <div class="zyra-role-grid">
        <div class="zyra-role-card card" style="margin-bottom:0;">
            <div>
                <span class="badge badge-blue" style="margin-bottom:14px;">Self-Service</span>
                <h3 style="margin:0 0 10px;font-size:1.35rem;font-weight:800;">👤 Employee Portal</h3>
                <p style="margin:0 0 24px;color:var(--text-light);font-size:0.95rem;">View your personal profile, update payment details, and access your KYC &amp; office documents.</p>
            </div>
            <a class="btn" href="{{ route('login.employee') }}" style="justify-content:center;padding:12px 20px;">Employee Login →</a>
        </div>
        <div class="zyra-role-card zyra-role-dark">
            <div>
                <span class="badge" style="background:rgba(255,106,0,0.2);color:#ffa35c;margin-bottom:14px;">Management</span>
                <h3 style="margin:0 0 10px;font-size:1.35rem;font-weight:800;">🏢 HR Manager Portal</h3>
                <p style="margin:0 0 24px;color:#cbd5e1;font-size:0.95rem;">Onboard employees, verify submitted documents, manage salary structures, and execute payroll runs.</p>
            </div>
            <a class="zyra-btn-primary" href="{{ route('login.hr') }}" style="justify-content:center;">HR Login →</a>
        </div>
    </div>
</div>
@endsection
