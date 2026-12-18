@extends('layouts.app')

@section('title', $employee->full_name)

@section('content')
<div class="page-header">
    <div>
        <div class="section-label">Employee Profile</div>
        <h1>{{ $employee->full_name }} <span class="badge badge-blue">{{ $employee->employee_id }}</span></h1>
        <p class="page-subtitle">{{ $employee->designation ?: 'Employee' }} &nbsp;·&nbsp; {{ $employee->department ?: 'General' }}</p>
    </div>
    <div class="page-header-actions">
        <a class="btn secondary" href="{{ route('admin.employees.index') }}">← Directory</a>
        <a class="btn secondary" href="{{ route('admin.employees.payment-setup', $employee->employee_id) }}">🏦 Payment Setup</a>
        <a class="btn" href="{{ route('admin.employees.edit', $employee->employee_id) }}">✏️ Edit</a>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h3 style="margin-top:0;">👤 Personal Info</h3>
        <table>
            <tr><th>Email</th><td>{{ $employee->email ?: '—' }}</td></tr>
            <tr><th>Phone</th><td>{{ $employee->phone ?: '—' }}</td></tr>
            <tr><th>Alt Phone</th><td>{{ $employee->alternate_phone ?: '—' }}</td></tr>
            <tr><th>DOB</th><td>{{ $employee->dob ?: '—' }}</td></tr>
            <tr><th>Gender</th><td>{{ $employee->gender ?: '—' }}</td></tr>
            <tr><th>Permanent Address</th><td>{{ $employee->permanent_address ?: '—' }}</td></tr>
        </table>
    </div>
    <div class="card">
        <h3 style="margin-top:0;">💼 Employment, Bank &amp; Reference</h3>
        <table>
            <tr><th>Joining Date</th><td>{{ $employee->date_of_joining ?: '—' }}</td></tr>
            <tr><th>Monthly Salary</th><td>₹{{ number_format((float)$employee->monthly_salary, 2) }}</td></tr>
            <tr><th>Bank</th><td>{{ $employee->bank_name ?: '—' }} ({{ $employee->bank_account_number ?: '—' }})</td></tr>
            <tr><th>IFSC / PAN</th><td>{{ $employee->ifsc_code ?: '—' }} / {{ $employee->pan_number ?: '—' }}</td></tr>
            <tr><th>Reference</th><td>{{ $employee->ref_name ?: '—' }} ({{ $employee->ref_phone ?: '—' }})</td></tr>
            <tr><th>Ref Balance</th><td>₹{{ number_format((float)$employee->balance_amount, 2) }}</td></tr>
        </table>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0;">📁 Uploaded Documents</h3>
    @if($docsByType->isEmpty())
        <p style="color:var(--text-muted);margin:0;">No documents uploaded yet.</p>
    @else
        <div class="grid-3">
            @foreach($docsByType as $type => $docs)
                @foreach($docs as $doc)
                    <div style="padding:14px;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:10px;display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-weight:600;font-size:13px;">{{ strtoupper(str_replace('_', ' ', $type)) }}</span>
                        <a href="{{ route('documents.download', $doc->id) }}" target="_blank" class="btn btn-sm">Open →</a>
                    </div>
                @endforeach
            @endforeach
        </div>
    @endif
</div>
@endsection
