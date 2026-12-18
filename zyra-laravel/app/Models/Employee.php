<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $table = 'employees';

    protected $fillable = [
        'employee_id', 'full_name', 'dob', 'gender', 'marital_status',
        'email', 'phone', 'alternate_phone',
        'permanent_address', 'communication_address', 'current_address', 'personal_notes',
        'designation', 'department', 'date_of_joining', 'date_of_relieving', 'resigned_date',
        'monthly_salary', 'annual_salary', 'employment_notes',
        'bank_name', 'bank_account_number', 'ifsc_code',
        'ref_name', 'ref_phone', 'ref_amount', 'paid_amount', 'balance_amount',
        'aadhaar_number', 'pan_number', 'tax_pan',
        'sslc_number', 'hsc_number', 'ug_number', 'pg_number',
        'personal_doc_notes', 'office_doc_notes',
        'created_by_user_id', 'employment_type',
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class, 'employee_id', 'employee_id');
    }
}
