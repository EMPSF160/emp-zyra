@extends('layouts.app')

@section('title', 'Employee Login')
@section('full_bleed', true)

@section('content')
<div class="auth-page">
    <div class="auth-container">
        <div class="auth-left">
            <img src="{{ asset('logo.png?v=2') }}" alt="Zyra" class="auth-logo"/>
            <h2>Employee Self-Service Portal</h2>
            <p>Access your personal profile, KYC &amp; bank details, and office documents securely.</p>
            <ul style="list-style:none;padding:0;margin:0;color:#cbd5e1;font-size:14px;line-height:2;">
                <li>✓ View personal &amp; employment records</li>
                <li>✓ Download KYC &amp; educational documents</li>
                <li>✓ Access offer, hike &amp; experience letters</li>
            </ul>
        </div>
        <div class="auth-right">
            <div class="section-label">Employee Access</div>
            <h2 style="margin:4px 0 6px;font-size:1.5rem;font-weight:800;">Sign In</h2>
            <p style="margin:0 0 20px;color:var(--text-muted);font-size:14px;">Enter your Employee ID and password</p>

            @if(session('error'))
                <div class="error">⚠️ {{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="error">⚠️ {{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.employee.post') }}">
                @csrf
                <div style="margin-bottom:14px;">
                    <label for="employee_id">Employee ID</label>
                    <input id="employee_id" name="employee_id" value="{{ old('employee_id') }}" required placeholder="e.g. ZY520" autocomplete="username"/>
                </div>
                <div style="margin-bottom:22px;">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required placeholder="Enter your password" autocomplete="current-password"/>
                </div>
                <button type="submit" class="btn" style="width:100%;justify-content:center;padding:12px;">Sign In to Portal →</button>
            </form>
        </div>
    </div>
</div>
@endsection
