<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = auth_require_login();
$docId = v_required($_GET['doc_id'] ?? null, 'doc_id');

$pdo = db();

try {
    $stmt = $pdo->prepare('
        SELECT
            d.id,
            d.employee_id,
            d.doc_type,
            d.file_path,
            e.created_by_user_id
        FROM employee_documents d
        JOIN employees e ON e.employee_id = d.employee_id
        WHERE d.id = ?
        LIMIT 1
    ');
    $stmt->execute([(int) $docId]);
    $doc = $stmt->fetch();
} catch (Throwable $e) {
    http_response_code(500);
    die('Database error: ' . h($e->getMessage()));
}

if (!$doc) {
    http_response_code(404);
    die('Document not found.');
}

// Permission checks
if ($user['role'] === 'EMPLOYEE') {
    if ((string) $user['employee_id'] !== (string) $doc['employee_id']) {
        http_response_code(403);
        die('Forbidden');
    }
} elseif ($user['role'] === 'HR') {
    if ((int) $doc['created_by_user_id'] !== (int) $user['id']) {
        http_response_code(403);
        die('Forbidden');
    }
} elseif ($user['role'] === 'MD') {
    // Allowed
} else {
    http_response_code(403);
    die('Forbidden');
}

$relativePath = (string) $doc['file_path'];
// Stored as "uploads/docs/{employeeId}/...". Resolve against project root.
$absPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
$realPath = realpath($absPath);

$uploadRootReal = realpath(UPLOAD_DIR);
if (!$realPath || !$uploadRootReal || strpos($realPath, $uploadRootReal) !== 0) {
    http_response_code(404);
    die('File not found.');
}

$ext = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));
$mimeMap = [
    'pdf' => 'application/pdf',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
];
$mime = $mimeMap[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($realPath));
header('Content-Disposition: attachment; filename="' . basename($realPath) . '"');

readfile($realPath);
exit;

