<?php
$users = [
    ['Admin User',   'admin@solar.com',    'admin123',    'admin'],
    ['Rahul Sharma', 'customer@solar.com', 'customer123', 'customer'],
    ['Priya Patel',  'priya@solar.com',    'customer123', 'customer'],
    ['Arjun Kumar',  'tech@solar.com',     'tech123',     'technician'],
    ['Sunita Rao',   'sunita@solar.com',   'tech123',     'technician'],
];

echo "<textarea style='width:100%;height:90vh;font-family:monospace;font-size:13px;padding:16px;'>";

echo "-- Delete existing demo users and re-insert with correct hashes\n";
echo "DELETE FROM users WHERE email IN ('admin@solar.com','customer@solar.com','priya@solar.com','tech@solar.com','sunita@solar.com');\n\n";

foreach ($users as [$name, $email, $password, $role]) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "INSERT INTO users (name, email, password, role, phone, status, email_verified) VALUES (";
    echo "'" . $name . "', ";
    echo "'" . $email . "', ";
    echo "'" . $hash . "', ";
    echo "'" . $role . "', ";
    echo "'9800000001', ";
    echo "'active', 1);\n";
}

echo "\n-- Packages\n";
echo "INSERT IGNORE INTO packages (name,type,capacity_kw,price,monthly_generation_kwh,annual_savings,warranty_years,panel_count,description,features,status) VALUES\n";
echo "('Solar Starter 2kW','residential',2.00,120000,220,18480,10,6,'Perfect for small homes.','[\"2 kW Panels\",\"Grid-Tie Inverter\",\"10-Year Warranty\"]','active'),\n";
echo "('Solar Plus 5kW','residential',5.00,270000,550,46200,15,15,'Ideal for medium homes.','[\"5 kW Panels\",\"Smart Inverter\",\"15-Year Warranty\"]','active'),\n";
echo "('Solar Pro 10kW','commercial',10.00,500000,1100,92400,20,29,'For commercial use.','[\"10 kW Panels\",\"Industrial Inverter\",\"20-Year Warranty\"]','active'),\n";
echo "('Solar Enterprise 25kW','commercial',25.00,1150000,2750,231000,25,72,'For factories and malls.','[\"25 kW Panels\",\"3-Phase Inverter\",\"25-Year Warranty\"]','active');\n";

echo "</textarea>";
?>
