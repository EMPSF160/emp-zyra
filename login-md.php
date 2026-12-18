<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_verify();
        $username = v_required($_POST['username'] ?? null, 'username');
        $password = v_required($_POST['password'] ?? null, 'password');
        if (!auth_login($username, $password)) {
            throw new RuntimeException('Invalid credentials. Please try again.');
        }
        $user = auth_current_user();
        if (!$user || $user['role'] !== 'MD') {
            throw new RuntimeException('Access denied. This portal is for MD users only.');
        }
        header('Location: admin-employee-list.php');
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

render_page('MD Login', function () use ($error): void {

    echo '</div>';

    echo '<div class="auth-page">';
    echo '<div class="auth-container">';

    // ── LEFT ──────────────────────────────────────────
    echo '<div class="auth-left animate-fade-up">';
    echo '<img src="logo.png?v=2" alt="Zyra" class="auth-logo"/>';
    echo '<h1>MD Administrator<br/>Portal</h1>';
    echo '<p>Full platform access — manage HR accounts, oversee all employee records, run company-wide payroll, and access comprehensive reports.</p>';
    echo '<ul class="auth-features">';
    $items = [
        'Register HR managers & employees',
        'View all employee records company-wide',
        'Run payroll and approve payslips',
        'Full administrative control',
    ];
    foreach ($items as $item) {
        echo '<li><span class="check">✓</span>' . h($item) . '</li>';
    }
    echo '</ul>';
    echo '</div>';

    // ── RIGHT ─────────────────────────────────────────
    echo '<div class="auth-right animate-fade-up delay-1">';

    echo '<div style="display:flex;align-items:center;gap:10px;margin-bottom:24px;">';
    echo '<div style="width:42px;height:42px;background:var(--blue-50);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;border:1px solid var(--blue-100);">👑</div>';
    echo '<div>';
    echo '<h2 style="margin:0;font-size:1.25rem;font-weight:800;">MD Login</h2>';
    echo '<p style="margin:2px 0 0;font-size:12px;color:var(--text-muted);">Managing Director — Full Access</p>';
    echo '</div></div>';

    if ($error) {
        echo '<div class="error">⚠️ ' . h($error) . '</div>';
    }

    echo '<form method="post" autocomplete="on">';
    echo '<input type="hidden" name="' . h(csrf_input_name()) . '" value="' . h(csrf_token()) . '"/>';

    echo '<div style="margin-bottom:16px;">';
    echo '<label for="md_username">MD Username</label>';
    echo '<input id="md_username" name="username" required placeholder="e.g. maari" autocomplete="username" style="margin-top:6px;"/>';
    echo '</div>';

    echo '<div style="margin-bottom:24px;">';
    echo '<label for="md_password">Password</label>';
    echo '<input id="md_password" name="password" type="password" required placeholder="Enter your password" autocomplete="current-password" style="margin-top:6px;"/>';
    echo '</div>';

    echo '<button class="btn" type="submit" style="width:100%;justify-content:center;padding:13px 22px;font-size:15px;">Sign In →</button>';
    echo '</form>';

    echo '<div style="margin-top:20px;background:var(--blue-50);border:1px solid var(--blue-100);border-radius:10px;padding:14px 16px;">';
    echo '<p style="margin:0 0 6px;font-size:12px;font-weight:700;color:var(--blue-700);text-transform:uppercase;letter-spacing:.5px;">Access Note</p>';
    echo '<p style="margin:0;font-size:13px;color:var(--text);">This portal requires MD credentials. If you are an HR manager or Employee, please use the links below.</p>';
    echo '</div>';

    echo '<div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;justify-content:center;">';
    echo '<a href="login-employee.php" class="btn secondary btn-sm" style="font-size:13px;color:var(--gray-600);">👤 Employee Login</a>';
    echo '<a href="login-hr.php" class="btn secondary btn-sm" style="font-size:13px;color:var(--gray-600);">🏢 HR Login</a>';
    echo '</div>';

    echo '</div>';
    echo '</div>';
    echo '</div>';

    echo '<div style="display:none;">';
});
