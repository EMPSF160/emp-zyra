@extends('layouts.app')

@section('title', 'HR Login')
@section('full_bleed', true)

@section('content')
<div class="auth-page">
    <div class="auth-container">
        <div class="auth-left">
            <img src="{{ asset('logo.png?v=2') }}" alt="Zyra" class="auth-logo"/>
            <h2>HR Manager Portal</h2>
            <p>Onboard employees, manage statutory &amp; bank details, and run monthly payroll.</p>
            <ul style="list-style:none;padding:0;margin:0;color:#cbd5e1;font-size:14px;line-height:2;">
                <li>✓ Register &amp; manage employees</li>
                <li>✓ Export complete Excel/CSV reports</li>
                <li>✓ Create &amp; finalize payroll runs</li>
            </ul>
        </div>
        <div class="auth-right">
            <div class="section-label">HR Access</div>
            <h2 style="margin:4px 0 6px;font-size:1.5rem;font-weight:800;">HR Sign In</h2>
            <p style="margin:0 0 20px;color:var(--text-muted);font-size:14px;">Enter your HR username and password</p>

            @if(session('error'))
                <div class="error">⚠️ {{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="error">⚠️ {{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.hr.post') }}">
                @csrf
                <div style="margin-bottom:14px;">
                    <label for="username">Username</label>
                    <input id="username" name="username" value="{{ old('username') }}" required placeholder="e.g. hr_priya" autocomplete="username"/>
                </div>
                <div style="margin-bottom:22px;">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required placeholder="Enter password" autocomplete="current-password"/>
                </div>
                <button type="submit" class="btn" style="width:100%;justify-content:center;padding:12px;">Sign In as HR →</button>
            </form>
        </div>
    </div>
</div>
@endsection
