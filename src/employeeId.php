<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function employee_id_generate_next(string $prefix = 'ZY', int $digits = 4): string
{
    // Example target IDs: ZY0001, ZY0002 ...
    $like = $prefix . '%';
    $stmt = db()->prepare('SELECT employee_id FROM employees WHERE employee_id LIKE ? ORDER BY employee_id DESC LIMIT 1');
    $stmt->execute([$like]);
    $row = $stmt->fetch();

    if (!$row || empty($row['employee_id'])) {
        return $prefix . '520';
    }

    $current = (string) $row['employee_id'];
    $num = substr($current, strlen($prefix));
    $numInt = (int) $num;
    
    // If the latest ID is less than 520, reset to 520
    if ($numInt < 520) {
        return $prefix . '520';
    }
    
    $next = $numInt + 1;
    return $prefix . (string) $next;
}

