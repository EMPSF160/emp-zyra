@extends('layouts.app')

@section('title', 'Register HR')

@section('content')
<div class="page-header">
    <div>
        <div class="section-label">MD Panel</div>
        <h1>Register HR Account</h1>
        <p class="page-subtitle">Create login credentials for a new HR manager</p>
    </div>
    <a class="btn secondary" href="{{ route('admin.employees.index') }}">← Back</a>
</div>

<div class="grid-2">
    <div class="card">
        <h3 style="margin-top:0;">🏢 New HR Account</h3>
        <form method="POST" action="{{ route('admin.hr.store') }}">
            @csrf
            <div style="margin-bottom:14px;">
                <label for="full_name">Full Name *</label>
                <input id="full_name" name="full_name" value="{{ old('full_name') }}" required placeholder="e.g. Priya Sharma"/>
            </div>
            <div style="margin-bottom:14px;">
                <label for="username">Username *</label>
                <input id="username" name="username" value="{{ old('username') }}" required placeholder="e.g. hr_priya" autocomplete="off"/>
            </div>
            <div style="margin-bottom:20px;">
                <label for="password">Password *</label>
                <input id="password" name="password" type="text" required placeholder="Set a password" autocomplete="off"/>
            </div>
            <button class="btn" type="submit" style="width:100%;justify-content:center;">Create HR Account →</button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">👥 Existing HR Accounts ({{ $hrList->count() }})</h3>
        @if($hrList->isEmpty())
            <p style="color:var(--text-muted);">No HR accounts created yet.</p>
        @else
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Name</th><th>Username</th><th>Created</th></tr></thead>
                    <tbody>
                    @foreach($hrList as $hr)
                        <tr>
                            <td style="font-weight:600;">{{ $hr->full_name }}</td>
                            <td><span class="badge badge-blue">{{ $hr->username }}</span></td>
                            <td style="color:var(--text-muted);font-size:13px;">{{ $hr->created_at }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
