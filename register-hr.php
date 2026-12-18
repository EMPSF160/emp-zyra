<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

render_page('Register HR', function (): void {
    $user = rbac_require_roles(['MD']);
    $pdo  = db();

    $error   = null;
    $success = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            csrf_verify();

            $fullName  = v_required($_POST['full_name']  ?? null, 'full_name');
            $username  = v_required($_POST['username']   ?? null, 'username');
            $password  = v_required($_POST['password']   ?? null, 'password');
            $phone     = v_str($_POST['phone'] ?? null);
            $email     = v_str($_POST['email'] ?? null);

            // Check username unique
            $chk = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $chk->execute([$username]);
            if ($chk->fetch()) {
                throw new RuntimeException('Username "' . $username . '" is already taken. Choose another.');
            }

            $stmt = $pdo->prepare('INSERT INTO users(role, username, password_plain, full_name, created_by) VALUES(\'HR\', ?, ?, ?, ?)');
            $stmt->execute([$username, $password, $fullName, (int)$user['id']]);

            $success = 'HR account created successfully! Username: ' . $username;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }

    // List existing HRs
    $hrList = [];
    try {
        $stmt = $pdo->prepare("SELECT id, full_name, username, created_at FROM users WHERE role = 'HR' ORDER BY created_at DESC");
        $stmt->execute();
        $hrList = $stmt->fetchAll();
    } catch (Throwable $e) { /* ignore */ }

    // ── PAGE HEADER ────────────────────────────────────────────────────────
    echo '<div class="breadcrumb"><a href="admin-employee-list.php">← Dashboard</a><span class="breadcrumb-sep">/</span><span>Register HR</span></div>';
    echo '<div class="page-header">';
    echo '<div><div class="section-label">MD Panel</div><h1>Register HR Account</h1>';
    echo '<p class="page-subtitle">Create login credentials for a new HR manager</p></div>';
    echo '<a class="btn secondary" href="admin-employee-list.php">← Back</a>';
    echo '</div>';

    if ($error)   echo '<div class="error">⚠️ ' . h($error) . '</div>';
    if ($success) echo '<div class="success">✅ ' . h($success) . '</div>';

    echo '<div class="grid-2">';

    // Form
    echo '<div class="card elevated animate-fade-up">';
    echo '<h3>🏢 New HR Account</h3>';
    echo '<form method="post">';
    echo '<input type="hidden" name="' . h(csrf_input_name()) . '" value="' . h(csrf_token()) . '"/>';

    echo '<div style="margin-bottom:14px;"><label for="hr_full_name">Full Name *</label>';
    echo '<input id="hr_full_name" name="full_name" required placeholder="e.g. Priya Sharma" style="margin-top:6px;"/></div>';

    echo '<div style="margin-bottom:14px;"><label for="hr_username">Username *</label>';
    echo '<input id="hr_username" name="username" required placeholder="e.g. hr_priya" style="margin-top:6px;" autocomplete="off"/></div>';

    echo '<div style="margin-bottom:24px;"><label for="hr_password">Password *</label>';
    echo '<input id="hr_password" name="password" type="text" required placeholder="Set a password" style="margin-top:6px;" autocomplete="off"/></div>';

    echo '<div class="info-box" style="margin-bottom:20px;">Password is stored as plain text. Share credentials securely with the HR manager.</div>';

    echo '<button class="btn" type="submit" style="width:100%;justify-content:center;padding:13px;">Create HR Account →</button>';
    echo '</form></div>';

    // Existing HR list
    echo '<div>';
    echo '<div class="card animate-fade-up delay-1">';
    echo '<h3>👥 Existing HR Accounts (' . count($hrList) . ')</h3>';
    if (!$hrList) {
        echo '<p class="muted">No HR accounts created yet.</p>';
    } else {
        echo '<div class="table-wrapper"><table><thead><tr><th>Name</th><th>Username</th><th>Created</th></tr></thead><tbody>';
        foreach ($hrList as $hr) {
            echo '<tr>';
            echo '<td style="font-weight:600;">'.h((string)($hr['full_name']??'')).'</td>';
            echo '<td><code style="background:var(--blue-50);color:var(--blue-700);padding:2px 8px;border-radius:4px;">'.h((string)($hr['username']??'')).'</code></td>';
            echo '<td style="color:var(--text-muted);font-size:13px;">'.h((string)($hr['created_at']??'')).'</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</div></div>';
    echo '</div>'; // grid-2
});
