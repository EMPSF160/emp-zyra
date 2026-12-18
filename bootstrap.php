<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Show errors during development; disable in production.
error_reporting(E_ALL);
ini_set('display_errors', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name(APP_SESSION_NAME);
    session_start();
}

require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/auth.php';
require_once __DIR__ . '/src/rbac.php';
require_once __DIR__ . '/src/csrf.php';
require_once __DIR__ . '/src/validation.php';
require_once __DIR__ . '/src/employeeId.php';
require_once __DIR__ . '/src/upload.php';
require_once __DIR__ . '/src/template.php';

