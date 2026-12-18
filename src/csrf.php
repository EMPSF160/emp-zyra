<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function csrf_input_name(): string
{
    return 'csrf_token';
}

function csrf_verify(): void
{
    $expected = $_SESSION['csrf_token'] ?? '';
    $provided = $_POST['csrf_token'] ?? '';
    if (!$expected || !is_string($provided) || !hash_equals((string) $expected, (string) $provided)) {
        http_response_code(400);
        die('Invalid CSRF token.');
    }
}

