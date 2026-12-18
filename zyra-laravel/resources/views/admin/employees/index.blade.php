@extends('layouts.app')

@section('title', 'Employee Directory')

@section('content')
<div class="page-header">
    <div>
        <div class="section-label">Admin Panel</div>
        <h1>Employee Directory</h1>
        <p class="page-subtitle">
            {{ $portalUser->isMd() ? '👑 MD — Full Access' : '🏢 HR — My Employees' }}
            &nbsp;·&nbsp; {{ $employees->count() }} employees found
        </p>
    </div>
    <div class="page-header-actions">
        <a class="btn secondary" href="{{ route('admin.employees.export', ['search' => $search]) }}">📊 Export to Excel</a>
        <a class="btn secondary" href="{{ route('admin.payroll.index') }}">💰 Payroll Runs</a>
        <a class="btn" href="{{ route('admin.employees.create') }}">+ Add Employee</a>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.employees.index') }}" style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
        <input name="search" value="{{ $search }}" placeholder="Search by ID, name, mobile, designation, reference..." style="flex:1;min-width:240px;"/>
        <button class="btn" type="submit">🔍 Search</button>
        @if($search !== '')
            <a class="btn secondary" href="{{ route('admin.employees.index') }}">Clear</a>
        @endif
    </form>

    @if($employees->isEmpty())
        <p style="color:var(--text-muted);text-align:center;padding:24px;">No employees found.</p>
    @else
        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Designation</th>
                    <th>Phone</th>
                    <th>Reference</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach($employees as $emp)
                    <tr>
                        <td><span class="badge badge-blue">{{ $emp->employee_id }}</span></td>
                        <td style="font-weight:600;">{{ $emp->full_name }}</td>
                        <td>{{ $emp->designation ?: '—' }}</td>
                        <td>{{ $emp->phone ?: '—' }}</td>
                        <td>{{ $emp->ref_name ?: '—' }}</td>
                        <td style="display:flex;gap:8px;flex-wrap:wrap;">
                            <a class="btn btn-sm" href="{{ route('admin.employees.show', $emp->employee_id) }}">View</a>
                            <a class="btn btn-sm secondary" href="{{ route('admin.employees.edit', $emp->employee_id) }}">Edit</a>
                            @if($portalUser->isMd())
                                <form method="POST" action="{{ route('admin.employees.destroy', $emp->employee_id) }}" onsubmit="return confirm('Delete employee {{ $emp->employee_id }}?');" style="display:inline;margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm danger" type="submit">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
