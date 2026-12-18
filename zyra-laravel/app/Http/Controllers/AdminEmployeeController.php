<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\PortalUser;
use App\Services\DocumentUploadService;
use App\Services\EmployeeIdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminEmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $portalUser = $request->attributes->get('portal_user');
        $search = trim((string) $request->query('search', ''));
        $sort = (string) $request->query('sort', 'employee_id');
        $order = strtoupper((string) $request->query('order', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $validSorts = ['employee_id', 'full_name', 'designation', 'created_at'];
        if (!in_array($sort, $validSorts, true)) {
            $sort = 'employee_id';
        }

        $query = Employee::query();
        if ($portalUser->isHr()) {
            $query->where('created_by_user_id', $portalUser->id);
        }
        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('employee_id', 'like', $like)
                    ->orWhere('full_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('ref_name', 'like', $like)
                    ->orWhere('designation', 'like', $like);
            });
        }

        $employees = $query->orderBy($sort, $order)->get();

        return view('admin.employees.index', compact('employees', 'search', 'sort', 'order', 'portalUser'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $portalUser = $request->attributes->get('portal_user');
        $search = trim((string) $request->query('search', ''));

        $query = Employee::query()->select([
            'employee_id', 'full_name', 'dob', 'gender',
            'email', 'phone', 'alternate_phone', 'permanent_address',
            'designation', 'date_of_joining', 'date_of_relieving', 'monthly_salary', 'annual_salary',
            'ref_name', 'ref_phone', 'ref_amount', 'paid_amount', 'balance_amount',
        ]);

        if ($portalUser->isHr()) {
            $query->where('created_by_user_id', $portalUser->id);
        }
        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('employee_id', 'like', $like)
                    ->orWhere('full_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('ref_name', 'like', $like)
                    ->orWhere('department', 'like', $like)
                    ->orWhere('designation', 'like', $like);
            });
        }

        $rows = $query->orderBy('employee_id')->get();
        $filename = 'Complete_Employee_Report_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Employee ID', 'Full Name', 'DOB', 'Gender',
                'Email', 'Mobile', 'Alt Phone', 'Permanent Address',
                'Designation', 'Joining Date', 'Relieving Date', 'Monthly Salary', 'Annual Salary',
                'Ref Name', 'Ref Phone', 'Ref Amount', 'Paid Amount', 'Balance',
            ]);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->employee_id,
                    $row->full_name,
                    $row->dob,
                    $row->gender,
                    $row->email,
                    $row->phone ? "\t" . $row->phone : '',
                    $row->alternate_phone ? "\t" . $row->alternate_phone : '',
                    $row->permanent_address,
                    $row->designation,
                    $row->date_of_joining,
                    $row->date_of_relieving,
                    $row->monthly_salary,
                    $row->annual_salary,
                    $row->ref_name,
                    $row->ref_phone ? "\t" . $row->ref_phone : '',
                    $row->ref_amount,
                    $row->paid_amount,
                    $row->balance_amount,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function create(): View
    {
        return view('admin.employees.create');
    }

    public function store(Request $request, EmployeeIdService $idService, DocumentUploadService $uploader): RedirectResponse
    {
        $portalUser = $request->attributes->get('portal_user');

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'min:4', 'max:255'],
            'dob' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'marital_status' => ['nullable', 'in:Single,Married,Divorced,Widowed'],
            'email' => ['nullable', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:20'],
            'alternate_phone' => ['nullable', 'string', 'max:20'],
            'permanent_address' => ['nullable', 'string'],
            'communication_address' => ['nullable', 'string'],
            'personal_notes' => ['nullable', 'string'],
            'designation' => ['nullable', 'string', 'max:200'],
            'department' => ['nullable', 'string', 'max:200'],
            'date_of_joining' => ['nullable', 'date'],
            'date_of_relieving' => ['nullable', 'date'],
            'monthly_salary' => ['nullable', 'numeric', 'min:0'],
            'annual_salary' => ['nullable', 'numeric', 'min:0'],
            'employment_notes' => ['nullable', 'string'],
            'bank_name' => ['nullable', 'string', 'max:200'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'ifsc_code' => ['nullable', 'string', 'max:20'],
            'ref_name' => ['nullable', 'string', 'max:200'],
            'ref_phone' => ['nullable', 'string', 'max:20'],
            'ref_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'aadhaar_number' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'sslc_number' => ['nullable', 'string', 'max:100'],
            'hsc_number' => ['nullable', 'string', 'max:100'],
            'ug_number' => ['nullable', 'string', 'max:100'],
            'pg_number' => ['nullable', 'string', 'max:100'],
            'personal_doc_notes' => ['nullable', 'string'],
            'office_doc_notes' => ['nullable', 'string'],
        ]);

        $employeeId = DB::transaction(function () use ($request, $data, $portalUser, $idService, $uploader) {
            $employeeId = $idService->generateNext('ZY');

            $refAmt = (float) ($data['ref_amount'] ?? 0);
            $paidAmt = (float) ($data['paid_amount'] ?? 0);
            $balAmt = max(0, $refAmt - $paidAmt);
            $monthly = (float) ($data['monthly_salary'] ?? 0);
            $annual = (float) ($data['annual_salary'] ?? ($monthly * 12));

            Employee::create([
                'employee_id' => $employeeId,
                'full_name' => trim($data['full_name']),
                'dob' => $data['dob'] ?? null,
                'gender' => $data['gender'] ?? null,
                'marital_status' => $data['marital_status'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'alternate_phone' => $data['alternate_phone'] ?? null,
                'permanent_address' => $data['permanent_address'] ?? null,
                'communication_address' => $data['communication_address'] ?? null,
                'personal_notes' => $data['personal_notes'] ?? null,
                'designation' => $data['designation'] ?? null,
                'department' => $data['department'] ?? null,
                'date_of_joining' => $data['date_of_joining'] ?? null,
                'date_of_relieving' => $data['date_of_relieving'] ?? null,
                'monthly_salary' => $monthly,
                'annual_salary' => $annual,
                'employment_notes' => $data['employment_notes'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account_number' => $data['bank_account_number'] ?? null,
                'ifsc_code' => isset($data['ifsc_code']) ? strtoupper(trim($data['ifsc_code'])) : null,
                'ref_name' => $data['ref_name'] ?? null,
                'ref_phone' => $data['ref_phone'] ?? null,
                'ref_amount' => $refAmt,
                'paid_amount' => $paidAmt,
                'balance_amount' => $balAmt,
                'aadhaar_number' => $data['aadhaar_number'] ?? null,
                'pan_number' => isset($data['pan_number']) ? strtoupper(trim($data['pan_number'])) : null,
                'sslc_number' => $data['sslc_number'] ?? null,
                'hsc_number' => $data['hsc_number'] ?? null,
                'ug_number' => $data['ug_number'] ?? null,
                'pg_number' => $data['pg_number'] ?? null,
                'personal_doc_notes' => $data['personal_doc_notes'] ?? null,
                'office_doc_notes' => $data['office_doc_notes'] ?? null,
                'created_by_user_id' => $portalUser->id,
            ]);

            PortalUser::create([
                'role' => 'EMPLOYEE',
                'username' => $employeeId,
                'password_plain' => $data['password'],
                'full_name' => trim($data['full_name']),
                'employee_id' => $employeeId,
                'created_by' => $portalUser->id,
            ]);

            $fileMap = [
                'profile_photo' => 'profile_photo',
                'aadhaar_file' => 'aadhaar_doc',
                'pan_file' => 'pan_doc',
                'sslc_file' => 'sslc_doc',
                'hsc_file' => 'hsc_doc',
                'ug_file' => 'ug_doc',
                'pg_file' => 'pg_doc',
                'resume_file' => 'resume',
                'offer_letter_file' => 'offer_letter',
                'hike_letter_file' => 'hike_letter',
                'exp_letter_file' => 'experience_letter',
                'form16_pf_file' => 'form16_pf',
            ];

            foreach ($fileMap as $input => $docType) {
                if ($request->hasFile($input) && $request->file($input)->isValid()) {
                    $path = $uploader->store($request->file($input), $employeeId, $docType, $data['full_name']);
                    EmployeeDocument::create([
                        'employee_id' => $employeeId,
                        'doc_type' => $docType,
                        'file_path' => $path,
                    ]);
                }
            }

            return $employeeId;
        });

        return redirect()->route('admin.employees.show', $employeeId)
            ->with('success', "Employee registered successfully with ID: {$employeeId}");
    }

    public function show(Request $request, string $employeeId): View
    {
        $employee = $this->findScopedEmployee($request, $employeeId);
        $docsByType = EmployeeDocument::where('employee_id', $employeeId)
            ->orderByDesc('id')
            ->get()
            ->groupBy('doc_type');

        return view('admin.employees.show', [
            'employee' => $employee,
            'docsByType' => $docsByType,
            'profilePic' => $docsByType->get('profile_photo')?->first(),
        ]);
    }

    public function edit(Request $request, string $employeeId): View
    {
        $employee = $this->findScopedEmployee($request, $employeeId);

        return view('admin.employees.edit', compact('employee'));
    }

    public function update(Request $request, string $employeeId): RedirectResponse
    {
        $employee = $this->findScopedEmployee($request, $employeeId);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:200'],
            'dob' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'marital_status' => ['nullable', 'in:Single,Married,Divorced,Widowed'],
            'email' => ['nullable', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:20'],
            'alternate_phone' => ['nullable', 'string', 'max:20'],
            'permanent_address' => ['nullable', 'string'],
            'communication_address' => ['nullable', 'string'],
            'designation' => ['nullable', 'string', 'max:200'],
            'department' => ['nullable', 'string', 'max:200'],
            'date_of_joining' => ['nullable', 'date'],
            'date_of_relieving' => ['nullable', 'date'],
            'monthly_salary' => ['nullable', 'numeric', 'min:0'],
            'annual_salary' => ['nullable', 'numeric', 'min:0'],
            'bank_name' => ['nullable', 'string', 'max:200'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'ifsc_code' => ['nullable', 'string', 'max:20'],
            'ref_name' => ['nullable', 'string', 'max:200'],
            'ref_phone' => ['nullable', 'string', 'max:20'],
            'ref_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'aadhaar_number' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:20'],
        ]);

        $refAmt = (float) ($data['ref_amount'] ?? 0);
        $paidAmt = (float) ($data['paid_amount'] ?? 0);
        $data['balance_amount'] = max(0, $refAmt - $paidAmt);

        $employee->update($data);

        PortalUser::where('employee_id', $employeeId)
            ->where('role', 'EMPLOYEE')
            ->update(['full_name' => trim($data['full_name'])]);

        return redirect()->route('admin.employees.show', $employeeId)
            ->with('success', 'Employee record updated successfully.');
    }

    public function destroy(string $employeeId): RedirectResponse
    {
        DB::transaction(function () use ($employeeId) {
            DB::table('zyra_users')->where('employee_id', $employeeId)->delete();
            DB::table('employee_documents')->where('employee_id', $employeeId)->delete();
            DB::table('employee_bank_details')->where('employee_id', $employeeId)->delete();
            DB::table('employee_tax_statutory')->where('employee_id', $employeeId)->delete();
            DB::table('employee_attendance_periods')->where('employee_id', $employeeId)->delete();
            DB::table('payslips')->where('employee_id', $employeeId)->delete();
            Employee::where('employee_id', $employeeId)->delete();
        });

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee deleted successfully.');
    }

    public function paymentSetup(Request $request, string $employeeId): View
    {
        $employee = $this->findScopedEmployee($request, $employeeId);
        $existingBank = DB::table('employee_bank_details')->where('employee_id', $employeeId)->first();
        $existingTax = DB::table('employee_tax_statutory')->where('employee_id', $employeeId)->first();

        return view('admin.employees.payment-setup', compact('employee', 'existingBank', 'existingTax'));
    }

    public function updatePaymentSetup(Request $request, string $employeeId): RedirectResponse
    {
        $employee = $this->findScopedEmployee($request, $employeeId);

        $data = $request->validate([
            'bank_account_number' => ['required', 'string', 'min:6', 'max:20'],
            'ifsc_code' => ['required', 'string', 'max:20'],
            'tax_pan' => ['required', 'string', 'max:20'],
            'pf_account_number' => ['nullable', 'string', 'max:50'],
            'uan' => ['nullable', 'string', 'max:50'],
            'esic_number' => ['nullable', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($employee, $employeeId, $data) {
            DB::table('employee_bank_details')->updateOrInsert(
                ['employee_id' => $employeeId],
                [
                    'bank_account_number' => trim($data['bank_account_number']),
                    'ifsc_code' => strtoupper(trim($data['ifsc_code'])),
                ]
            );

            DB::table('employee_tax_statutory')->updateOrInsert(
                ['employee_id' => $employeeId],
                [
                    'tax_pan' => strtoupper(trim($data['tax_pan'])),
                    'pf_account_number' => $data['pf_account_number'] ?: null,
                    'uan' => $data['uan'] ?: null,
                    'esic_number' => $data['esic_number'] ?: null,
                ]
            );

            $employee->update([
                'bank_account_number' => trim($data['bank_account_number']),
                'ifsc_code' => strtoupper(trim($data['ifsc_code'])),
                'pan_number' => strtoupper(trim($data['tax_pan'])),
            ]);
        });

        return redirect()->route('admin.employees.payment-setup', $employeeId)
            ->with('success', 'Bank and Tax details updated successfully.');
    }

    private function findScopedEmployee(Request $request, string $employeeId): Employee
    {
        $portalUser = $request->attributes->get('portal_user');
        $query = Employee::where('employee_id', $employeeId);
        if ($portalUser->isHr()) {
            $query->where('created_by_user_id', $portalUser->id);
        }

        return $query->firstOrFail();
    }
}
