<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

render_page('Register Employee', function (): void {
    $user = rbac_require_roles(['MD', 'HR']);

    $error = null;
    $success = null;
    $values = is_array($_POST) ? $_POST : [];
    $old = strtoupper((string) ($values['employment_type'] ?? 'NEW'));
    if (!in_array($old, ['NEW', 'OLD'], true)) {
        $old = 'NEW';
    }

    $fv = function (string $key) use ($values): string {
        return h((string) ($values[$key] ?? ''));
    };

    $fs = function (string $key, string $val) use ($values): string {
        return strtoupper((string) ($values[$key] ?? '')) === strtoupper($val) ? 'selected' : '';
    };

    $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($isPost) {
        try {
            csrf_verify();

            // If any validation fails, we fall back to re-rendering the form below.
            // 1) Personal
            $employmentType = v_required($_POST['employment_type'] ?? null, 'employment_type');
            $employmentType = strtoupper($employmentType);
            if (!in_array($employmentType, ['NEW', 'OLD'], true)) {
                throw new InvalidArgumentException('Invalid employment_type.');
            }

            $fullName = v_letters($_POST['full_name'] ?? null, 'full_name');
            $dob = v_required($_POST['dob'] ?? null, 'dob');
            $gender = v_required($_POST['gender'] ?? null, 'gender');
            $maritalStatus = v_required($_POST['marital_status'] ?? null, 'marital_status');

            // Nationality removed from UI; keep NULL in DB.
            $email = v_email($_POST['email'] ?? null, 'email');
            $phone = v_phone10($_POST['phone'] ?? null, 'phone');
            $alternatePhone = v_phone10($_POST['alternate_phone'] ?? null, 'alternate_phone');

            $permanentAddress = v_required($_POST['permanent_address'] ?? null, 'permanent_address');
            $currentAddress = v_required($_POST['current_address'] ?? null, 'current_address');

            // 2) KYC (Aadhaar + PAN only)
            $aadhaar = v_aadhaar($_POST['aadhaar'] ?? null, 'aadhaar');
            $pan = v_pan($_POST['pan'] ?? null, 'pan');

            // 3) Educational Qualifications (optional SSLC/HSC/UG/PG)
            // Store only register number + certificate number.
            // If a level is entered, both register and certificate numbers are required.
            $educationPairs = [
                'SSLC' => ['education_sslc_register_number', 'education_sslc_certificate_number'],
                'HSC' => ['education_hsc_register_number', 'education_hsc_certificate_number'],
                'UG' => ['education_ug_register_number', 'education_ug_certificate_number'],
                'PG' => ['education_pg_register_number', 'education_pg_certificate_number'],
            ];
            $educationRequiredLevels = ['SSLC' => true, 'HSC' => true, 'UG' => true, 'PG' => false];

            $educationRowsToInsert = [];
            foreach ($educationPairs as $level => [$regKey, $certKey]) {
                $regRaw = v_str($_POST[$regKey] ?? null);
                $certRaw = v_str($_POST[$certKey] ?? null);

                $isRequired = (bool) ($educationRequiredLevels[$level] ?? false);
                if ($regRaw === '' && $certRaw === '') {
                    if ($isRequired) {
                        throw new InvalidArgumentException("{$level} education is required.");
                    }
                    continue; // optional level not present
                }
                if ($regRaw === '' || $certRaw === '') {
                    throw new InvalidArgumentException("For {$level} education, both register number and certificate number are required.");
                }

                // Strict digits-only validation (reject letters/symbols).
                if (!preg_match('/^\d+$/', $regRaw)) {
                    throw new InvalidArgumentException("Invalid digits in: {$regKey}");
                }
                if (!preg_match('/^\d+$/', $certRaw)) {
                    throw new InvalidArgumentException("Invalid digits in: {$certKey}");
                }

                $regDigits = v_digits($regRaw, $regKey, 1, 60);
                $certDigits = v_digits($certRaw, $certKey, 1, 60);
                $educationRowsToInsert[] = [$level, $regDigits, $certDigits];
            }

            // 4) References (store only, not used in payroll calc)
            $referenceName = v_str($_POST['reference_name'] ?? null);
            $referencePhone = v_str($_POST['reference_phone'] ?? null);
            $referencePhoneDigits = $referencePhone !== '' ? v_phone10($referencePhone, 'reference_phone') : '';

            $hasReference = $referenceName !== '' || $referencePhoneDigits !== '';
            $referenceTotal = 0.0;
            $referencePaid = 0.0;
            $referenceBalance = 0.0;

            if ($hasReference) {
                $totalRaw = v_str($_POST['reference_total_amount'] ?? null);
                $paidRaw = v_str($_POST['reference_paid_amount'] ?? null);
                $balRaw = v_str($_POST['reference_balance_amount'] ?? null);
                if ($totalRaw === '' || $paidRaw === '' || $balRaw === '') {
                    throw new InvalidArgumentException('Reference amounts are required when a reference is provided.');
                }
                $referenceTotal = v_decimal_nonneg($totalRaw, 'reference_total_amount');
                $referencePaid = v_decimal_nonneg($paidRaw, 'reference_paid_amount');
                $referenceBalance = v_decimal_nonneg($balRaw, 'reference_balance_amount');
            }

            // 5) Emergency contact
            $emergencyName = v_str($_POST['emergency_name'] ?? null);
            $emergencyRelationship = v_str($_POST['emergency_relationship'] ?? null);
            $emergencyPhone = v_str($_POST['emergency_phone'] ?? null);
            $emergencyPhoneDigits = $emergencyPhone !== '' ? v_phone10($emergencyPhone, 'emergency_phone') : '';

            if ($emergencyName === '' || $emergencyRelationship === '' || $emergencyPhoneDigits === '') {
                throw new InvalidArgumentException('Emergency contact fields are required.');
            }

            // 6) Old employee onboarding: current company details required
            $currentCompanyName = v_str($_POST['current_company_name'] ?? null);
            $currentCompanyStartDate = v_str($_POST['current_company_start_date'] ?? null);
            $currentCompanyLocation = v_str($_POST['current_company_location'] ?? null);
            $currentCompanyRole = v_str($_POST['current_company_role'] ?? null);

            if ($employmentType === 'OLD') {
                v_required($currentCompanyName, 'current_company_name');
                v_required($currentCompanyStartDate, 'current_company_start_date');
                v_required($currentCompanyLocation, 'current_company_location');
                v_required($currentCompanyRole, 'current_company_role');
            } else {
                $currentCompanyName = '';
                $currentCompanyStartDate = '';
                $currentCompanyLocation = '';
                $currentCompanyRole = '';
            }

            $pdo = db();
            $pdo->beginTransaction();

            $employeeId = employee_id_generate_next('YC', 4);

            // Core employee row (nationality removed => store NULL)
            $stmt = $pdo->prepare('
                INSERT INTO employees (
                    employee_id, created_by_user_id, employment_type,
                    full_name, dob, gender, marital_status, nationality,
                    email, phone, alternate_phone,
                    permanent_address, current_address,
                    current_company_name, current_company_start_date, current_company_location, current_company_role
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $employeeId,
                (int) $user['id'],
                $employmentType,
                $fullName,
                $dob,
                $gender,
                $maritalStatus,
                null, // nationality
                $email,
                $phone,
                $alternatePhone,
                $permanentAddress,
                $currentAddress,
                $currentCompanyName !== '' ? $currentCompanyName : null,
                $currentCompanyStartDate !== '' ? $currentCompanyStartDate : null,
                $currentCompanyLocation !== '' ? $currentCompanyLocation : null,
                $currentCompanyRole !== '' ? $currentCompanyRole : null,
            ]);

            // KYC row (Aadhaar + PAN only)
            $stmt = $pdo->prepare('
                INSERT INTO employee_kyc(employee_id, gov_id_type, gov_id_number, pan)
                VALUES (?, ?, ?, ?)
            ');
            $stmt->execute([$employeeId, 'Aadhaar', $aadhaar, $pan]);

            // Education rows (one row per entered level)
            if (!empty($educationRowsToInsert)) {
                $stmt = $pdo->prepare('
                    INSERT INTO employee_education(
                        employee_id,
                        education_level,
                        education_register_number,
                        education_certificate_number
                    ) VALUES (?, ?, ?, ?)
                ');
                foreach ($educationRowsToInsert as [$level, $regDigits, $certDigits]) {
                    $stmt->execute([$employeeId, $level, $regDigits, $certDigits]);
                }
            }

            // Reference row (store only) - optional
            if ($hasReference) {
                $stmt = $pdo->prepare('
                    INSERT INTO employee_references(
                        employee_id,
                        reference_name,
                        reference_phone,
                        total_amount,
                        paid_amount,
                        balance_amount
                    ) VALUES (?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $employeeId,
                    $referenceName !== '' ? $referenceName : null,
                    $referencePhoneDigits !== '' ? $referencePhoneDigits : null,
                    $referenceTotal,
                    $referencePaid,
                    $referenceBalance,
                ]);
            }

            // Emergency contact
            $stmt = $pdo->prepare('
                INSERT INTO employee_emergency_contact(
                    employee_id,
                    emergency_name,
                    emergency_relationship,
                    emergency_phone
                ) VALUES (?, ?, ?, ?)
            ');
            $stmt->execute([$employeeId, $emergencyName, $emergencyRelationship, $emergencyPhoneDigits]);

            $pdo->commit();

            // Upload documents after DB commit (files can remain even if DB fails; same as older implementation).
            $uploads = [];
            $documentMap = [
                // KYC proof files (optional)
                'gov_id_file' => 'gov_id', // Aadhaar file
                'pan_file' => 'pan_card',

                // Photos still supported (not removed in this v3 scope)
                'photo_file' => 'photo',

                // Resume (new)
                'resume_file' => 'resume',
            ];

            foreach ($documentMap as $inputName => $docType) {
                if (!isset($_FILES[$inputName])) {
                    continue;
                }
                $file = $_FILES[$inputName];
                if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
                    continue;
                }
                $path = upload_document($file, $employeeId, $docType);
                $uploads[] = [$docType, $path];
            }

            if (!empty($uploads)) {
                $stmt = $pdo->prepare('
                    INSERT INTO employee_documents(employee_id, doc_type, file_path, uploaded_by_user_id)
                    VALUES (?, ?, ?, ?)
                ');
                $pdo2 = db();
                foreach ($uploads as [$docType, $path]) {
                    $stmt->execute([$employeeId, $docType, $path, (int) $user['id']]);
                }
                $pdo2 = null;
            }

            $success = 'Employee registered successfully. Generated Employee ID: ' . $employeeId;
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }

    echo '<h1>Register Employee (Redesigned)</h1>';
    echo '<p class="muted">MD/HR onboarding: personal + Aadhaar/PAN + education numbers + resume + emergency + reference.</p>';
    echo '<p><a class="btn secondary" href="logout.php">Logout</a></p>';

    if ($error) {
        echo '<div class="error">' . h($error) . '</div>';
    }
    if ($success) {
        echo '<div class="success">' . h($success) . '</div>';
        echo '<p><a class="btn secondary" href="admin-employee-details.php?employee_id=' . urlencode((string) $employeeId) . '">Go to Employee Details</a></p>';
        return;
    }

    // ---- Form ----
    echo '<form method="post" enctype="multipart/form-data">';
    echo '<input type="hidden" name="' . h(csrf_input_name()) . '" value="' . h(csrf_token()) . '"/>';

    echo '<div class="card"><h3>Employment Option</h3>';
    echo '<label>Employment Type</label>';
    echo '<select name="employment_type">';
    echo '<option value="NEW" ' . ($old === 'NEW' ? 'selected' : '') . '>New Employee</option>';
    echo '<option value="OLD" ' . ($old === 'OLD' ? 'selected' : '') . '>Old Employee</option>';
    echo '</select>';
    echo '</div>';

    echo '<div class="card"><h3>1. Personal Information</h3>';
    echo '<label>Full Name (as per official records)</label>';
    echo '<input name="full_name" required value="' . $fv('full_name') . '" />';
    echo '<label>Date of Birth</label>';
    echo '<input name="dob" type="date" required value="' . $fv('dob') . '" />';
    echo '<label>Gender</label>';
    echo '<select name="gender" required>';
    echo '<option value="Male" ' . ($fs('gender', 'Male') ?: '') . '>Male</option>';
    echo '<option value="Female" ' . ($fs('gender', 'Female') ?: '') . '>Female</option>';
    echo '<option value="Other" ' . ($fs('gender', 'Other') ?: '') . '>Other</option>';
    echo '</select>';
    echo '<label>Marital Status</label>';
    echo '<select name="marital_status" required>';
    echo '<option value="Single" ' . ($fs('marital_status', 'Single') ?: '') . '>Single</option>';
    echo '<option value="Married" ' . ($fs('marital_status', 'Married') ?: '') . '>Married</option>';
    echo '</select>';

    echo '<label>Contact Email</label>';
    echo '<input name="email" type="email" required value="' . $fv('email') . '" />';

    echo '<label>Primary Phone Number</label>';
    echo '<div style="display:flex;gap:10px;align-items:center;">';
    echo '<input id="phone" name="phone" required data-validate="phone10" placeholder="8-10 digits" value="' . $fv('phone') . '" style="flex:1;"/>';
    echo '<span id="status_phone" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
    echo '</div>';

    echo '<label>Alternate Phone Number</label>';
    echo '<div style="display:flex;gap:10px;align-items:center;">';
    echo '<input id="alternate_phone" name="alternate_phone" required data-validate="phone10" placeholder="8-10 digits" value="' . $fv('alternate_phone') . '" style="flex:1;"/>';
    echo '<span id="status_alternate_phone" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
    echo '</div>';

    echo '<label>Permanent Address</label>';
    echo '<textarea name="permanent_address" rows="3" required>' . $fv('permanent_address') . '</textarea>';
    echo '<label>Current Address</label>';
    echo '<textarea name="current_address" rows="3" required>' . $fv('current_address') . '</textarea>';
    echo '</div>';

    echo '<div class="card"><h3>2. Identity Proof (KYC)</h3>';
    echo '<label>Aadhaar Number (12 digits)</label>';
    echo '<div style="display:flex;gap:10px;align-items:center;">';
    echo '<input id="aadhaar" name="aadhaar" required data-validate="aadhaar" value="' . $fv('aadhaar') . '" placeholder="12 digits" style="flex:1;"/>';
    echo '<span id="status_aadhaar" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
    echo '</div>';

    echo '<label>Aadhaar File (optional upload)</label>';
    echo '<input type="file" name="gov_id_file" />';

    echo '<label>PAN Number</label>';
    echo '<div style="display:flex;gap:10px;align-items:center;">';
    echo '<input id="pan" name="pan" required data-validate="pan" value="' . $fv('pan') . '" placeholder="ABCDE1234F" style="flex:1;"/>';
    echo '<span id="status_pan" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
    echo '</div>';
    echo '<label>PAN File (optional upload)</label>';
    echo '<input type="file" name="pan_file" />';
    echo '</div>';

    echo '<div class="card"><h3>3. Educational Qualifications (SSLC/HSC/UG/PG)</h3>';
    echo '<p class="muted" style="margin-top:0;">SSLC, HSC and UG are required. PG is optional (leave both PG fields empty to skip).</p>';

    $eduLevels = ['SSLC' => 'sslc', 'HSC' => 'hsc', 'UG' => 'ug', 'PG' => 'pg'];
    $eduRequired = ['sslc' => true, 'hsc' => true, 'ug' => true, 'pg' => false];
    foreach ($eduLevels as $label => $key) {
        echo '<div style="border:1px solid rgba(255,255,255,0.10);border-radius:12px;padding:12px;margin:10px 0;">';
        $reqText = ($eduRequired[$key] ?? false) ? ' (required)' : ' (optional)';
        echo '<h4 style="margin:0 0 10px 0;">' . h($label . $reqText) . '</h4>';

        $regName = 'education_' . $key . '_register_number';
        $certName = 'education_' . $key . '_certificate_number';

        echo '<label>' . h($label) . ' Register Number' . (($eduRequired[$key] ?? false) ? '' : ' (optional)') . '</label>';
        echo '<div style="display:flex;gap:10px;align-items:center;">';
        echo '<input id="' . h($regName) . '" name="' . h($regName) . '" data-validate="digits" value="' . $fv($regName) . '" placeholder="Digits only" style="flex:1;"/>';
        echo '<span id="status_' . h($regName) . '" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
        echo '</div>';

        echo '<label>' . h($label) . ' Certificate Number' . (($eduRequired[$key] ?? false) ? '' : ' (optional)') . '</label>';
        echo '<div style="display:flex;gap:10px;align-items:center;">';
        echo '<input id="' . h($certName) . '" name="' . h($certName) . '" data-validate="digits" value="' . $fv($certName) . '" placeholder="Digits only" style="flex:1;"/>';
        echo '<span id="status_' . h($certName) . '" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
        echo '</div>';

        echo '</div>';
    }
    echo '</div>';

    echo '<div class="card"><h3>4. Resume</h3>';
    echo '<label>Resume File (optional upload)</label>';
    echo '<input type="file" name="resume_file" />';
    echo '</div>';

    echo '<div class="card"><h3>5. Emergency Contact</h3>';
    echo '<label>Emergency Contact Name</label>';
    echo '<input name="emergency_name" required value="' . $fv('emergency_name') . '" />';
    echo '<label>Relationship</label>';
    echo '<input name="emergency_relationship" required value="' . $fv('emergency_relationship') . '" />';
    echo '<label>Emergency Phone</label>';
    echo '<div style="display:flex;gap:10px;align-items:center;">';
    echo '<input id="emergency_phone" name="emergency_phone" required data-validate="phone10" value="' . $fv('emergency_phone') . '" placeholder="Phone (digits)" style="flex:1;"/>';
    echo '<span id="status_emergency_phone" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
    echo '</div>';
    echo '</div>';

    echo '<div class="card"><h3>6. Reference (stored only)</h3>';
    echo '<p class="muted" style="margin-top:0;">This reference data is saved, but not shown and not used for payroll calculations.</p>';
    echo '<label>Reference Name (optional)</label>';
    echo '<input name="reference_name" value="' . $fv('reference_name') . '" />';
    echo '<label>Reference Contact Phone (optional)</label>';
    echo '<div style="display:flex;gap:10px;align-items:center;">';
    echo '<input id="reference_phone" name="reference_phone" data-validate="phone10" value="' . $fv('reference_phone') . '" placeholder="Phone (digits)" style="flex:1;"/>';
    echo '<span id="status_reference_phone" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
    echo '</div>';
    echo '<hr/>';
    echo '<label>Total Amount</label>';
    echo '<div style="display:flex;gap:10px;align-items:center;">';
    echo '<input id="reference_total_amount" name="reference_total_amount" type="number" step="0.01" min="0" value="' . $fv('reference_total_amount') . '" style="flex:1;" />';
    echo '<span id="status_reference_total_amount" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
    echo '</div>';
    echo '<label>Paid Amount</label>';
    echo '<div style="display:flex;gap:10px;align-items:center;">';
    echo '<input id="reference_paid_amount" name="reference_paid_amount" type="number" step="0.01" min="0" value="' . $fv('reference_paid_amount') . '" style="flex:1;" />';
    echo '<span id="status_reference_paid_amount" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
    echo '</div>';
    echo '<label>Balance Amount</label>';
    echo '<div style="display:flex;gap:10px;align-items:center;">';
    echo '<input id="reference_balance_amount" name="reference_balance_amount" type="number" step="0.01" min="0" value="' . $fv('reference_balance_amount') . '" style="flex:1;" />';
    echo '<span id="status_reference_balance_amount" class="field-status" aria-live="polite" style="min-width:24px;display:inline-block;"></span>';
    echo '</div>';
    echo '</div>';

    // Optional photo upload (not explicitly removed in v3 scope)
    echo '<div class="card"><h3>7. Photographs</h3>';
    echo '<label>Photo Upload (optional)</label>';
    echo '<input type="file" name="photo_file" />';
    echo '</div>';

    // Old employee company details
    echo '<div class="card"><h3>Old Employee: New Company Details (required when OLD)</h3>';
    echo '<label>Current Company Name</label>';
    echo '<input name="current_company_name" value="' . $fv('current_company_name') . '" />';
    echo '<label>Current Company Start Date</label>';
    echo '<input name="current_company_start_date" type="date" value="' . $fv('current_company_start_date') . '" />';
    echo '<label>Current Location</label>';
    echo '<input name="current_company_location" value="' . $fv('current_company_location') . '" />';
    echo '<label>Current Role/Designation</label>';
    echo '<input name="current_company_role" value="' . $fv('current_company_role') . '" />';
    echo '</div>';

    echo '<button class="btn" type="submit">Register</button>';
    echo '</form>';

    // ---- Tick/Cross validation ----
    echo '<style>
        .field-status.ok{color:var(--success);font-weight:800;}
        .field-status.bad{color:var(--danger);font-weight:800;}
        .field-status{font-size:16px;line-height:1;}
        .is-valid{outline:1px solid var(--success);}
        .is-invalid{outline:1px solid var(--danger);}
    </style>';

    echo '<script>
    (function(){
        function setStatus(spanId, ok){
            var el = document.getElementById(spanId);
            if(!el) return;
            if(ok === true){
                el.textContent = "✓";
                el.className = "field-status ok";
            }else if(ok === false){
                el.textContent = "✗";
                el.className = "field-status bad";
            }else{
                el.textContent = "";
                el.className = "field-status";
            }
        }
        function onlyDigits(str){
            return (str || "").replace(/[^0-9]/g, "");
        }
        function validatePhone10(v){
            v = onlyDigits(v);
            return /^\\d{8,10}$/.test(v);
        }
        function validateAadhaar(v){
            v = onlyDigits(v);
            return /^\\d{12}$/.test(v);
        }
        function validatePan(v){
            v = (v||"").toUpperCase().trim();
            return /^[A-Z]{5}[0-9]{4}[A-Z]{1}$/.test(v);
        }
        function validateDigits1to60(v){
            v = onlyDigits(v);
            return /^\\d{1,60}$/.test(v);
        }
        function validateNonNegDecimal(v){
            var s = (v||"").toString().trim();
            if(s === "") return false;
            return /^\\d+(\\.\\d{1,2})?$/.test(s) && parseFloat(s) >= 0;
        }
        function validateOptionalNonNegDecimal(v){
            var s = (v||"").toString().trim();
            if(s === "") return null;
            return validateNonNegDecimal(s);
        }
        function validateOptionalPhone(v){
            var s = onlyDigits(v);
            if(s === "") return true; // optional
            return /^\\d{8,10}$/.test(s);
        }

        function markFieldValidity(el){
            if(!el) return;
            var isRequired = !!el.required;
            var raw = (el.value || "").toString();
            var hasValue = raw.trim() !== "";
            var ok = el.checkValidity();
            if(isRequired && !hasValue){
                ok = false;
            }
            el.classList.remove("is-valid");
            el.classList.remove("is-invalid");
            if(ok){
                el.classList.add("is-valid");
            }else{
                el.classList.add("is-invalid");
            }
        }
        function bindGenericRealtimeValidation(){
            var form = document.querySelector("form");
            if(!form) return;
            var fields = form.querySelectorAll("input, select, textarea");
            fields.forEach(function(el){
                ["input","change","blur"].forEach(function(evt){
                    el.addEventListener(evt, function(){ markFieldValidity(el); });
                });
                markFieldValidity(el);
            });
        }
        function bind(){
            var phone = document.getElementById("phone");
            if(phone){
                phone.addEventListener("input", function(){
                    this.value = onlyDigits(this.value).slice(0,10);
                    setStatus("status_phone", validatePhone10(this.value));
                });
                phone.addEventListener("blur", function(){
                    setStatus("status_phone", validatePhone10(this.value));
                });
            }
            var alt = document.getElementById("alternate_phone");
            if(alt){
                alt.addEventListener("input", function(){
                    this.value = onlyDigits(this.value).slice(0,10);
                    setStatus("status_alternate_phone", validatePhone10(this.value));
                });
                alt.addEventListener("blur", function(){
                    setStatus("status_alternate_phone", validatePhone10(this.value));
                });
            }
            var aadhaar = document.getElementById("aadhaar");
            if(aadhaar){
                aadhaar.addEventListener("input", function(){
                    this.value = onlyDigits(this.value).slice(0,12);
                    setStatus("status_aadhaar", validateAadhaar(this.value));
                });
                aadhaar.addEventListener("blur", function(){
                    setStatus("status_aadhaar", validateAadhaar(this.value));
                });
            }
            var pan = document.getElementById("pan");
            if(pan){
                pan.addEventListener("input", function(){
                    this.value = (this.value||"").toUpperCase().replace(/\\s+/g,"").slice(0,10);
                    setStatus("status_pan", validatePan(this.value));
                });
                pan.addEventListener("blur", function(){
                    setStatus("status_pan", validatePan(this.value));
                });
            }
            function bindEducationLevel(key, required){
                var regId = "education_" + key + "_register_number";
                var certId = "education_" + key + "_certificate_number";
                var regEl = document.getElementById(regId);
                var certEl = document.getElementById(certId);
                if(!regEl || !certEl) return;

                var regSpanId = "status_" + regId;
                var certSpanId = "status_" + certId;

                function sync(){
                    var rawR = (regEl.value || "");
                    var rawC = (certEl.value || "");
                    var trimmedR = rawR.trim();
                    var trimmedC = rawC.trim();

                    var digitsR = onlyDigits(trimmedR);
                    var digitsC = onlyDigits(trimmedC);

                    regEl.value = digitsR;
                    certEl.value = digitsC;

                    var r = digitsR;
                    var c = digitsC;
                    var nonDigitR = trimmedR !== digitsR;
                    var nonDigitC = trimmedC !== digitsC;

                    // If both empty => level skipped => OK
                    if((r||"") === "" && (c||"") === ""){
                        var okEmpty = !(nonDigitR || nonDigitC) && !required;
                        setStatus(regSpanId, okEmpty);
                        setStatus(certSpanId, okEmpty);
                        return;
                    }

                    // If only one present => not OK (pair required)
                    if((r||"") === "" || (c||"") === ""){
                        setStatus(regSpanId, false);
                        setStatus(certSpanId, false);
                        return;
                    }

                    var ok = validateDigits1to60(r) && validateDigits1to60(c) && !(nonDigitR || nonDigitC);
                    setStatus(regSpanId, ok);
                    setStatus(certSpanId, ok);
                }

                regEl.addEventListener("input", sync);
                regEl.addEventListener("blur", sync);
                certEl.addEventListener("input", sync);
                certEl.addEventListener("blur", sync);
                sync();
            }

            bindEducationLevel("sslc", true);
            bindEducationLevel("hsc", true);
            bindEducationLevel("ug", true);
            bindEducationLevel("pg", false);
            var refPhone = document.getElementById("reference_phone");
            if(refPhone){
                refPhone.addEventListener("input", function(){
                    this.value = onlyDigits(this.value).slice(0,10);
                    setStatus("status_reference_phone", validateOptionalPhone(this.value));
                });
                refPhone.addEventListener("blur", function(){
                    setStatus("status_reference_phone", validateOptionalPhone(this.value));
                });
            }
            var emerPhone = document.getElementById("emergency_phone");
            if(emerPhone){
                emerPhone.addEventListener("input", function(){
                    this.value = onlyDigits(this.value).slice(0,10);
                    setStatus("status_emergency_phone", validatePhone10(this.value));
                });
                emerPhone.addEventListener("blur", function(){
                    setStatus("status_emergency_phone", validatePhone10(this.value));
                });
            }
            var refTotal = document.getElementById("reference_total_amount");
            if(refTotal){
                refTotal.addEventListener("input", function(){
                    // Keep digits + at most one dot + up to 2 decimals.
                    var raw = (this.value||"").toString();
                    raw = raw.replace(/[^0-9.]/g, "");
                    var parts = raw.split(".");
                    if(parts.length > 2) raw = parts[0] + "." + parts.slice(1).join("");
                    if(raw.indexOf(".") !== -1){
                        raw = raw.replace(/^(\\d+)\\.(\\d{0,2}).*$/, "$1.$2");
                    }
                    this.value = raw;
                    setStatus("status_reference_total_amount", validateOptionalNonNegDecimal(this.value));
                });
                refTotal.addEventListener("blur", function(){
                    setStatus("status_reference_total_amount", validateOptionalNonNegDecimal(this.value));
                });
            }
            var refPaid = document.getElementById("reference_paid_amount");
            if(refPaid){
                refPaid.addEventListener("input", function(){
                    var raw = (this.value||"").toString();
                    raw = raw.replace(/[^0-9.]/g, "");
                    var parts = raw.split(".");
                    if(parts.length > 2) raw = parts[0] + "." + parts.slice(1).join("");
                    if(raw.indexOf(".") !== -1){
                        raw = raw.replace(/^(\\d+)\\.(\\d{0,2}).*$/, "$1.$2");
                    }
                    this.value = raw;
                    setStatus("status_reference_paid_amount", validateOptionalNonNegDecimal(this.value));
                });
                refPaid.addEventListener("blur", function(){
                    setStatus("status_reference_paid_amount", validateOptionalNonNegDecimal(this.value));
                });
            }
            var refBal = document.getElementById("reference_balance_amount");
            if(refBal){
                refBal.addEventListener("input", function(){
                    var raw = (this.value||"").toString();
                    raw = raw.replace(/[^0-9.]/g, "");
                    var parts = raw.split(".");
                    if(parts.length > 2) raw = parts[0] + "." + parts.slice(1).join("");
                    if(raw.indexOf(".") !== -1){
                        raw = raw.replace(/^(\\d+)\\.(\\d{0,2}).*$/, "$1.$2");
                    }
                    this.value = raw;
                    setStatus("status_reference_balance_amount", validateOptionalNonNegDecimal(this.value));
                });
                refBal.addEventListener("blur", function(){
                    setStatus("status_reference_balance_amount", validateOptionalNonNegDecimal(this.value));
                });
            }
            bindGenericRealtimeValidation();
        }
        document.addEventListener("DOMContentLoaded", bind);
    })();
    </script>';
});

