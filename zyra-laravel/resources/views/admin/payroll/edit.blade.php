@extends('layouts.app')

@section('title', 'Payroll Run #' . $run->id)

@section('content')
<div class="page-header">
    <div>
        <div class="section-label">Payroll Run #{{ $run->id }}</div>
        <h1>{{ $run->period_start }} to {{ $run->period_end }}</h1>
        <p class="page-subtitle">Status: <span class="badge {{ $run->status === 'FINALIZED' ? 'badge-green' : 'badge-blue' }}">{{ $run->status }}</span></p>
    </div>
    <a class="btn secondary" href="{{ route('admin.payroll.index') }}">← All Runs</a>
</div>

<div class="card">
    <form method="POST" action="{{ route('admin.payroll.finalize', $run->id) }}">
        @csrf
        @php
            $totalDays = (int) (new \DateTimeImmutable($run->period_start))->diff(new \DateTimeImmutable($run->period_end))->days + 1;
        @endphp
        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Employee ID</th>
                    <th>Name</th>
                    <th>Monthly Salary (₹)</th>
                    <th>Present Days (of {{ $totalDays }})</th>
                    <th>Paid Leaves</th>
                </tr>
                </thead>
                <tbody>
                @foreach($employees as $emp)
                    @php $att = $attendance->get($emp->employee_id); @endphp
                    <tr>
                        <td><span class="badge badge-blue">{{ $emp->employee_id }}</span></td>
                        <td style="font-weight:600;">{{ $emp->full_name }}</td>
                        <td>₹{{ number_format((float)$emp->monthly_salary, 2) }}</td>
                        <td><input type="number" min="0" max="{{ $totalDays }}" name="present[{{ $emp->employee_id }}]" value="{{ $att->present_days ?? $totalDays }}" style="max-width:110px;"/></td>
                        <td><input type="number" min="0" max="{{ $totalDays }}" name="leaves[{{ $emp->employee_id }}]" value="{{ $att->paid_leaves ?? 0 }}" style="max-width:110px;"/></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:20px;">
            <button class="btn" type="submit">⚡ Finalize Payroll Run</button>
        </div>
    </form>
</div>
@endsection
