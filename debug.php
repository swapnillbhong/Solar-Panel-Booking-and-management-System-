<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Step 1: PHP Working</h2>";
echo "<p style='color:green'>✓ PHP is working. Version: " . phpversion() . "</p>";

echo "<h2>Step 2: DB Connection</h2>";
define('DB_HOST', 'sql207.infinityfree.com');
define('DB_NAME', 'if0_41265632_solarteach');
define('DB_USER', 'if0_41265632');
define('DB_PASS', 'av5wLkjjo2bLl');

try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "<p style='color:green'>✓ DB connected to " . DB_HOST . "</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✕ DB FAILED: " . $e->getMessage() . "</p>";
    die();
}

echo "<h2>Step 3: Users in DB</h2>";
$rows = $pdo->query("SELECT id, name, email, role, status FROM users")->fetchAll(PDO::FETCH_ASSOC);
if (empty($rows)) {
    echo "<p style='color:red'>✕ NO USERS FOUND — inserting now...</p>";

    $users = [
        ['Admin User',   'admin@solar.com',    'admin123',    'admin'],
        ['Rahul Sharma', 'customer@solar.com', 'customer123', 'customer'],
        ['Priya Patel',  'priya@solar.com',    'customer123', 'customer'],
        ['Arjun Kumar',  'tech@solar.com',     'tech123',     'technician'],
        ['Sunita Rao',   'sunita@solar.com',   'tech123',     'technician'],
    ];
    foreach ($users as [$name, $email, $pass, $role]) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (name,email,password,role,phone,status,email_verified) VALUES (?,?,?,?,'9800000001','active',1)")
            ->execute([$name, $email, $hash, $role]);
        echo "<p style='color:green'>✓ Inserted: $email</p>";
    }
} else {
    foreach ($rows as $r) {
        echo "<p>ID:{$r['id']} | {$r['email']} | {$r['role']} | status:{$r['status']}</p>";
    }
}

echo "<h2>Step 4: Password Verify Test</h2>";
$row = $pdo->query("SELECT password FROM users WHERE email='admin@solar.com'")->fetch(PDO::FETCH_ASSOC);
if ($row) {
    $ok = password_verify('admin123', $row['password']);
    echo $ok
        ? "<p style='color:green'>✓ password_verify WORKS — login will work</p>"
        : "<p style='color:red'>✕ password_verify FAILED — fixing now...</p>";

    if (!$ok) {
        // Re-hash and update
        foreach ([
            ['admin@solar.com',    'admin123'],
            ['customer@solar.com', 'customer123'],
            ['priya@solar.com',    'customer123'],
            ['tech@solar.com',     'tech123'],
            ['sunita@solar.com',   'tech123'],
        ] as [$email, $pass]) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password=? WHERE email=?")->execute([$hash, $email]);
            echo "<p style='color:green'>✓ Fixed password for $email</p>";
        }
    }
} else {
    echo "<p style='color:red'>✕ admin@solar.com not found</p>";
}

echo "<h2>Done!</h2>";
echo "<p><a href='/auth/login.php'>→ Try Login Now</a></p>";
?>
