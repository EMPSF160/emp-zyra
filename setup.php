<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Setup workflow:
// 1) Create/select MySQL database
// 2) Apply schema from `sql/schema.sql`
// 3) Seed initial MD user exactly once using a one-time token

function setup_pdo_server(): PDO
{
    $dsn = sprintf('mysql:host=%s;charset=%s', DB_HOST, DB_CHARSET);
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function setup_pdo_db(): PDO
{
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function setup_apply_schema(PDO $pdoDb): void
{
    // v3 is required for per-payroll-period salary/attendance and redesigned registration fields.
    $schemaPath = __DIR__ . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . 'schema_v3.sql';
    $sql = file_get_contents($schemaPath);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('Unable to read schema_v3.sql');
    }
    $pdoDb->exec($sql);
}

function setup_meta_get(PDO $pdo, string $key): ?string
{
    $stmt = $pdo->prepare('SELECT meta_value FROM app_meta WHERE meta_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    return $row['meta_value'];
}

function setup_meta_set(PDO $pdo, string $key, ?string $value): void
{
    if ($value === null) {
        $stmt = $pdo->prepare('DELETE FROM app_meta WHERE meta_key = ?');
        $stmt->execute([$key]);
        return;
    }

    $stmt = $pdo->prepare('
        INSERT INTO app_meta(meta_key, meta_value) VALUES(?, ?)
        ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)
    ');
    $stmt->execute([$key, $value]);
}

function html_page(string $title, callable $body): void
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html><head><meta charset="utf-8"/><meta name="viewport" content="width=device-width, initial-scale=1"/>';
    echo "<title>{$safeTitle}</title>";
    echo '<style>body{font-family:Arial,Helvetica,sans-serif;margin:24px;} .container{max-width:900px;margin:0 auto;} .card{border:1px solid #eee;padding:16px;border-radius:8px;margin:12px 0;} .btn{display:inline-block;padding:10px 14px;background:#222;color:#fff;text-decoration:none;border-radius:6px;border:0;cursor:pointer;} .error{color:#b00020;} .muted{color:#666;} input{width:100%;padding:10px;margin:6px 0;}</style>';
    echo '</head><body><div class="container">';
    $body();
    echo '</div></body></html>';
}

$tokenKey = 'setup_token';
$completedKey = 'setup_completed';

try {
    // Ensure DB exists & schema applied before reading app_meta.
    $pdoServer = setup_pdo_server();
    $pdoServer->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdoDb = setup_pdo_db();
    setup_apply_schema($pdoDb);

    // Optional: reset/reseed only the MD credentials (without deleting MD id).
    // Use: setup.php?reset=1
    if (($_GET['reset'] ?? '') === '1') {
        $mdUsername = (string) SEED_MD_USERNAME;
        $mdPasswordHash = password_hash((string) SEED_MD_PASSWORD, PASSWORD_BCRYPT);
        $mdFullName = (string) SEED_MD_FULL_NAME;

        $stmt = $pdoDb->prepare('SELECT id FROM users WHERE role = \'MD\' LIMIT 1');
        $stmt->execute();
        $existing = $stmt->fetch();

        if ($existing && !empty($existing['id'])) {
            $update = $pdoDb->prepare('
                UPDATE users
                SET username = ?, password_hash = ?, full_name = ?
                WHERE id = ?
            ');
            $update->execute([$mdUsername, $mdPasswordHash, $mdFullName, (int) $existing['id']]);
        } else {
            $insert = $pdoDb->prepare('
                INSERT INTO users(role, username, password_hash, full_name)
                VALUES(\'MD\', ?, ?, ?)
            ');
            $insert->execute([$mdUsername, $mdPasswordHash, $mdFullName]);
        }

        // Mark setup completed so schema/init paths are satisfied.
        setup_meta_set($pdoDb, $completedKey, '1');
        setup_meta_set($pdoDb, $tokenKey, null);

        html_page('MD Credentials Reset', function (): void {
            echo '<h1>MD Credentials Reset</h1>';
            echo '<div class="card muted"><p>Use these credentials to log in:</p></div>';
            echo '<div class="card"><p><b>Username:</b> maari<br/><b>Password:</b> maari01</p></div>';
        });
        exit;
    }

    $completed = setup_meta_get($pdoDb, $completedKey);
    if ($completed === '1') {
        html_page('Setup Complete', function (): void {
            echo '<h1>Setup Complete</h1>';
            echo '<div class="card"><p class="muted">The portal has already been set up. You can log in now:</p>';
            echo '<p><a class="btn" href="login-md.php">MD Login</a> <a class="btn" href="login-hr.php">HR Login</a> <a class="btn" href="login-employee.php">Employee Login</a></p>';
            echo '</div>';
        });
        exit;
    }

    $providedToken = $_GET['token'] ?? '';
    $existingToken = setup_meta_get($pdoDb, $tokenKey);

    if (!$providedToken) {
        $token = bin2hex(random_bytes(32));
        setup_meta_set($pdoDb, $tokenKey, $token);

        html_page('Run Setup', function () use ($token): void {
            echo '<h1>Portal Setup</h1>';
            echo '<div class="card">';
            echo '<p>Click the button below to seed the initial MD account. This token is one-time and will be invalidated after setup.</p>';
            echo '<form method="get">';
            echo '<input type="hidden" name="token" value="' . htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"/>';
            echo '<button class="btn" type="submit">Run Setup (One-time)</button>';
            echo '</form>';
            echo '</div>';
            echo '<div class="card muted"><p>Seed MD username: <b>' . htmlspecialchars((string) SEED_MD_USERNAME, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</b></p>';
            echo '<p>Seed MD password: <b>' . htmlspecialchars((string) SEED_MD_PASSWORD, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</b></p>';
            echo '</div>';
        });
        exit;
    }

    if (!$existingToken || !is_string($existingToken) || !hash_equals($existingToken, (string) $providedToken)) {
        html_page('Invalid Token', function (): void {
            echo '<h1 class="error">Invalid or expired setup token.</h1>';
            echo '<div class="card"><a class="btn" href="setup.php">Generate a new token</a></div>';
        });
        exit;
    }

    // Seed MD user if not present
    $mdUsername = (string) SEED_MD_USERNAME;
    $mdPasswordHash = password_hash((string) SEED_MD_PASSWORD, PASSWORD_BCRYPT);
    $mdFullName = (string) SEED_MD_FULL_NAME;

    $stmt = $pdoDb->prepare('SELECT id FROM users WHERE username = ? AND role = \'MD\' LIMIT 1');
    $stmt->execute([$mdUsername]);
    $existing = $stmt->fetch();

    if (!$existing) {
        $stmt2 = $pdoDb->prepare('
            INSERT INTO users(role, username, password_hash, full_name)
            VALUES(\'MD\', ?, ?, ?)
        ');
        $stmt2->execute([$mdUsername, $mdPasswordHash, $mdFullName]);
    }

    setup_meta_set($pdoDb, $completedKey, '1');
    setup_meta_set($pdoDb, $tokenKey, null);

    html_page('Setup Complete', function (): void {
        echo '<h1>Setup Complete</h1>';
        echo '<div class="card muted"><p>You can now log in.</p></div>';
        echo '<div class="card"><p><a class="btn" href="login-md.php">MD Login</a> <a class="btn" href="login-hr.php">HR Login</a> <a class="btn" href="login-employee.php">Employee Login</a></p></div>';
    });
    exit;
} catch (Throwable $e) {
    html_page('Setup Error', function () use ($e): void {
        echo '<h1 class="error">Setup Error</h1>';
        echo '<div class="card error">' . htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>';
    });
    exit;
}

