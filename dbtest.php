<?php
$pdo = new PDO(
    "mysql:host=sql207.infinityfree.com;dbname=if0_41265632_solarteach;charset=utf8mb4",
    'if0_41265632', 'av5wLkjjo2bLl',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Wipe and re-insert all users cleanly
$pdo->exec("DELETE FROM users");

$users = [
    ['Admin User',   'admin@solar.com',    'admin123',    'admin'],
    ['Rahul Sharma', 'customer@solar.com', 'customer123', 'customer'],
    ['Priya Patel',  'priya@solar.com',    'customer123', 'customer'],
    ['Arjun Kumar',  'tech@solar.com',     'tech123',     'technician'],
    ['Sunita Rao',   'sunita@solar.com',   'tech123',     'technician'],
];

$stmt = $pdo->prepare(
    "INSERT INTO users (name,email,password,role,phone,status,email_verified)
     VALUES (?,?,?,?,'9800000001','active',1)"
);

foreach ($users as [$name, $email, $pass, $role]) {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt->execute([$name, $email, $hash, $role]);
    $verify = password_verify($pass, $hash) ? 'OK' : 'FAIL';
    echo "Inserted: $email | role: $role | verify: $verify <br>";
}

// Technician profiles
$t1 = $pdo->query("SELECT id FROM users WHERE email='tech@solar.com'")->fetchColumn();
$t2 = $pdo->query("SELECT id FROM users WHERE email='sunita@solar.com'")->fetchColumn();
$pdo->prepare("INSERT INTO technician_profiles (user_id,specialization,experience_years,availability,rating,total_jobs) VALUES (?,?,?,?,?,?)")
    ->execute([$t1,'Solar Panel Installation',6,'available',4.80,47]);
$pdo->prepare("INSERT INTO technician_profiles (user_id,specialization,experience_years,availability,rating,total_jobs) VALUES (?,?,?,?,?,?)")
    ->execute([$t2,'Inverter & Wiring Specialist',4,'available',4.60,31]);
echo "Technician profiles created<br>";

// Packages
$pdo->exec("DELETE FROM packages");
$pdo->exec("INSERT INTO packages (name,type,capacity_kw,price,monthly_generation_kwh,annual_savings,warranty_years,panel_count,description,features,status) VALUES
('Solar Starter 2kW','residential',2,120000,220,18480,10,6,'Perfect for small homes.','[\"2 kW Panels\",\"Grid-Tie Inverter\",\"10-Year Warranty\"]','active'),
('Solar Plus 5kW','residential',5,270000,550,46200,15,15,'Ideal for medium homes.','[\"5 kW Panels\",\"Smart Inverter\",\"15-Year Warranty\"]','active'),
('Solar Pro 10kW','commercial',10,500000,1100,92400,20,29,'For commercial use.','[\"10 kW Panels\",\"Industrial Inverter\",\"20-Year Warranty\"]','active'),
('Solar Enterprise 25kW','commercial',25,1150000,2750,231000,25,72,'For factories.','[\"25 kW Panels\",\"3-Phase Inverter\",\"25-Year Warranty\"]','active')");
echo "4 packages created<br>";

echo "<br><strong>All done! <a href='/auth/login.php'>Login now</a></strong>";
?>
