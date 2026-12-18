@extends('layouts.app')

@section('title', 'MD Admin Login')
@section('full_bleed', true)

@section('content')
<div class="auth-page">
    <div class="auth-container">
        <div class="auth-left">
            <img src="{{ asset('logo.png?v=2') }}" alt="Zyra" class="auth-logo"/>
            <h2>MD Executive Portal</h2>
            <p>Full organization oversight across all HR managers, employees, and payroll runs.</p>
            <ul style="list-style:none;padding:0;margin:0;color:#cbd5e1;font-size:14px;line-height:2;">
                <li>✓ Create &amp; manage HR accounts</li>
                <li>✓ Full employee directory &amp; deletions</li>
                <li>✓ Complete payroll &amp; export access</li>
            </ul>
        </div>
        <div class="auth-right">
            <div class="section-label">Executive Access</div>
            <h2 style="margin:4px 0 6px;font-size:1.5rem;font-weight:800;">MD Sign In</h2>
            <p style="margin:0 0 20px;color:var(--text-muted);font-size:14px;">Enter your MD admin credentials</p>

            @if(session('error'))
                <div class="error">⚠️ {{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="error">⚠️ {{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.md.post') }}">
                @csrf
                <div style="margin-bottom:14px;">
                    <label for="username">Username</label>
                    <input id="username" name="username" value="{{ old('username') }}" required placeholder="MD username" autocomplete="username"/>
                </div>
                <div style="margin-bottom:22px;">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required placeholder="Enter password" autocomplete="current-password"/>
                </div>
                <button type="submit" class="btn" style="width:100%;justify-content:center;padding:12px;">Sign In as MD →</button>
            </form>
        </div>
    </div>
</div>
@endsection
