@extends('layouts.app')

@section('title', 'Payroll Runs')

@section('content')
<div class="page-header">
    <div>
        <div class="section-label">Payroll</div>
        <h1>Payroll Runs</h1>
        <p class="page-subtitle">Create and manage monthly payroll periods</p>
    </div>
    <a class="btn secondary" href="{{ route('admin.employees.index') }}">← Employees</a>
</div>

<div class="grid-2">
    <div class="card">
        <h3 style="margin-top:0;">➕ Create Payroll Run</h3>
        <form method="POST" action="{{ route('admin.payroll.store') }}">
            @csrf
            <div style="margin-bottom:14px;">
                <label>Period Start *</label>
                <input type="date" name="period_start" required/>
            </div>
            <div style="margin-bottom:20px;">
                <label>Period End *</label>
                <input type="date" name="period_end" required/>
            </div>
            <button class="btn" type="submit">Create Run →</button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">📋 Recent Runs</h3>
        @if($runs->isEmpty())
            <p style="color:var(--text-muted);">No payroll runs created yet.</p>
        @else
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>ID</th><th>Period</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    @foreach($runs as $run)
                        <tr>
                            <td>#{{ $run->id }}</td>
                            <td>{{ $run->period_start }} to {{ $run->period_end }}</td>
                            <td><span class="badge {{ $run->status === 'FINALIZED' ? 'badge-green' : 'badge-blue' }}">{{ $run->status }}</span></td>
                            <td><a class="btn btn-sm" href="{{ route('admin.payroll.edit', $run->id) }}">Open →</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
