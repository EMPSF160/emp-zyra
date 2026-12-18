@extends('layouts.app')

@section('title', 'Payment Setup')

@section('content')
<div class="page-header">
    <div>
        <div class="section-label">Statutory &amp; Bank</div>
        <h1>Payment Setup — {{ $employee->full_name }} ({{ $employee->employee_id }})</h1>
    </div>
    <a class="btn secondary" href="{{ route('admin.employees.show', $employee->employee_id) }}">← Back to Details</a>
</div>

<div class="card" style="max-width:720px;">
    <form method="POST" action="{{ route('admin.employees.payment-setup.post', $employee->employee_id) }}">
        @csrf
        <div class="grid-2">
            <div>
                <label>Bank Account Number *</label>
                <input name="bank_account_number" value="{{ old('bank_account_number', $existingBank->bank_account_number ?? $employee->bank_account_number) }}" required/>
            </div>
            <div>
                <label>IFSC Code *</label>
                <input name="ifsc_code" value="{{ old('ifsc_code', $existingBank->ifsc_code ?? $employee->ifsc_code) }}" required/>
            </div>
            <div>
                <label>PAN *</label>
                <input name="tax_pan" value="{{ old('tax_pan', $existingTax->tax_pan ?? $employee->pan_number) }}" required/>
            </div>
            <div>
                <label>PF Account Number</label>
                <input name="pf_account_number" value="{{ old('pf_account_number', $existingTax->pf_account_number ?? '') }}"/>
            </div>
            <div>
                <label>UAN</label>
                <input name="uan" value="{{ old('uan', $existingTax->uan ?? '') }}"/>
            </div>
            <div>
                <label>ESIC Number</label>
                <input name="esic_number" value="{{ old('esic_number', $existingTax->esic_number ?? '') }}"/>
            </div>
        </div>
        <div style="margin-top:20px;">
            <button class="btn" type="submit">💾 Save Payment Details</button>
        </div>
    </form>
</div>
@endsection
