<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function upload_document(array $file, string $employeeId, string $docType, string $employeeName = ''): string
{
    if (!isset($file['error']) || !is_int($file['error'])) {
        throw new InvalidArgumentException('Invalid upload payload.');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Possible file upload attack detected.');
    }

    if ((int) $file['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('File is too large.');
    }

    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $baseName = pathinfo((string) $file['name'], PATHINFO_FILENAME);
    $safeBaseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $baseName) ?: 'file';

    // Sanitize employee name for folder
    $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '', $employeeName);
    $folderName = $employeeId . ($safeName ? '-' . $safeName : '');

    // Basic extension allowlist. (You can tighten this per docType later.)
    $allowed = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Unsupported file type.');
    }

    $dir = rtrim(UPLOAD_DIR, DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR . 'docs'
        . DIRECTORY_SEPARATOR . $folderName
        . DIRECTORY_SEPARATOR . $docType;

    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Failed to create upload directory.');
    }

    $timestamp = date('Ymd_His');
    $filename = $timestamp . '_' . $safeBaseName . '.' . $ext;
    $destPath = $dir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file((string) $file['tmp_name'], $destPath)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }

    // Return relative path for DB storage.
    $relative = 'uploads/docs/' . $folderName . '/' . $docType . '/' . $filename;
    return str_replace('\\', '/', $relative);
}

