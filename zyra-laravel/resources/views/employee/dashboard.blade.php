@extends('layouts.app')

@section('title', 'My Dashboard')

@section('content')
<div class="card" style="background:linear-gradient(135deg,#161a20 0%,#242b33 58%,#ff6a00 100%);color:#fff;border:none;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px;">
    <div style="display:flex;align-items:center;gap:18px;">
        @if($profilePic)
            <img src="{{ route('documents.download', $profilePic->id) }}" alt="{{ $employee->full_name }}" style="width:68px;height:68px;border-radius:16px;object-fit:cover;border:2px solid rgba(255,255,255,0.4);"/>
        @else
            <div style="width:68px;height:68px;border-radius:16px;background:rgba(255,255,255,0.16);display:flex;align-items:center;justify-content:center;font-size:1.75rem;font-weight:800;">
                {{ mb_strtoupper(mb_substr($employee->full_name, 0, 1)) }}
            </div>
        @endif
        <div>
            <h1 style="margin:0;font-size:1.5rem;font-weight:800;">{{ $employee->full_name }}</h1>
            <div style="font-size:13.5px;color:#e2e8f0;margin-top:4px;">
                {{ $employee->employee_id }} &nbsp;·&nbsp; {{ $employee->designation ?: 'Employee' }} &nbsp;·&nbsp; {{ $employee->department ?: 'General' }}
            </div>
        </div>
    </div>
    <button onclick="window.print()" class="btn btn-white">🖨️ Print Profile</button>
</div>

<div class="grid-2">
    <div class="card">
        <h3 style="margin-top:0;">👤 Personal Information</h3>
        <table>
            <tr><th>Email</th><td>{{ $employee->email ?: '—' }}</td></tr>
            <tr><th>Phone</th><td>{{ $employee->phone ?: '—' }}</td></tr>
            <tr><th>DOB</th><td>{{ $employee->dob ?: '—' }}</td></tr>
            <tr><th>Gender</th><td>{{ $employee->gender ?: '—' }}</td></tr>
            <tr><th>Address</th><td>{{ $employee->permanent_address ?: '—' }}</td></tr>
        </table>
    </div>
    <div class="card">
        <h3 style="margin-top:0;">💼 Employment &amp; Bank</h3>
        <table>
            <tr><th>Joining Date</th><td>{{ $employee->date_of_joining ?: '—' }}</td></tr>
            <tr><th>Monthly Salary</th><td>₹{{ number_format((float)$employee->monthly_salary, 2) }}</td></tr>
            <tr><th>Bank Name</th><td>{{ $employee->bank_name ?: '—' }}</td></tr>
            <tr><th>Account No.</th><td>{{ $employee->bank_account_number ?: '—' }}</td></tr>
            <tr><th>IFSC</th><td>{{ $employee->ifsc_code ?: '—' }}</td></tr>
        </table>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0;">📁 My Documents</h3>
    @php
        $docLabels = [
            'aadhaar_doc' => 'Aadhaar Card',
            'pan_doc' => 'PAN Card',
            'sslc_doc' => 'SSLC Certificate',
            'hsc_doc' => 'HSC Certificate',
            'ug_doc' => 'UG Degree',
            'pg_doc' => 'PG Degree',
            'resume' => 'Resume / CV',
            'offer_letter' => 'Offer Letter',
            'hike_letter' => 'Hike Letter',
            'experience_letter' => 'Experience Letter',
            'form16_pf' => 'Form 16 / PF',
        ];
    @endphp
    <div class="grid-3">
        @php $anyDoc = false; @endphp
        @foreach($docLabels as $type => $label)
            @if($docsByType->has($type))
                @php $anyDoc = true; @endphp
                @foreach($docsByType->get($type) as $doc)
                    <div style="padding:14px;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:10px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
                        <span style="font-weight:600;font-size:13px;">{{ $label }}</span>
                        <a href="{{ route('documents.download', $doc->id) }}" target="_blank" class="btn btn-sm">Download</a>
                    </div>
                @endforeach
            @endif
        @endforeach
        @if(!$anyDoc)
            <p style="color:var(--text-muted);margin:0;">No documents uploaded yet.</p>
        @endif
    </div>
</div>
@endsection
