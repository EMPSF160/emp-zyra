<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function auth_current_user(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    $stmt = db()->prepare('SELECT id, role, username, full_name, employee_id FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function auth_require_login(): array
{
    $user = auth_current_user();
    if (!$user) { http_response_code(401); die('Unauthorized: please login.'); }
    return $user;
}

/**
 * Login for MD and HR — plain text password comparison.
 */
function auth_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT id, role, username, full_name, password_plain, employee_id FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user) return false;

    // Plain text comparison
    if ($password !== (string)$user['password_plain']) return false;

    $_SESSION['user_id'] = (int)$user['id'];
    return true;
}

/**
 * Login for EMPLOYEE — uses employee_id + plain text password.
 */
function auth_login_by_employee_id(string $employeeId, string $password): bool
{
    $stmt = db()->prepare("SELECT id, role, username, full_name, password_plain, employee_id FROM users WHERE employee_id = ? AND role = 'EMPLOYEE' LIMIT 1");
    $stmt->execute([$employeeId]);
    $user = $stmt->fetch();
    if (!$user) return false;

    if ($password !== (string)$user['password_plain']) return false;

    $_SESSION['user_id'] = (int)$user['id'];
    return true;
}

function auth_logout(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}
