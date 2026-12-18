<?php

use App\Http\Controllers\AdminEmployeeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeePortalController;
use App\Http\Controllers\PayrollController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Auth routes
Route::get('/login/employee', [AuthController::class, 'showEmployeeLogin'])->name('login.employee');
Route::post('/login/employee', [AuthController::class, 'loginEmployee'])->name('login.employee.post');

Route::get('/login/hr', [AuthController::class, 'showHrLogin'])->name('login.hr');
Route::post('/login/hr', [AuthController::class, 'loginHr'])->name('login.hr.post');

Route::get('/login/md', [AuthController::class, 'showMdLogin'])->name('login.md');
Route::post('/login/md', [AuthController::class, 'loginMd'])->name('login.md.post');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');

// Employee Self-Service
Route::middleware(['portal.role:EMPLOYEE'])->group(function () {
    Route::get('/employee/dashboard', [EmployeePortalController::class, 'dashboard'])->name('employee.dashboard');
});

// Shared Document Download (Employee own / HR own / MD all)
Route::middleware(['portal.role:EMPLOYEE,HR,MD'])->group(function () {
    Route::get('/documents/{id}/download', [EmployeePortalController::class, 'downloadDocument'])->name('documents.download');
});

// HR & MD Admin Routes
Route::middleware(['portal.role:MD,HR'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/employees', [AdminEmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/export', [AdminEmployeeController::class, 'exportCsv'])->name('employees.export');
    Route::get('/employees/create', [AdminEmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [AdminEmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employeeId}', [AdminEmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{employeeId}/edit', [AdminEmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employeeId}', [AdminEmployeeController::class, 'update'])->name('employees.update');
    Route::get('/employees/{employeeId}/payment-setup', [AdminEmployeeController::class, 'paymentSetup'])->name('employees.payment-setup');
    Route::post('/employees/{employeeId}/payment-setup', [AdminEmployeeController::class, 'updatePaymentSetup'])->name('employees.payment-setup.post');

    Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
    Route::post('/payroll', [PayrollController::class, 'store'])->name('payroll.store');
    Route::get('/payroll/{runId}', [PayrollController::class, 'edit'])->name('payroll.edit');
    Route::post('/payroll/{runId}/finalize', [PayrollController::class, 'finalize'])->name('payroll.finalize');
});

// MD-Only Routes
Route::middleware(['portal.role:MD'])->prefix('admin')->name('admin.')->group(function () {
    Route::delete('/employees/{employeeId}', [AdminEmployeeController::class, 'destroy'])->name('employees.destroy');
    Route::get('/hr/register', [AuthController::class, 'showRegisterHr'])->name('hr.create');
    Route::post('/hr/register', [AuthController::class, 'storeHr'])->name('hr.store');
});
