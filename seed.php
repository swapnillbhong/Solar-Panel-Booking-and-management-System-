<?php
require_once __DIR__ . '/config/db.php';

echo "<pre style='font-family:monospace;font-size:14px;padding:20px;'>";
echo "SolarTech — Demo User Seeder\n";
echo "============================\n\n";

$users = [
    ['Admin User',   'admin@solar.com',    'admin123',    'admin'],
    ['Rahul Sharma', 'customer@solar.com', 'customer123', 'customer'],
    ['Priya Patel',  'priya@solar.com',    'customer123', 'customer'],
    ['Arjun Kumar',  'tech@solar.com',     'tech123',     'technician'],
    ['Sunita Rao',   'sunita@solar.com',   'tech123',     'technician'],
];

foreach ($users as [$name, $email, $password, $role]) {
    // Check if user already exists
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);
    $existing = $check->fetchColumn();

    if ($existing) {
        // Update password hash in case it's wrong
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=?, status='active', email_verified=1 WHERE email=?")
            ->execute([$hash, $email]);
        echo "UPDATED: $email (role: $role, password: $password)\n";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (name,email,password,role,status,email_verified) VALUES (?,?,?,?,'active',1)")
            ->execute([$name, $email, $hash, $role]);
        echo "INSERTED: $email (role: $role, password: $password)\n";
    }
}

echo "\n--- Technician Profiles ---\n";
$tech1 = $pdo->query("SELECT id FROM users WHERE email='tech@solar.com'")->fetchColumn();
$tech2 = $pdo->query("SELECT id FROM users WHERE email='sunita@solar.com'")->fetchColumn();

if ($tech1) {
    $pdo->prepare("INSERT INTO technician_profiles (user_id,specialization,experience_years,availability,rating,total_jobs) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE specialization=VALUES(specialization)")
        ->execute([$tech1, 'Solar Panel Installation', 6, 'available', 4.80, 47]);
    echo "Technician profile: tech@solar.com\n";
}
if ($tech2) {
    $pdo->prepare("INSERT INTO technician_profiles (user_id,specialization,experience_years,availability,rating,total_jobs) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE specialization=VALUES(specialization)")
        ->execute([$tech2, 'Inverter & Wiring Specialist', 4, 'available', 4.60, 31]);
    echo "Technician profile: sunita@solar.com\n";
}

echo "\n--- Packages ---\n";
$pkgs = [
    ['Solar Starter — 2 kW', 'residential', 2.00, 120000, 220, 18480, 10, 6,  'Perfect for small homes.', '["2 kW Panels","Grid-Tie Inverter","Net Metering","10-Year Warranty"]'],
    ['Solar Plus — 5 kW',    'residential', 5.00, 270000, 550, 46200, 15, 15, 'Ideal for medium homes.',  '["5 kW Panels","Smart Inverter","Battery Ready","15-Year Warranty"]'],
    ['Solar Pro — 10 kW',    'commercial',  10.0, 500000, 1100,92400, 20, 29, 'For commercial use.',      '["10 kW Panels","Industrial Inverter","Remote Monitoring","20-Year Warranty"]'],
    ['Solar Enterprise — 25 kW','commercial',25.0,1150000,2750,231000,25,72, 'For factories & malls.',  '["25 kW Panels","3-Phase Inverter","SCADA Monitoring","25-Year Warranty"]'],
];
foreach ($pkgs as $p) {
    $pdo->prepare("INSERT IGNORE INTO packages (name,type,capacity_kw,price,monthly_generation_kwh,annual_savings,warranty_years,panel_count,description,features,status) VALUES (?,?,?,?,?,?,?,?,?,?,'active')")
        ->execute($p);
}
echo "4 packages seeded\n";

echo "\n============================\n";
echo "DONE! You can now login at:\n";
echo APP_URL . "/auth/login.php\n\n";
echo "Demo credentials:\n";
echo "  admin@solar.com    / admin123\n";
echo "  customer@solar.com / customer123\n";
echo "  tech@solar.com     / tech123\n";
echo "</pre>";
