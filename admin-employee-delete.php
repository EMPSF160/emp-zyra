<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = rbac_require_roles(['MD']);
$employeeId = $_GET['employee_id'] ?? null;

if (!$employeeId) {
    die('Missing employee_id');
}

$pdo = db();
try {
    $pdo->beginTransaction();
    
    // Delete from all tables referencing employee_id
    // Note: If you have foreign keys with ON DELETE CASCADE, some of these might be redundant but better safe.
    $tables = [
        'users', 'payslips', 'employee_attendance_periods', 'payslip_lines',
        'employee_kyc', 'employee_bank_details', 'employee_tax_statutory',
        'employee_education', 'employee_emergency_contact', 'employee_documents',
        'employee_payment_profile'
    ];
    
    foreach ($tables as $t) {
        $pdo->prepare("DELETE FROM $t WHERE employee_id = ?")->execute([$employeeId]);
    }
    
    // Finally delete from employees table
    $pdo->prepare('DELETE FROM employees WHERE employee_id = ?')->execute([$employeeId]);
    
    $pdo->commit();
    header('Location: admin-employee-list.php?success=Employee deleted');
    exit;
    
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die('Error deleting employee: ' . $e->getMessage());
}
