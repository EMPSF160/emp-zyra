<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function index(): View
    {
        $runs = PayrollRun::orderByDesc('id')->get();

        return view('admin.payroll.index', compact('runs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $portalUser = $request->attributes->get('portal_user');

        $data = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        $run = PayrollRun::create([
            'period_start' => $data['period_start'],
            'period_end' => $data['period_end'],
            'status' => 'DRAFT',
            'created_by_user_id' => $portalUser->id,
        ]);

        return redirect()->route('admin.payroll.edit', $run->id)
            ->with('success', "Payroll run #{$run->id} created.");
    }

    public function edit(Request $request, int $runId): View
    {
        $portalUser = $request->attributes->get('portal_user');
        $run = PayrollRun::findOrFail($runId);

        $empQuery = Employee::query();
        if ($portalUser->isHr()) {
            $empQuery->where('created_by_user_id', $portalUser->id);
        }
        $employees = $empQuery->orderBy('employee_id')->get();

        $attendance = DB::table('employee_attendance_periods')
            ->where('payroll_run_id', $run->id)
            ->get()
            ->keyBy('employee_id');

        return view('admin.payroll.edit', compact('run', 'employees', 'attendance'));
    }

    public function finalize(Request $request, int $runId, PayrollService $payrollService): RedirectResponse
    {
        $portalUser = $request->attributes->get('portal_user');
        $run = PayrollRun::findOrFail($runId);

        $empQuery = Employee::query();
        if ($portalUser->isHr()) {
            $empQuery->where('created_by_user_id', $portalUser->id);
        }
        $employees = $empQuery->orderBy('employee_id')->get();

        $count = DB::transaction(function () use ($request, $run, $employees, $payrollService) {
            DB::table('employee_attendance_periods')->where('payroll_run_id', $run->id)->delete();
            DB::table('payslips')->where('payroll_run_id', $run->id)->delete();

            $totalDays = (int) (new \DateTimeImmutable($run->period_start))
                ->diff(new \DateTimeImmutable($run->period_end))->days + 1;

            $processed = 0;
            foreach ($employees as $emp) {
                $present = max(0, (int) $request->input("present.{$emp->employee_id}", $totalDays));
                $leaves = max(0, (int) $request->input("leaves.{$emp->employee_id}", 0));
                $lop = max(0, $totalDays - min($totalDays, $present + $leaves));

                DB::table('employee_attendance_periods')->insert([
                    'employee_id' => $emp->employee_id,
                    'payroll_run_id' => $run->id,
                    'total_working_days' => $totalDays,
                    'present_days' => $present,
                    'paid_leaves' => $leaves,
                    'lop_days' => $lop,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $computed = $payrollService->computePayroll(
                    ['salary_amount' => (float) $emp->monthly_salary],
                    [
                        'total_working_days' => $totalDays,
                        'present_days' => $present,
                        'paid_leaves' => $leaves,
                    ]
                );

                DB::table('payslips')->insert([
                    'employee_id' => $emp->employee_id,
                    'payroll_run_id' => $run->id,
                    'gross_amount' => $computed['gross'],
                    'deductions_amount' => $computed['deductions'],
                    'net_amount' => $computed['net'],
                    'status' => 'GENERATED',
                    'generated_at' => now(),
                ]);

                $processed++;
            }

            $run->update(['status' => 'FINALIZED']);

            return $processed;
        });

        return redirect()->route('admin.payroll.edit', $run->id)
            ->with('success', "Payroll run finalized for {$count} employee(s).");
    }
}
