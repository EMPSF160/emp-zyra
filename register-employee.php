<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Unified Employee Registration Page
 * 6 Sections: Personal, Employment, Bank, Reference, Personal Docs, Office Docs
 */
render_page('Employee Registration', function (): void {
    $user = rbac_require_roles(['MD', 'HR']);
    $pdo = db();

    $error = null;
    $success = null;
    $values = $_POST;

    // Helper for form values
    $fv = fn(string $k): string => h((string) ($values[$k] ?? ''));

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            csrf_verify();

            // --- 1. PERSONAL DETAILS ---
            $fullName = v_required($_POST['full_name'] ?? null, 'full_name');
            if (preg_match('/[0-9\!\@\#\$\%\^\&\*\(\)\_\+\=\[\]\{\}\;\:\'\"\<\>\?\/\\\|]/', $fullName)) {
                throw new RuntimeException('Full Name should not accept numbers or special characters.');
            }

            $phone = preg_replace('/[^0-9]/', '', (string)($_POST['phone'] ?? ''));
            if (strlen($phone) !== 10) throw new RuntimeException('Primary Mobile number must be exactly 10 digits.');

            $altPhone = preg_replace('/[^0-9]/', '', (string)($_POST['alternate_phone'] ?? ''));
            if ($altPhone !== '' && strlen($altPhone) !== 10) throw new RuntimeException('Alternate Mobile number must be exactly 10 digits.');

            $email = v_email($_POST['email'] ?? null, 'email');
            $gender = v_required($_POST['gender'] ?? null, 'gender');
            $marital = v_required($_POST['marital_status'] ?? null, 'marital_status');
            $pAddress = v_required($_POST['permanent_address'] ?? null, 'permanent_address');
            $cAddress = v_required($_POST['current_address'] ?? null, 'current_address');
            $personalNotes = (string)($_POST['personal_notes'] ?? '');

            // --- 2. EMPLOYMENT INFORMATION ---
            $employeeId = strtoupper(v_required($_POST['employee_id'] ?? null, 'employee_id'));
            if (!preg_match('/^[A-Z0-9]+$/', $employeeId)) {
                throw new RuntimeException('Employee ID should contain only uppercase letters and numbers.');
            }

            // Check uniqueness
            $chkE = $pdo->prepare('SELECT id FROM employees WHERE employee_id = ? LIMIT 1');
            $chkE->execute([$employeeId]);
            if ($chkE->fetch()) throw new RuntimeException('Employee ID "' . $employeeId . '" is already registered.');

            $dept = v_required($_POST['department'] ?? null, 'department');
            $desig = v_required($_POST['designation'] ?? null, 'designation');
            $doj = v_required($_POST['doj'] ?? null, 'doj');
            $dor = $_POST['dor'] ?? null;
            $monthlySalary = (float)($_POST['monthly_salary'] ?? 0);
            $annualSalary = $monthlySalary * 12;
            $employmentNotes = (string)($_POST['employment_notes'] ?? '');

            // --- 3. BANK DETAILS ---
            $bankName = v_required($_POST['bank_name'] ?? null, 'bank_name');
            $bankAcc = v_required($_POST['bank_account_number'] ?? null, 'bank_account_number');
            $ifsc = v_required($_POST['ifsc_code'] ?? null, 'ifsc_code');

            // --- 4. REFERENCE DETAILS ---
            $refName = (string)($_POST['ref_name'] ?? '');
            if ($refName !== '' && preg_match('/[^a-zA-Z\s]/', $refName)) {
                throw new RuntimeException('Reference Name should accept only letters.');
            }
            $refPhone = preg_replace('/[^0-9]/', '', (string)($_POST['ref_phone'] ?? ''));
            if ($refPhone !== '' && strlen($refPhone) !== 10) throw new RuntimeException('Reference Mobile number must be 10 digits.');
            
            $refAmount = (float)($_POST['ref_amount'] ?? 0);
            $paidAmount = (float)($_POST['paid_amount'] ?? 0);
            $balanceAmount = (float)($_POST['balance_amount'] ?? 0);

            // --- 5. DOCUMENT NUMBERS ---
            $aadhaarNum = v_required($_POST['aadhaar_number'] ?? null, 'aadhaar_number');
            $panNum = v_required($_POST['pan_number'] ?? null, 'pan_number');
            $chkUsername = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            $chkUsername->execute([$aadhaarNum]);
            if ($chkUsername->fetch()) {
                throw new RuntimeException('A user account already exists for this Aadhaar number. Please verify the employee details before registering again.');
            }
            $sslcNum = (string)($_POST['sslc_number'] ?? '');
            $hscNum = (string)($_POST['hsc_number'] ?? '');
            $ugNum = (string)($_POST['ug_number'] ?? '');
            $pgNum = (string)($_POST['pg_number'] ?? '');
            $personalDocNotes = (string)($_POST['personal_doc_notes'] ?? '');
            $officeDocNotes = (string)($_POST['office_doc_notes'] ?? '');

            // --- DATABASE TRANSACTION ---
            $pdo->beginTransaction();

            // A) Main Employee Table
            $stmt = $pdo->prepare('
                INSERT INTO employees (
                    employee_id, full_name, dob, gender, marital_status,
                    email, phone, alternate_phone, permanent_address, current_address,
                    department, designation, date_of_joining, date_of_relieving,
                    monthly_salary, annual_salary,
                    bank_name, bank_account_number, ifsc_code,
                    ref_name, ref_phone, ref_amount, paid_amount, balance_amount,
                    aadhaar_number, pan_number, sslc_number, hsc_number, ug_number, pg_number,
                    personal_notes, employment_notes, personal_doc_notes, office_doc_notes,
                    created_by_user_id
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ');
            $stmt->execute([
                $employeeId, $fullName, $_POST['dob'] ?? null, $gender, $marital,
                $email, $phone, $altPhone, $pAddress, $cAddress,
                $dept, $desig, $doj, $dor ?: null,
                $monthlySalary, $annualSalary,
                $bankName, $bankAcc, $ifsc,
                $refName, $refPhone, $refAmount, $paidAmount, $balanceAmount,
                $aadhaarNum, $panNum, $sslcNum, $hscNum, $ugNum, $pgNum,
                $personalNotes, $employmentNotes, $personalDocNotes, $officeDocNotes,
                (int)$user['id']
            ]);

            // B) Create User Account (Aadhar=User, PAN=Pass)
            $pdo->prepare('INSERT INTO users(role, username, password_plain, full_name, employee_id) VALUES(\'EMPLOYEE\', ?, ?, ?, ?)')
                ->execute([$aadhaarNum, $panNum, $fullName, $employeeId]);

            // C) DOCUMENT UPLOADS
            $uploads = [
                'aadhaar_file' => 'aadhaar_doc',
                'pan_file' => 'pan_doc',
                'sslc_file' => 'sslc_doc',
                'hsc_file' => 'hsc_doc',
                'ug_file' => 'ug_doc',
                'pg_file' => 'pg_doc',
                'profile_pic' => 'profile_photo',
                'resume_file' => 'resume',
                'offer_letter_file' => 'offer_letter',
                'hike_letter_file' => 'hike_letter',
                'exp_letter_file' => 'experience_letter',
                'form16_pf_file' => 'form16_pf'
            ];

            foreach ($uploads as $input => $type) {
                if (isset($_FILES[$input]) && $_FILES[$input]['error'] === UPLOAD_ERR_OK) {
                    $path = upload_document($_FILES[$input], $employeeId, $type, $fullName);
                    $pdo->prepare('INSERT INTO employee_documents(employee_id, doc_type, file_path) VALUES (?, ?, ?)')
                        ->execute([$employeeId, $type, $path]);
                }
            }

            // D) Individual Payslips (6 months)
            for ($i = 1; $i <= 6; $i++) {
                $input = "payslip_m$i";
                if (isset($_FILES[$input]) && $_FILES[$input]['error'] === UPLOAD_ERR_OK) {
                    $path = upload_document($_FILES[$input], $employeeId, "payslip_month_$i", $fullName);
                    $pdo->prepare('INSERT INTO employee_documents(employee_id, doc_type, file_path) VALUES (?, ?, ?)')
                        ->execute([$employeeId, "payslip_month_$i", $path]);
                }
            }

            $pdo->commit();
            $success = "Employee $fullName registered successfully with ID: $employeeId";
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        }
    }

    // --- UI DISPLAY ---
    echo '<div class="breadcrumb"><a href="admin-employee-list.php">← Employees</a><span class="breadcrumb-sep">/</span><span>Registration</span></div>';
    
    if ($error) echo '<div class="error">⚠️ ' . h($error) . '</div>';
    if ($success) {
        echo '<div class="success" style="padding:40px;text-align:center;border-radius:20px;box-shadow:var(--shadow-lg);">';
        echo '<div style="font-size:4rem;margin-bottom:16px;">✨</div>';
        echo '<h2 style="color:var(--success);">' . h($success) . '</h2>';
        echo '<p style="font-size:1.1rem;margin-bottom:24px;opacity:.7;">Credentials: ' . h($_POST['aadhaar_number'] ?? '') . ' / ' . h($_POST['pan_number'] ?? '') . '</p>';
        echo '<div style="display:flex;gap:12px;justify-content:center;">';
        echo '<a class="btn" href="admin-employee-details.php?employee_id=' . urlencode($employeeId ?? '') . '">View Profile →</a>';
        echo '<a class="btn secondary" href="register-employee.php">New Registration</a>';
        echo '</div></div>';
        return;
    }

    echo '<div class="page-header">';
    echo '<div><div class="section-label">HR Management</div><h1>Unified Employee Registration</h1>';
    echo '<p class="page-subtitle">Complete all six sections below to onboard a new team member.</p></div>';
    echo '</div>';

    echo '<form method="post" enctype="multipart/form-data" id="registrationForm" oninput="validateForm()">';
    echo '<input type="hidden" name="' . h(csrf_input_name()) . '" value="' . h(csrf_token()) . '"/>';

    // SECTION 1: PERSONAL DETAILS
    echo '<div class="card elevated">';
    echo '<h3>Section 1: Personal Details</h3>';
    echo '<div class="grid-2">';
    echo '<div><label>Full Name *</label><input name="full_name" required placeholder="Mixed case, no numbers/special chars" oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, \'\')" value="' . $fv('full_name') . '"/></div>';
    echo '<div><label>Email ID *</label><input name="email" type="email" required placeholder="Standard Format" value="' . $fv('email') . '"/></div>';
    echo '</div>';
    echo '<div class="grid-2" style="margin-top:12px;">';
    echo '<div><label>Mobile Number *</label><input name="phone" id="phone" required maxlength="10" placeholder="10 Digits Only" oninput="this.value = this.value.replace(/[^0-9]/g, \'\')" value="' . $fv('phone') . '"/></div>';
    echo '<div><label>Alternate Mobile Number</label><input name="alternate_phone" id="alt_phone" maxlength="10" placeholder="10 Digits Only" oninput="this.value = this.value.replace(/[^0-9]/g, \'\')" value="' . $fv('alternate_phone') . '"/></div>';
    echo '</div>';
    echo '<div class="grid-3" style="margin-top:12px;">';
    echo '<div><label>Date of Birth *</label><input name="dob" type="date" required value="' . $fv('dob') . '"/></div>';
    echo '<div><label>Gender *</label><select name="gender" required><option value="">Select</option><option value="Male" ' . ($fv('gender')==='Male'?'selected':'') . '>Male</option><option value="Female" ' . ($fv('gender')==='Female'?'selected':'') . '>Female</option><option value="Other" ' . ($fv('gender')==='Other'?'selected':'') . '>Other</option></select></div>';
    echo '<div><label>Marital Status *</label><select name="marital_status" required><option value="">Select</option><option value="Single" ' . ($fv('marital_status')==='Single'?'selected':'') . '>Single</option><option value="Married" ' . ($fv('marital_status')==='Married'?'selected':'') . '>Married</option><option value="Divorced" ' . ($fv('marital_status')==='Divorced'?'selected':'') . '>Divorced</option></select></div>';
    echo '</div>';
    echo '<div class="grid-2" style="margin-top:12px;">';
    echo '<div><label>Permanent Address *</label><textarea name="permanent_address" id="perm_addr" rows="3" required>' . $fv('permanent_address') . '</textarea></div>';
    echo '<div>';
    echo '<label>Communication Address * <span style="font-weight:normal;float:right;"><input type="checkbox" id="sync_addr" onclick="copyAddress()"> Same as permanent</span></label>';
    echo '<textarea name="current_address" id="comm_addr" rows="3" required>' . $fv('current_address') . '</textarea>';
    echo '</div>';
    echo '</div>';
    echo '<div style="margin-top:12px;"><label>Personal Notes / Others</label><textarea name="personal_notes" placeholder="Any additional notes..." rows="2">' . $fv('personal_notes') . '</textarea></div>';
    echo '</div>';

    // SECTION 2: EMPLOYMENT INFORMATION
    echo '<div class="card elevated">';
    echo '<h3>Section 2: Employment Information</h3>';
    echo '<div class="grid-2">';
    echo '<div><label>Employee ID *</label><input name="employee_id" required placeholder="UPPERCASE & Numbers Only" oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, \'\')" value="' . $fv('employee_id') . '"/></div>';
    echo '<div><label>Department *</label><select name="department" required><option value="">Select</option><option value="Management" ' . ($fv('department')==='Management'?'selected':'') . '>Management</option><option value="Development" ' . ($fv('department')==='Development'?'selected':'') . '>Development</option><option value="Accounts" ' . ($fv('department')==='Accounts'?'selected':'') . '>Accounts</option></select></div>';
    echo '</div>';
    echo '<div class="grid-2" style="margin-top:12px;">';
    echo '<div><label>Designation *</label><input name="designation" required placeholder="e.g. Senior Developer" value="' . $fv('designation') . '"/></div>';
    echo '<div><label>Monthly Salary *</label><input name="monthly_salary" id="monthly_salary" type="number" required placeholder="e.g. 35000" oninput="calcSalary()" value="' . $fv('monthly_salary') . '"/></div>';
    echo '</div>';
    echo '<div class="grid-3" style="margin-top:12px;">';
    echo '<div><label>Date of Joining *</label><input name="doj" type="date" required value="' . $fv('doj') . '"/></div>';
    echo '<div><label>Date of Relieving</label><input name="dor" type="date" value="' . $fv('dor') . '"/></div>';
    echo '<div><label>Annual Salary (Calculated)</label><input id="annual_salary" readonly disabled style="background:var(--gray-100);cursor:not-allowed;"/></div>';
    echo '</div>';
    echo '<div style="margin-top:12px;"><label>Employment Notes / Others</label><textarea name="employment_notes" placeholder="Additional details..." rows="2">' . $fv('employment_notes') . '</textarea></div>';
    echo '</div>';

    // SECTION 3: BANK DETAILS
    echo '<div class="card elevated">';
    echo '<h3>Section 3: Bank Details</h3>';
    echo '<div class="grid-3" style="gap:16px;">';
    echo '<div><label>Bank Name *</label><input name="bank_name" required placeholder="SBI, HDFC, etc." value="' . $fv('bank_name') . '"/></div>';
    echo '<div><label>Account Number *</label><input name="bank_account_number" required placeholder="Full Account Number" value="' . $fv('bank_account_number') . '"/></div>';
    echo '<div><label>IFSC Code *</label><input name="ifsc_code" required placeholder="SBIN0001234" oninput="this.value = this.value.toUpperCase()" value="' . $fv('ifsc_code') . '"/></div>';
    echo '</div>';
    echo '</div>';

    // SECTION 4: REFERENCE DETAILS
    echo '<div class="card elevated">';
    echo '<h3>Section 4: Reference Details</h3>';
    echo '<div class="grid-2">';
    echo '<div><label>Reference Name</label><input name="ref_name" placeholder="Only Letters" oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, \'\')" value="' . $fv('ref_name') . '"/></div>';
    echo '<div><label>Reference Mobile</label><input name="ref_phone" maxlength="10" placeholder="10 Digits Only" oninput="this.value = this.value.replace(/[^0-9]/g, \'\')" value="' . $fv('ref_phone') . '"/></div>';
    echo '</div>';
    echo '<div class="grid-3" style="margin-top:12px;">';
    echo '<div><label>Reference Amount</label><input name="ref_amount" id="ref_amount" type="number" placeholder="Numbers Only" oninput="calcReference()" value="' . $fv('ref_amount') . '"/></div>';
    echo '<div><label>Paid Amount</label><input name="paid_amount" id="paid_amount" type="number" oninput="calcReference()" value="' . $fv('paid_amount') . '"/></div>';
    echo '<div><label>Balance Amount</label><input name="balance_amount" id="balance_amount" type="number" readonly style="background:var(--gray-100);" value="' . $fv('balance_amount') . '"/></div>';
    echo '</div>';
    echo '</div>';

    // SECTION 5: PERSONAL DOCUMENTS UPLOAD
    echo '<div class="card elevated">';
    echo '<h3>Section 5: Employee Personal Documents Upload</h3>';
    echo '<p style="font-size:12px;color:var(--text-muted);margin-bottom:16px;">Upload files and enter document numbers. Max file size: 10MB.</p>';
    
    echo '<div class="grid-2" style="border-bottom:1px solid var(--gray-100);padding-bottom:16px;margin-bottom:16px;">';
    echo '<div><label>Aadhar Card Upload *</label><input type="file" name="aadhaar_file" required/></div>';
    echo '<div><label>Aadhar Number *</label><input name="aadhaar_number" required maxlength="12" placeholder="12 Digits" oninput="this.value = this.value.replace(/[^0-9]/g, \'\')" value="' . $fv('aadhaar_number') . '"/></div>';
    echo '</div>';

    echo '<div class="grid-2" style="border-bottom:1px solid var(--gray-100);padding-bottom:16px;margin-bottom:16px;">';
    echo '<div><label>PAN Card Upload *</label><input type="file" name="pan_file" required/></div>';
    echo '<div><label>PAN Card Number *</label><input name="pan_number" required maxlength="10" placeholder="ABCDE1234F" oninput="this.value = this.value.toUpperCase()" value="' . $fv('pan_number') . '"/></div>';
    echo '</div>';

    echo '<div class="grid-2" style="margin-top:8px;">';
    echo '<div><label>SSLC Upload</label><input type="file" name="sslc_file"/></div>';
    echo '<div><label>SSLC Reg/Cert Number</label><input name="sslc_number" value="' . $fv('sslc_number') . '"/></div>';
    echo '</div>';

    echo '<div class="grid-2" style="margin-top:8px;">';
    echo '<div><label>HSC Upload</label><input type="file" name="hsc_file"/></div>';
    echo '<div><label>HSC Reg/Cert Number</label><input name="hsc_number" value="' . $fv('hsc_number') . '"/></div>';
    echo '</div>';

    echo '<div class="grid-2" style="margin-top:8px;">';
    echo '<div><label>UG Upload</label><input type="file" name="ug_file"/></div>';
    echo '<div><label>UG Reg/Cert Number</label><input name="ug_number" value="' . $fv('ug_number') . '"/></div>';
    echo '</div>';

    echo '<div class="grid-2" style="margin-top:8px;">';
    echo '<div><label>PG Upload</label><input type="file" name="pg_file"/></div>';
    echo '<div><label>PG Reg/Cert Number</label><input name="pg_number" value="' . $fv('pg_number') . '"/></div>';
    echo '</div>';

    echo '<div class="grid-2" style="margin-top:16px;padding-top:16px;border-top:2px solid var(--blue-50);">';
    echo '<div><label>Profile Picture Upload</label><input type="file" name="profile_pic" accept="image/*"/></div>';
    echo '<div><label>Resume Upload (PDF)</label><input type="file" name="resume_file" accept=".pdf,.doc,.docx"/></div>';
    echo '</div>';

    echo '<div style="margin-top:12px;"><label>Others / Document Notes</label><textarea name="personal_doc_notes" placeholder="Enter any notes about personal documents..." rows="2">' . $fv('personal_doc_notes') . '</textarea></div>';
    echo '</div>';

    // SECTION 6: OFFICE DOCUMENTS
    echo '<div class="card elevated" style="margin-bottom:80px;">';
    echo '<h3>Section 6: Office Documents</h3>';
    echo '<div class="grid-2">';
    echo '<div><label>Offer Letter Upload</label><input type="file" name="offer_letter_file"/></div>';
    echo '<div><label>Hike Letter Upload</label><input type="file" name="hike_letter_file"/></div>';
    echo '</div>';

    echo '<h4 style="margin-top:20px;color:var(--blue-500);font-size:12px;">Payslip History (Last 6 Months)</h4>';
    echo '<div class="grid-3" style="gap:12px;">';
    for ($i = 1; $i <= 6; $i++) {
        echo '<div><label>Month ' . $i . ' Payslip</label><input type="file" name="payslip_m' . $i . '"/></div>';
    }
    echo '</div>';

    echo '<div class="grid-2" style="margin-top:12px;">';
    echo '<div><label>Experience Letter Upload</label><input type="file" name="exp_letter_file"/></div>';
    echo '<div><label>Form 16 / PF Docs Upload</label><input type="file" name="form16_pf_file"/></div>';
    echo '</div>';

    echo '<div style="margin-top:12px;"><label>Office Others</label><textarea name="office_doc_notes" placeholder="Additional office document notes..." rows="2">' . $fv('office_doc_notes') . '</textarea></div>';
    echo '</div>';

    echo '<div style="position:sticky;bottom:0;background:var(--white);border-top:1.5px solid var(--gray-200);padding:20px 0;margin-top:20px;z-index:90;display:flex;justify-content:center;">';
    echo '<button class="btn" type="submit" style="width:100%;max-width:400px;justify-content:center;padding:16px;font-size:1.1rem;box-shadow:var(--shadow-lg);">🚀 Complete Registration & Sync Database</button>';
    echo '</div>';

    echo '</form>';

    // JAVASCRIPT
    echo '<script>
        function copyAddress() {
            const check = document.getElementById("sync_addr");
            const perm = document.getElementById("perm_addr");
            const comm = document.getElementById("comm_addr");
            if (check.checked) {
                comm.value = perm.value;
            }
        }

        function calcSalary() {
            const monthly = parseFloat(document.getElementById("monthly_salary").value) || 0;
            const annual = monthly * 12;
            document.getElementById("annual_salary").value = annual.toLocaleString("en-IN", { style: "currency", currency: "INR" });
        }

        function calcReference() {
            const amount = parseFloat(document.getElementById("ref_amount").value) || 0;
            const paid = parseFloat(document.getElementById("paid_amount").value) || 0;
            document.getElementById("balance_amount").value = amount - paid;
        }

        function validateForm() {
            // Future real-time validation enhancements can go here
        }

        // Auto-run on load if values exist
        window.addEventListener("DOMContentLoaded", () => {
            calcSalary();
            calcReference();
        });
    </script>';

    echo '<style>
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }
        .section-label { font-size: 11px; font-weight: 700; color: var(--blue-500); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
        h3 { border-bottom: 2px solid var(--blue-50); padding-bottom: 15px; margin-bottom: 25px; color: var(--blue-800); }
        .card { padding: 30px; margin-bottom: 30px; transition: all 0.3s ease; }
        .card:hover { transform: translateY(-3px); }
        input[type="file"] { padding: 8px; background: var(--gray-50); border: 1px dashed var(--blue-200); }
        input[type="file"]:hover { border-color: var(--blue-400); background: var(--blue-50); }
        textarea { resize: vertical; }
        @media (max-width: 768px) {
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
        }
    </style>';
});
