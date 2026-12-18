<?php
declare(strict_types=1);

function v_str(?string $value): string
{
    return trim((string) $value);
}

function v_required(?string $value, string $fieldName): string
{
    $v = v_str($value);
    if ($v === '') {
        throw new InvalidArgumentException("Missing required field: {$fieldName}");
    }
    return $v;
}

function v_email(?string $value, string $fieldName): string
{
    $v = v_str($value);
    if ($v === '' || !filter_var($v, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException("Invalid email for: {$fieldName}");
    }
    return $v;
}

function v_password(?string $value, string $fieldName): string
{
    $v = (string) $value;
    if (strlen($v) < PASSWORD_MIN_LENGTH) {
        throw new InvalidArgumentException("Password too short for: {$fieldName}");
    }
    return $v;
}

function v_digits(?string $value, string $fieldName, int $minLen, ?int $maxLen = null): string
{
    $v = preg_replace('/\D+/', '', (string) $value);
    if ($v === '') {
        throw new InvalidArgumentException("Missing numeric value for: {$fieldName}");
    }
    $len = strlen($v);
    if ($len < $minLen) {
        throw new InvalidArgumentException("Value too short for: {$fieldName}");
    }
    if ($maxLen !== null && $len > $maxLen) {
        throw new InvalidArgumentException("Value too long for: {$fieldName}");
    }
    return $v;
}

function v_phone10(?string $value, string $fieldName): string
{
    // As requested: accept numbers only, up to 10 digits.
    return v_digits($value, $fieldName, 8, 10);
}

function v_pan(?string $value, string $fieldName): string
{
    $v = strtoupper(trim((string) $value));
    if ($v === '') {
        throw new InvalidArgumentException("Missing PAN for: {$fieldName}");
    }
    if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $v)) {
        throw new InvalidArgumentException("Invalid PAN format for: {$fieldName}");
    }
    return $v;
}

function v_aadhaar(?string $value, string $fieldName): string
{
    // Aadhaar: 12 digits
    return v_digits($value, $fieldName, 12, 12);
}

function v_ifsc(?string $value, string $fieldName): string
{
    $v = strtoupper(trim((string) $value));
    if ($v === '') {
        throw new InvalidArgumentException("Missing IFSC for: {$fieldName}");
    }
    // IFSC: 4 letters + 0 + 6 alphanumeric
    if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $v)) {
        throw new InvalidArgumentException("Invalid IFSC format for: {$fieldName}");
    }
    return $v;
}

function v_letters(?string $value, string $fieldName): string
{
    $v = trim((string) $value);
    if ($v === '') {
        throw new InvalidArgumentException("Missing value for: {$fieldName}");
    }
    // Allow letters + spaces + dot + hyphen (for Indian names).
    if (!preg_match('/^[A-Za-z][A-Za-z\\s\\.\\-]*$/', $v)) {
        throw new InvalidArgumentException("Invalid characters in: {$fieldName}");
    }
    return $v;
}

function v_passport(?string $value, string $fieldName): string
{
    $v = strtoupper(trim((string) $value));
    if ($v === '') {
        throw new InvalidArgumentException("Missing passport for: {$fieldName}");
    }
    if (!preg_match('/^[A-Z0-9]{5,9}$/', $v)) {
        throw new InvalidArgumentException("Invalid passport format for: {$fieldName}");
    }
    return $v;
}

function v_voter_id(?string $value, string $fieldName): string
{
    $v = strtoupper(trim((string) $value));
    if ($v === '') {
        throw new InvalidArgumentException("Missing voter id for: {$fieldName}");
    }
    if (!preg_match('/^[A-Z0-9]{10}$/', $v)) {
        throw new InvalidArgumentException("Invalid voter id format for: {$fieldName}");
    }
    return $v;
}

function v_driving_license(?string $value, string $fieldName): string
{
    $v = strtoupper(trim((string) $value));
    if ($v === '') {
        throw new InvalidArgumentException("Missing driving license for: {$fieldName}");
    }
    if (!preg_match('/^[A-Z0-9]{9,16}$/', $v)) {
        throw new InvalidArgumentException("Invalid driving license format for: {$fieldName}");
    }
    return $v;
}

function v_bank_account_digits(?string $value, string $fieldName, int $minLen = 6, int $maxLen = 20): string
{
    return v_digits($value, $fieldName, $minLen, $maxLen);
}

function v_decimal_nonneg(?string $value, string $fieldName): float
{
    $v = (string) $value;
    if (trim($v) === '') {
        return 0.0;
    }
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $v)) {
        throw new InvalidArgumentException("Invalid decimal number for: {$fieldName}");
    }
    return (float) $v;
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

