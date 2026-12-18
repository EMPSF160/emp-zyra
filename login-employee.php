<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_verify();
        $aadhaar  = v_required($_POST['aadhaar']  ?? null, 'aadhaar');
        $password = v_required($_POST['password'] ?? null, 'password');
        if (!auth_login($aadhaar, $password)) {
            throw new RuntimeException('Invalid Aadhaar or Password.');
        }
        $user = auth_current_user();
        if (!$user || $user['role'] !== 'EMPLOYEE') {
            throw new RuntimeException('Access denied.');
        }
        header('Location: dashboard-employee.php');
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

render_page('Employee Login', function () use ($error): void {

    // Close the .container div that render_page opens
    echo '</div>';

    echo '<div class="auth-page">';
    echo '<div class="auth-container">';

    // ── LEFT PANEL ─────────────────────────────────────
    echo '<div class="auth-left animate-fade-up">';
    echo '<img src="logo.png?v=2" alt="Zyra" class="auth-logo"/>';
    echo '<h1>Employee<br/>Self-Service</h1>';
    echo '<p>Access your profile, payslips, KYC documents, bank details, and employment records — all in one secure place.</p>';
    echo '<ul class="auth-features">';
    $items = [
        'View your complete employee profile',
        'Download payslips anytime, anywhere',
        'Check KYC & document upload status',
        'Secure login with Employee ID',
    ];
    foreach ($items as $item) {
        echo '<li><span class="check">✓</span>' . h($item) . '</li>';
    }
    echo '</ul>';
    echo '</div>';

    // ── RIGHT PANEL ────────────────────────────────────
    echo '<div class="auth-right animate-fade-up delay-1">';

    // Role pill
    echo '<div style="display:flex;align-items:center;gap:10px;margin-bottom:24px;">';
    echo '<div style="width:42px;height:42px;background:var(--blue-50);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;border:1px solid var(--blue-100);">👤</div>';
    echo '<div>';
    echo '<h2 style="margin:0;font-size:1.25rem;font-weight:800;color:var(--text);">Employee Login</h2>';
    echo '<p style="margin:2px 0 0;font-size:12px;color:var(--text-muted);">Enter your credentials to continue</p>';
    echo '</div></div>';

    if ($error) {
        echo '<div class="error">⚠️ ' . h($error) . '</div>';
    }

    echo '<form method="post" enctype="application/x-www-form-urlencoded" autocomplete="on">';
    echo '<input type="hidden" name="' . h(csrf_input_name()) . '" value="' . h(csrf_token()) . '"/>';

    echo '<div style="margin-bottom:16px;">';
    echo '<label for="aadhaar">Aadhaar Number (12 Digits)</label>';
    echo '<input id="aadhaar" name="aadhaar" required placeholder="Enter Aadhaar Number" autocomplete="username" style="margin-top:6px;"/>';
    echo '</div>';

    echo '<div style="margin-bottom:24px;">';
    echo '<label for="pan">Password (PAN Number)</label>';
    echo '<input id="pan" name="password" type="password" required placeholder="Enter PAN Number" autocomplete="current-password" style="margin-top:6px;"/>';
    echo '</div>';

    echo '<button class="btn" type="submit" style="width:100%;justify-content:center;padding:13px 22px;font-size:15px;">Sign In →</button>';
    echo '</form>';

    echo '<div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--gray-100);text-align:center;">';
    echo '<p style="font-size:13px;color:var(--text-muted);margin:0;">Don\'t have access? <strong style="color:var(--blue-600);">Contact your HR / MD</strong> for registration credentials.</p>';
    echo '</div>';

    // Other portals
    echo '<div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;justify-content:center;">';
    echo '<a href="login-hr.php" class="btn secondary btn-sm" style="gap:6px;font-size:13px;color:var(--gray-600);">🏢 HR Login</a>';
    echo '<a href="login-md.php" class="btn secondary btn-sm" style="gap:6px;font-size:13px;color:var(--gray-600);">👑 MD Login</a>';
    echo '</div>';

    echo '</div>'; // auth-right
    echo '</div>'; // auth-container
    echo '</div>'; // auth-page

    // Restore empty div so render_page's </div> closes cleanly
    echo '<div style="display:none;">';
});
