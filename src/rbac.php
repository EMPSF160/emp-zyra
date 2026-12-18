<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function rbac_require_roles(array $allowedRoles): array
{
    $user = auth_require_login();
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        die('Forbidden: insufficient role permissions.');
    }
    return $user;
}

function rbac_is_employee_self(string $requestedEmployeeId): bool
{
    $user = auth_current_user();
    if (!$user || $user['role'] !== 'EMPLOYEE') {
        return false;
    }
    return $user['employee_id'] === $requestedEmployeeId;
}

