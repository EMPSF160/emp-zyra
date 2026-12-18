@extends('layouts.app')

@section('title', 'Register Employee')

@section('content')
<div class="page-header">
    <div>
        <div class="section-label">Onboarding</div>
        <h1>Register New Employee</h1>
        <p class="page-subtitle">Employee ID is auto-generated (ZY520+)</p>
    </div>
    <a class="btn secondary" href="{{ route('admin.employees.index') }}">← Back to Directory</a>
</div>

<form method="POST" action="{{ route('admin.employees.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="card">
        <h3 style="margin-top:0;">👤 Personal &amp; Login Details</h3>
        <div class="grid-3">
            <div><label>Full Name *</label><input name="full_name" value="{{ old('full_name') }}" required/></div>
            <div><label>Portal Password *</label><input name="password" type="text" value="{{ old('password') }}" required placeholder="Initial login password"/></div>
            <div><label>Date of Birth</label><input name="dob" type="date" value="{{ old('dob') }}"/></div>
            <div><label>Gender</label>
                <select name="gender">
                    <option value="">Select</option>
                    @foreach(['Male','Female','Other'] as $g)
                        <option value="{{ $g }}" {{ old('gender') === $g ? 'selected' : '' }}>{{ $g }}</option>
                    @endforeach
                </select>
            </div>
            <div><label>Marital Status</label>
                <select name="marital_status">
                    <option value="">Select</option>
                    @foreach(['Single','Married','Divorced','Widowed'] as $m)
                        <option value="{{ $m }}" {{ old('marital_status') === $m ? 'selected' : '' }}>{{ $m }}</option>
                    @endforeach
                </select>
            </div>
            <div><label>Email</label><input name="email" type="email" value="{{ old('email') }}"/></div>
            <div><label>Phone</label><input name="phone" value="{{ old('phone') }}"/></div>
            <div><label>Alternate Phone</label><input name="alternate_phone" value="{{ old('alternate_phone') }}"/></div>
            <div><label>Profile Photo</label><input name="profile_photo" type="file" accept="image/*"/></div>
        </div>
        <div class="grid-2" style="margin-top:14px;">
            <div><label>Permanent Address</label><textarea name="permanent_address" rows="2">{{ old('permanent_address') }}</textarea></div>
            <div><label>Communication Address</label><textarea name="communication_address" rows="2">{{ old('communication_address') }}</textarea></div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">💼 Employment, Salary &amp; Bank</h3>
        <div class="grid-3">
            <div><label>Designation</label><input name="designation" value="{{ old('designation') }}"/></div>
            <div><label>Department</label><input name="department" value="{{ old('department') }}"/></div>
            <div><label>Date of Joining</label><input name="date_of_joining" type="date" value="{{ old('date_of_joining') }}"/></div>
            <div><label>Monthly Salary (₹)</label><input name="monthly_salary" type="number" step="0.01" value="{{ old('monthly_salary', 0) }}"/></div>
            <div><label>Annual Salary (₹)</label><input name="annual_salary" type="number" step="0.01" value="{{ old('annual_salary', 0) }}"/></div>
            <div><label>Bank Name</label><input name="bank_name" value="{{ old('bank_name') }}"/></div>
            <div><label>Bank Account Number</label><input name="bank_account_number" value="{{ old('bank_account_number') }}"/></div>
            <div><label>IFSC Code</label><input name="ifsc_code" value="{{ old('ifsc_code') }}"/></div>
            <div><label>PAN Number</label><input name="pan_number" value="{{ old('pan_number') }}"/></div>
            <div><label>Aadhaar Number</label><input name="aadhaar_number" value="{{ old('aadhaar_number') }}"/></div>
            <div><label>Reference Name</label><input name="ref_name" value="{{ old('ref_name') }}"/></div>
            <div><label>Reference Phone</label><input name="ref_phone" value="{{ old('ref_phone') }}"/></div>
            <div><label>Reference Amount (₹)</label><input name="ref_amount" type="number" step="0.01" value="{{ old('ref_amount', 0) }}"/></div>
            <div><label>Paid Amount (₹)</label><input name="paid_amount" type="number" step="0.01" value="{{ old('paid_amount', 0) }}"/></div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">📁 KYC, Education &amp; Office Documents</h3>
        <div class="grid-3">
            <div><label>Aadhaar Upload</label><input type="file" name="aadhaar_file"/></div>
            <div><label>PAN Upload</label><input type="file" name="pan_file"/></div>
            <div><label>Resume / CV</label><input type="file" name="resume_file"/></div>
            <div><label>SSLC Certificate</label><input type="file" name="sslc_file"/></div>
            <div><label>HSC Certificate</label><input type="file" name="hsc_file"/></div>
            <div><label>UG Degree</label><input type="file" name="ug_file"/></div>
            <div><label>PG Degree</label><input type="file" name="pg_file"/></div>
            <div><label>Offer Letter</label><input type="file" name="offer_letter_file"/></div>
            <div><label>Hike Letter</label><input type="file" name="hike_letter_file"/></div>
            <div><label>Experience Letter</label><input type="file" name="exp_letter_file"/></div>
            <div><label>Form 16 / PF</label><input type="file" name="form16_pf_file"/></div>
        </div>
    </div>

    <button class="btn" type="submit" style="padding:14px 28px;font-size:1rem;">✅ Register Employee</button>
</form>
@endsection
