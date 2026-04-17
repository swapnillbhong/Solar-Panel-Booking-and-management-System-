<?php
// =============================================
// Database Configuration & App Settings
// =============================================

// ── For InfinityFree hosting, replace these 4 values ──────────────────────
// DB_HOST  → from VistaPanel > MySQL Databases (e.g. sql200.infinityfree.com)
// DB_NAME  → your database name  (e.g. epiz_12345678_solar)
// DB_USER  → your database user  (e.g. epiz_12345678)
// DB_PASS  → password you set in VistaPanel
// APP_URL  → '' (empty) if files are in public_html root,
//            OR '/SolarPHP' if in a public_html/SolarPHP subfolder
// ──────────────────────────────────────────────────────────────────────────
define('DB_HOST', 'sql207.infinityfree.com');
define('DB_NAME', 'if0_41265632_solarteach');
define('DB_USER', 'if0_41265632');
define('DB_PASS', 'av5wLkjjo2bLl');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'SolarTech Solutions');
define('APP_URL', '');
define('APP_VERSION', '1.0.0');

define('UPLOAD_PATH', __DIR__ . '/../assets/images/uploads/');
define('UPLOAD_URL', APP_URL . '/assets/images/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection using PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Show friendly error
    die('
    <!DOCTYPE html>
    <html>
    <head><title>Connection Error</title>
    <style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f8fafc;margin:0}
    .box{background:#fff;padding:40px;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,.1);text-align:center;max-width:500px}
    h2{color:#ef4444;margin-bottom:16px} p{color:#6b7280;margin-bottom:8px} code{background:#f3f4f6;padding:4px 8px;border-radius:4px;font-size:13px}
    .btn{display:inline-block;margin-top:20px;padding:10px 24px;background:#f59e0b;color:#fff;border-radius:8px;text-decoration:none}
    </style></head>
    <body><div class="box">
    <h2>&#9889; Database Connection Failed</h2>
    <p>Could not connect to MySQL. Please check:</p>
    <p><code>Host:</code> ' . DB_HOST . '</p>
    <p><code>Database:</code> ' . DB_NAME . '</p>
    <p><code>User:</code> ' . DB_USER . '</p>
    <p style="color:#ef4444;font-size:13px;margin-top:16px">' . $e->getMessage() . '</p>
    <a class="btn" href="' . APP_URL . '/install.php">Run Installer</a>
    </div></body></html>
    ');
}
