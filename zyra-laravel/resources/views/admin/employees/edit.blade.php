@extends('layouts.app')

@section('title', 'Edit ' . $employee->full_name)

@section('content')
<div class="page-header">
    <div>
        <div class="section-label">Edit Employee</div>
        <h1>{{ $employee->full_name }} ({{ $employee->employee_id }})</h1>
    </div>
    <a class="btn secondary" href="{{ route('admin.employees.show', $employee->employee_id) }}">← Back</a>
</div>

<form method="POST" action="{{ route('admin.employees.update', $employee->employee_id) }}">
    @csrf
    @method('PUT')
    <div class="card">
        <div class="grid-3">
            <div><label>Full Name *</label><input name="full_name" value="{{ old('full_name', $employee->full_name) }}" required/></div>
            <div><label>Email</label><input name="email" type="email" value="{{ old('email', $employee->email) }}"/></div>
            <div><label>Phone</label><input name="phone" value="{{ old('phone', $employee->phone) }}"/></div>
            <div><label>Alternate Phone</label><input name="alternate_phone" value="{{ old('alternate_phone', $employee->alternate_phone) }}"/></div>
            <div><label>DOB</label><input name="dob" type="date" value="{{ old('dob', $employee->dob) }}"/></div>
            <div><label>Designation</label><input name="designation" value="{{ old('designation', $employee->designation) }}"/></div>
            <div><label>Department</label><input name="department" value="{{ old('department', $employee->department) }}"/></div>
            <div><label>Date of Joining</label><input name="date_of_joining" type="date" value="{{ old('date_of_joining', $employee->date_of_joining) }}"/></div>
            <div><label>Date of Relieving</label><input name="date_of_relieving" type="date" value="{{ old('date_of_relieving', $employee->date_of_relieving) }}"/></div>
            <div><label>Monthly Salary (₹)</label><input name="monthly_salary" type="number" step="0.01" value="{{ old('monthly_salary', $employee->monthly_salary) }}"/></div>
            <div><label>Annual Salary (₹)</label><input name="annual_salary" type="number" step="0.01" value="{{ old('annual_salary', $employee->annual_salary) }}"/></div>
            <div><label>Bank Name</label><input name="bank_name" value="{{ old('bank_name', $employee->bank_name) }}"/></div>
            <div><label>Bank Account No.</label><input name="bank_account_number" value="{{ old('bank_account_number', $employee->bank_account_number) }}"/></div>
            <div><label>IFSC Code</label><input name="ifsc_code" value="{{ old('ifsc_code', $employee->ifsc_code) }}"/></div>
            <div><label>PAN Number</label><input name="pan_number" value="{{ old('pan_number', $employee->pan_number) }}"/></div>
            <div><label>Reference Name</label><input name="ref_name" value="{{ old('ref_name', $employee->ref_name) }}"/></div>
            <div><label>Reference Phone</label><input name="ref_phone" value="{{ old('ref_phone', $employee->ref_phone) }}"/></div>
            <div><label>Reference Amount (₹)</label><input name="ref_amount" type="number" step="0.01" value="{{ old('ref_amount', $employee->ref_amount) }}"/></div>
            <div><label>Paid Amount (₹)</label><input name="paid_amount" type="number" step="0.01" value="{{ old('paid_amount', $employee->paid_amount) }}"/></div>
        </div>
        <div class="grid-2" style="margin-top:14px;">
            <div><label>Permanent Address</label><textarea name="permanent_address" rows="2">{{ old('permanent_address', $employee->permanent_address) }}</textarea></div>
            <div><label>Communication Address</label><textarea name="communication_address" rows="2">{{ old('communication_address', $employee->communication_address) }}</textarea></div>
        </div>
        <div style="margin-top:20px;">
            <button class="btn" type="submit">💾 Save Changes</button>
        </div>
    </div>
</form>
@endsection
