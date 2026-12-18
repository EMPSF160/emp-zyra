<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Enhanced Employee Edit Page
 * Follows the 6-section structure of registration
 */
render_page('Edit Employee', function (): void {
    $user = rbac_require_roles(['MD', 'HR']);
    $pdo  = db();
    $employeeId = $_GET['employee_id'] ?? null;

    if (!$employeeId) {
        echo '<div class="error">Missing employee_id</div>';
        return;
    }

    // Fetch existing data
    $stmt = $pdo->prepare('SELECT * FROM employees WHERE employee_id = ? LIMIT 1');
    $stmt->execute([$employeeId]);
    $emp = $stmt->fetch();

    if (!$emp) {
        echo '<div class="error">Employee not found</div>';
        return;
    }

    // HR permission check
    if ($user['role'] === 'HR' && (int)$emp['created_by_user_id'] !== (int)$user['id']) {
        echo '<div class="error">Access denied.</div>';
        return;
    }

    $error = null;
    $success = null;
    $gv = fn($k, $default = '') => h((string)($_POST[$k] ?? $emp[$k] ?? $default));

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            csrf_verify();
            
            // Validate basic fields
            $fullName = v_required($_POST['full_name'] ?? null, 'full_name');
            $monthlySalary = (float)($_POST['monthly_salary'] ?? 0);
            $annualSalary = $monthlySalary * 12;

            $pdo->beginTransaction();
            
            // Update employees
            $stmt = $pdo->prepare('
                UPDATE employees SET 
                    full_name = ?, email = ?, phone = ?, alternate_phone = ?,
                    permanent_address = ?, communication_address = ?, personal_notes = ?,
                    department = ?, designation = ?, date_of_joining = ?, date_of_relieving = ?,
                    monthly_salary = ?, annual_salary = ?, employment_notes = ?,
                    bank_name = ?, bank_account_number = ?, ifsc_code = ?,
                    ref_name = ?, ref_phone = ?, ref_amount = ?, paid_amount = ?, balance_amount = ?,
                    aadhaar_number = ?, pan_number = ?, sslc_number = ?, hsc_number = ?, ug_number = ?, pg_number = ?,
                    personal_doc_notes = ?, office_doc_notes = ?
                WHERE employee_id = ?
            ');
            $stmt->execute([
                $fullName, $_POST['email'] ?? '', $_POST['phone'] ?? '', $_POST['alternate_phone'] ?? '',
                $_POST['permanent_address'] ?? '', $_POST['current_address'] ?? '', $_POST['personal_notes'] ?? '',
                $_POST['department'] ?? '', $_POST['designation'] ?? '', $_POST['doj'] ?? null, $_POST['dor'] ?: null,
                $monthlySalary, $annualSalary, $_POST['employment_notes'] ?? '',
                $_POST['bank_name'] ?? '', $_POST['bank_account_number'] ?? '', $_POST['ifsc_code'] ?? '',
                $_POST['ref_name'] ?? '', $_POST['ref_phone'] ?? '', (float)$_POST['ref_amount'], (float)$_POST['paid_amount'], (float)$_POST['balance_amount'],
                $_POST['aadhaar_number'] ?? '', $_POST['pan_number'] ?? '', $_POST['sslc_number'] ?? '', $_POST['hsc_number'] ?? '', $_POST['ug_number'] ?? '', $_POST['pg_number'] ?? '',
                $_POST['personal_doc_notes'] ?? '', $_POST['office_doc_notes'] ?? '',
                $employeeId
            ]);

            // Update Users table
            $stmt = $pdo->prepare('UPDATE users SET full_name = ? WHERE employee_id = ?');
            $stmt->execute([$fullName, $employeeId]);

            // Handle new uploads if any
            $uploads = [
                'aadhaar_file' => 'aadhaar_doc',
                'pan_file' => 'pan_doc',
                'profile_pic' => 'profile_photo',
                'resume_file' => 'resume'
            ];
            foreach ($uploads as $input => $type) {
                if (isset($_FILES[$input]) && $_FILES[$input]['error'] === UPLOAD_ERR_OK) {
                    $path = upload_document($_FILES[$input], $employeeId, $type, $fullName);
                    $pdo->prepare('INSERT INTO employee_documents(employee_id, doc_type, file_path) VALUES (?, ?, ?)')
                        ->execute([$employeeId, $type, $path]);
                }
            }

            $pdo->commit();
            $success = "Employee updated successfully.";
            header("Location: admin-employee-details.php?employee_id=".urlencode($employeeId)."&success=1");
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        }
    }

    echo '<div class="breadcrumb"><a href="admin-employee-list.php">← Employees</a> / <a href="admin-employee-details.php?employee_id='.urlencode($employeeId).'">Details</a> / <span>Edit</span></div>';
    echo '<div class="page-header"><h1>Edit Employee: ' . h((string)($emp['full_name'] ?? '')) . '</h1><p class="muted">ID: ' . h($employeeId) . '</p></div>';

    if ($error) echo '<div class="error">⚠️ '.h($error).'</div>';

    echo '<form method="post" enctype="multipart/form-data" id="editForm">';
    echo '<input type="hidden" name="' . h(csrf_input_name()) . '" value="' . h(csrf_token()) . '"/>';

    // SECTION 1
    echo '<div class="card elevated"><h3>Section 1: Personal Details</h3><div class="grid-2">';
    echo '<div><label>Full Name *</label><input name="full_name" required oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, \'\')" value="'.$gv('full_name').'"/></div>';
    echo '<div><label>Email ID *</label><input name="email" type="email" required value="'.$gv('email').'"/></div>';
    echo '</div><div class="grid-2" style="margin-top:12px;">';
    echo '<div><label>Phone *</label><input name="phone" required maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, \'\')" value="'.$gv('phone').'"/></div>';
    echo '<div><label>Alt Phone</label><input name="alternate_phone" maxlength="10" value="'.$gv('alternate_phone').'"/></div>';
    echo '</div><div class="grid-2" style="margin-top:12px;">';
    echo '<div><label>Permanent Address *</label><textarea name="permanent_address" rows="2">'.$gv('permanent_address').'</textarea></div>';
    echo '<div><label>Communication Address *</label><textarea name="current_address" rows="2">'.$gv('communication_address', $emp['current_address']??'').'</textarea></div>';
    echo '</div></div>';

    // SECTION 2
    echo '<div class="card elevated"><h3>Section 2: Employment Information</h3><div class="grid-2">';
    echo '<div><label>Department</label><select name="department"><option value="Management" '.($gv('department')==='Management'?'selected':'').'>Management</option><option value="Development" '.($gv('department')==='Development'?'selected':'').'>Development</option><option value="Accounts" '.($gv('department')==='Accounts'?'selected':'').'>Accounts</option></select></div>';
    echo '<div><label>Designation</label><input name="designation" value="'.$gv('designation').'"/></div>';
    echo '</div><div class="grid-3" style="margin-top:12px;">';
    echo '<div><label>Date of Joining</label><input name="doj" type="date" value="'.$gv('date_of_joining').'"/></div>';
    echo '<div><label>Date of Relieving</label><input name="dor" type="date" value="'.$gv('date_of_relieving', $emp['resigned_date']??'').'"/></div>';
    echo '<div><label>Monthly Salary</label><input name="monthly_salary" type="number" id="msal" oninput="calcSalary()" value="'.$gv('monthly_salary').'"/></div>';
    echo '</div></div>';

    // SECTION 3: BANK
    echo '<div class="card elevated"><h3>Section 3: Bank Details</h3><div class="grid-3">';
    echo '<div><label>Bank Name</label><input name="bank_name" value="'.$gv('bank_name').'"/></div>';
    echo '<div><label>Account Number</label><input name="bank_account_number" value="'.$gv('bank_account_number').'"/></div>';
    echo '<div><label>IFSC Code</label><input name="ifsc_code" value="'.$gv('ifsc_code').'"/></div>';
    echo '</div></div>';

    // SECTION 4: REFERENCE
    echo '<div class="card elevated"><h3>Section 4: Reference Details</h3><div class="grid-2">';
    echo '<div><label>Ref Name</label><input name="ref_name" oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, \'\')" value="'.$gv('ref_name').'"/></div>';
    echo '<div><label>Ref Phone</label><input name="ref_phone" maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, \'\')" value="'.$gv('ref_phone').'"/></div>';
    echo '</div><div class="grid-3" style="margin-top:12px;">';
    echo '<div><label>Ref Amount</label><input name="ref_amount" id="ref_amount" type="number" oninput="calcReference()" value="'.$gv('ref_amount').'"/></div>';
    echo '<div><label>Paid Amount</label><input name="paid_amount" id="paid_amount" type="number" oninput="calcReference()" value="'.$gv('paid_amount').'"/></div>';
    echo '<div><label>Balance Amount</label><input name="balance_amount" id="balance_amount" type="number" readonly style="background:var(--gray-100);" value="'.$gv('balance_amount').'"/></div>';
    echo '</div></div>';

    // SECTION 5 & 6 (Summary)
    echo '<div class="card elevated"><h3>Sections 5 & 6: Documents & Identity Numbers</h3>';
    echo '<div class="grid-2">';
    echo '<div><label>Aadhar Number</label><input name="aadhaar_number" value="'.$gv('aadhaar_number').'"/></div>';
    echo '<div><label>PAN Number</label><input name="pan_number" value="'.$gv('pan_number', $emp['tax_pan']??'').'"/></div>';
    echo '</div>';
    echo '<div class="grid-2" style="margin-top:12px;">';
    echo '<div><label>Update Profile Pic</label><input type="file" name="profile_pic"/></div>';
    echo '<div><label>Update Resume</label><input type="file" name="resume_file"/></div>';
    echo '</div></div>';

    echo '<div style="margin-top:32px;display:flex;gap:12px;">';
    echo '<button class="btn" type="submit" style="flex:1;justify-content:center;padding:16px;">💾 Save All Changes</button>';
    echo '<a class="btn secondary" href="admin-employee-details.php?employee_id='.urlencode($employeeId).'">Cancel</a>';
    echo '</div></form>';

    echo '<script>
        function calcSalary() {
             // Basic annual sync if needed visually
        }
        function calcReference() {
            const amount = parseFloat(document.getElementById("ref_amount").value) || 0;
            const paid = parseFloat(document.getElementById("paid_amount").value) || 0;
            document.getElementById("balance_amount").value = amount - paid;
        }
        window.addEventListener("DOMContentLoaded", () => {
             calcReference();
        });
    </script>';
    echo '<style> .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; } .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; } label { font-size: 12px; } </style>';
});
