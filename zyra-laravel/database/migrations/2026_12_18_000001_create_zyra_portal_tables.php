<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('zyra_users')) {
            Schema::create('zyra_users', function (Blueprint $table) {
                $table->id();
                $table->enum('role', ['MD', 'HR', 'EMPLOYEE']);
                $table->string('username', 100)->unique();
                $table->string('password_plain', 255);
                $table->string('full_name', 200)->default('');
                $table->string('employee_id', 20)->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->id();
                $table->string('employee_id', 20)->unique();
                $table->string('full_name', 200);
                $table->date('dob')->nullable();
                $table->enum('gender', ['Male', 'Female', 'Other'])->nullable();
                $table->enum('marital_status', ['Single', 'Married', 'Divorced', 'Widowed'])->nullable();
                $table->string('email', 200)->nullable();
                $table->string('phone', 20)->nullable();
                $table->string('alternate_phone', 20)->nullable();
                $table->text('permanent_address')->nullable();
                $table->text('communication_address')->nullable();
                $table->text('current_address')->nullable();
                $table->text('personal_notes')->nullable();

                $table->string('designation', 200)->nullable();
                $table->string('department', 200)->nullable();
                $table->date('date_of_joining')->nullable();
                $table->date('date_of_relieving')->nullable();
                $table->date('resigned_date')->nullable();
                $table->decimal('monthly_salary', 12, 2)->default(0);
                $table->decimal('annual_salary', 12, 2)->default(0);
                $table->text('employment_notes')->nullable();

                $table->string('bank_name', 200)->nullable();
                $table->string('bank_account_number', 50)->nullable();
                $table->string('ifsc_code', 20)->nullable();

                $table->string('ref_name', 200)->nullable();
                $table->string('ref_phone', 20)->nullable();
                $table->decimal('ref_amount', 12, 2)->default(0);
                $table->decimal('paid_amount', 12, 2)->default(0);
                $table->decimal('balance_amount', 12, 2)->default(0);

                $table->string('aadhaar_number', 20)->nullable();
                $table->string('pan_number', 20)->nullable();
                $table->string('tax_pan', 20)->nullable();
                $table->string('sslc_number', 100)->nullable();
                $table->string('hsc_number', 100)->nullable();
                $table->string('ug_number', 100)->nullable();
                $table->string('pg_number', 100)->nullable();

                $table->text('personal_doc_notes')->nullable();
                $table->text('office_doc_notes')->nullable();

                $table->unsignedBigInteger('created_by_user_id')->nullable()->index();
                $table->string('employment_type', 20)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_documents')) {
            Schema::create('employee_documents', function (Blueprint $table) {
                $table->id();
                $table->string('employee_id', 20)->index();
                $table->string('doc_type', 100)->index();
                $table->string('file_path', 500);
                $table->timestamp('uploaded_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('employee_bank_details')) {
            Schema::create('employee_bank_details', function (Blueprint $table) {
                $table->id();
                $table->string('employee_id', 20)->unique();
                $table->string('bank_account_number', 50)->nullable();
                $table->string('ifsc_code', 20)->nullable();
                $table->string('bank_name', 200)->nullable();
            });
        }

        if (!Schema::hasTable('employee_tax_statutory')) {
            Schema::create('employee_tax_statutory', function (Blueprint $table) {
                $table->id();
                $table->string('employee_id', 20)->unique();
                $table->string('tax_pan', 20)->nullable();
                $table->string('pf_account_number', 50)->nullable();
                $table->string('uan', 50)->nullable();
                $table->string('esic_number', 50)->nullable();
            });
        }

        if (!Schema::hasTable('payroll_runs')) {
            Schema::create('payroll_runs', function (Blueprint $table) {
                $table->id();
                $table->date('period_start');
                $table->date('period_end');
                $table->enum('status', ['DRAFT', 'FINALIZED'])->default('DRAFT');
                $table->unsignedBigInteger('created_by_user_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_attendance_periods')) {
            Schema::create('employee_attendance_periods', function (Blueprint $table) {
                $table->id();
                $table->string('employee_id', 20)->index();
                $table->unsignedBigInteger('payroll_run_id')->index();
                $table->integer('total_working_days')->default(0);
                $table->integer('present_days')->default(0);
                $table->integer('paid_leaves')->default(0);
                $table->integer('lop_days')->default(0);
                $table->decimal('overtime_hours', 8, 2)->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('payslips')) {
            Schema::create('payslips', function (Blueprint $table) {
                $table->id();
                $table->string('employee_id', 20)->index();
                $table->unsignedBigInteger('payroll_run_id')->index();
                $table->decimal('gross_amount', 12, 2)->default(0);
                $table->decimal('deductions_amount', 12, 2)->default(0);
                $table->decimal('net_amount', 12, 2)->default(0);
                $table->enum('status', ['GENERATED', 'UPLOADED'])->default('GENERATED');
                $table->timestamp('generated_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('employee_attendance_periods');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('employee_tax_statutory');
        Schema::dropIfExists('employee_bank_details');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('zyra_users');
    }
};
