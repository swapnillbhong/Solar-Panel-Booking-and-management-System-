<?php
require_once __DIR__ . '/config/db.php';

$results = [];

// 1. Test DB connection
$results[] = ['DB Host', DB_HOST, 'ok'];
$results[] = ['DB Name', DB_NAME, 'ok'];

// 2. Check users table exists
try {
    $count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $results[] = ['Users table', "exists ($count rows)", 'ok'];
} catch (Exception $e) {
    $results[] = ['Users table', 'ERROR: ' . $e->getMessage(), 'fail'];
}

// 3. Force insert/update all demo users
$demos = [
    ['Admin User',   'admin@solar.com',    'admin123',    'admin'],
    ['Rahul Sharma', 'customer@solar.com', 'customer123', 'customer'],
    ['Priya Patel',  'priya@solar.com',    'customer123', 'customer'],
    ['Arjun Kumar',  'tech@solar.com',     'tech123',     'technician'],
    ['Sunita Rao',   'sunita@solar.com',   'tech123',     'technician'],
];

foreach ($demos as [$name, $email, $pass, $role]) {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    try {
        // Delete and re-insert to ensure clean state
        $pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$email]);
        $pdo->prepare("INSERT INTO users (name,email,password,role,phone,status,email_verified) VALUES (?,?,?,?,'9800000001','active',1)")
            ->execute([$name, $email, $hash, $role]);

        // Verify the hash works immediately
        $row = $pdo->prepare("SELECT password FROM users WHERE email=?");
        $row->execute([$email]);
        $stored = $row->fetchColumn();
        $verify = password_verify($pass, $stored) ? 'VERIFY OK' : 'VERIFY FAILED';

        $results[] = ["$role: $email", "$pass → $verify", $verify === 'VERIFY OK' ? 'ok' : 'fail'];
    } catch (Exception $e) {
        $results[] = ["$role: $email", 'ERROR: ' . $e->getMessage(), 'fail'];
    }
}

// 4. Insert technician profiles
try {
    $t1 = $pdo->query("SELECT id FROM users WHERE email='tech@solar.com'")->fetchColumn();
    $t2 = $pdo->query("SELECT id FROM users WHERE email='sunita@solar.com'")->fetchColumn();
    if ($t1) {
        $pdo->prepare("INSERT INTO technician_profiles (user_id,specialization,experience_years,availability,rating,total_jobs) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE availability='available'")
            ->execute([$t1, 'Solar Panel Installation', 6, 'available', 4.80, 47]);
    }
    if ($t2) {
        $pdo->prepare("INSERT INTO technician_profiles (user_id,specialization,experience_years,availability,rating,total_jobs) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE availability='available'")
            ->execute([$t2, 'Inverter & Wiring Specialist', 4, 'available', 4.60, 31]);
    }
    $results[] = ['Technician profiles', 'created', 'ok'];
} catch (Exception $e) {
    $results[] = ['Technician profiles', 'ERROR: ' . $e->getMessage(), 'fail'];
}

// 5. Insert packages
try {
    $pdo->exec("DELETE FROM packages");
    $pdo->exec("INSERT INTO packages (name,type,capacity_kw,price,monthly_generation_kwh,annual_savings,warranty_years,panel_count,description,features,status) VALUES
        ('Solar Starter 2kW','residential',2,120000,220,18480,10,6,'Perfect for small homes.','[\"2 kW Panels\",\"Grid-Tie Inverter\",\"10-Year Warranty\"]','active'),
        ('Solar Plus 5kW','residential',5,270000,550,46200,15,15,'Ideal for medium homes.','[\"5 kW Panels\",\"Smart Inverter\",\"15-Year Warranty\"]','active'),
        ('Solar Pro 10kW','commercial',10,500000,1100,92400,20,29,'For commercial use.','[\"10 kW Panels\",\"Industrial Inverter\",\"20-Year Warranty\"]','active'),
        ('Solar Enterprise 25kW','commercial',25,1150000,2750,231000,25,72,'For factories.','[\"25 kW Panels\",\"3-Phase Inverter\",\"25-Year Warranty\"]','active')");
    $results[] = ['Packages', '4 inserted', 'ok'];
} catch (Exception $e) {
    $results[] = ['Packages', 'ERROR: ' . $e->getMessage(), 'fail'];
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>SolarTech Fix</title>
<style>
body { font-family: monospace; background: #0f2d4a; color: #fff; padding: 30px; }
h2 { color: #f59e0b; margin-bottom: 20px; }
table { border-collapse: collapse; width: 100%; max-width: 700px; }
td { padding: 10px 14px; border-bottom: 1px solid #1e4976; font-size: 14px; }
.ok   { color: #10b981; font-weight: bold; }
.fail { color: #ef4444; font-weight: bold; }
.label { color: #94a3b8; width: 220px; }
.val { color: #e2e8f0; }
.box { margin-top: 30px; background: #1e4976; border-radius: 10px; padding: 20px; max-width: 700px; }
.box h3 { color: #f59e0b; margin-bottom: 12px; }
a { color: #f59e0b; font-size: 15px; display: block; margin: 8px 0; }
</style>
</head>
<body>
<h2>☀️ SolarTech — Fix & Seed</h2>
<table>
<?php foreach ($results as [$label, $val, $status]): ?>
<tr>
    <td class="label"><?= htmlspecialchars($label) ?></td>
    <td class="val"><?= htmlspecialchars($val) ?></td>
    <td class="<?= $status ?>"><?= $status === 'ok' ? '✓' : '✕' ?></td>
</tr>
<?php endforeach; ?>
</table>

<div class="box">
    <h3>Login now with:</h3>
    <table>
        <tr><td class="label">Admin</td><td class="val">admin@solar.com / admin123</td></tr>
        <tr><td class="label">Customer</td><td class="val">customer@solar.com / customer123</td></tr>
        <tr><td class="label">Technician</td><td class="val">tech@solar.com / tech123</td></tr>
    </table>
    <br>
    <a href="/auth/login.php">→ Go to Login</a>
</div>
</body>
</html>
