<?php
// =============================================
// SolarTech Solutions — Installer
// Run ONCE at: yourdomain.com/install.php
// =============================================

// Load config to use the correct DB credentials
require_once __DIR__ . '/config/db.php';

$step    = 1;
$error   = '';
$success = '';
$logs    = [];

function addLog(&$logs, $msg, $ok = true) {
    $logs[] = ['msg' => $msg, 'ok' => $ok];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_install'])) {

    // Use the $pdo already created by config/db.php (correct InfinityFree credentials)
    if (!isset($pdo)) {
        $error = 'Cannot connect to MySQL. Check credentials in config/db.php.';
    } else {

        // ── 1. Database already exists (created via hosting panel) ───────────
        addLog($logs, 'Connected to database <strong>' . DB_NAME . '</strong> on <strong>' . DB_HOST . '</strong>');

        // ── 2. Create tables (uses CREATE TABLE IF NOT EXISTS — safe to re-run) ─
        $tables = [

            "CREATE TABLE IF NOT EXISTS users (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                phone VARCHAR(20),
                address TEXT,
                city VARCHAR(100),
                state VARCHAR(100),
                role ENUM('customer','technician','admin') DEFAULT 'customer',
                status ENUM('active','inactive') DEFAULT 'active',
                profile_image VARCHAR(255) DEFAULT NULL,
                email_verified TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB",

            "CREATE TABLE IF NOT EXISTS technician_profiles (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT UNIQUE NOT NULL,
                specialization VARCHAR(150),
                experience_years INT DEFAULT 0,
                certifications TEXT,
                availability ENUM('available','busy','off') DEFAULT 'available',
                rating DECIMAL(3,2) DEFAULT 5.00,
                total_jobs INT DEFAULT 0,
                bio TEXT,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",

            "CREATE TABLE IF NOT EXISTS packages (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(150) NOT NULL,
                type ENUM('residential','commercial') NOT NULL,
                capacity_kw DECIMAL(10,2) NOT NULL,
                price DECIMAL(12,2) NOT NULL,
                monthly_generation_kwh DECIMAL(10,2),
                annual_savings DECIMAL(10,2),
                warranty_years INT DEFAULT 10,
                panel_count INT,
                description TEXT,
                features TEXT COMMENT 'JSON array of features',
                image VARCHAR(255),
                status ENUM('active','inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB",

            "CREATE TABLE IF NOT EXISTS installation_requests (
                id INT PRIMARY KEY AUTO_INCREMENT,
                customer_id INT NOT NULL,
                package_id INT,
                request_number VARCHAR(25) UNIQUE,
                property_type ENUM('residential','commercial','industrial') DEFAULT 'residential',
                installation_address TEXT NOT NULL,
                city VARCHAR(100),
                state VARCHAR(100),
                pincode VARCHAR(10),
                roof_area DECIMAL(10,2),
                monthly_bill DECIMAL(10,2),
                preferred_date DATE,
                special_notes TEXT,
                site_images TEXT,
                estimated_cost DECIMAL(12,2),
                actual_cost DECIMAL(12,2),
                status ENUM('pending','reviewing','assigned','in_progress','completed','cancelled') DEFAULT 'pending',
                assigned_technician INT DEFAULT NULL,
                admin_notes TEXT,
                completion_date DATE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL,
                FOREIGN KEY (assigned_technician) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB",

            "CREATE TABLE IF NOT EXISTS service_requests (
                id INT PRIMARY KEY AUTO_INCREMENT,
                customer_id INT NOT NULL,
                installation_id INT DEFAULT NULL,
                request_number VARCHAR(25) UNIQUE,
                service_type ENUM('cleaning','repair','battery_replacement','annual_maintenance','inspection','wiring','inverter_service','other') NOT NULL,
                preferred_date DATE,
                description TEXT,
                urgency ENUM('low','medium','high','emergency') DEFAULT 'medium',
                status ENUM('pending','assigned','in_progress','completed','cancelled') DEFAULT 'pending',
                assigned_technician INT DEFAULT NULL,
                technician_notes TEXT,
                cost DECIMAL(10,2),
                completion_date DATE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (installation_id) REFERENCES installation_requests(id) ON DELETE SET NULL,
                FOREIGN KEY (assigned_technician) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB",

            "CREATE TABLE IF NOT EXISTS warranty_records (
                id INT PRIMARY KEY AUTO_INCREMENT,
                installation_id INT NOT NULL,
                customer_id INT NOT NULL,
                warranty_type VARCHAR(100) DEFAULT 'Product Warranty',
                start_date DATE,
                end_date DATE,
                coverage_details TEXT,
                status ENUM('active','expired','claimed','void') DEFAULT 'active',
                claim_date DATE DEFAULT NULL,
                claim_notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (installation_id) REFERENCES installation_requests(id) ON DELETE CASCADE,
                FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",

            "CREATE TABLE IF NOT EXISTS power_generation (
                id INT PRIMARY KEY AUTO_INCREMENT,
                installation_id INT NOT NULL,
                customer_id INT NOT NULL,
                record_date DATE NOT NULL,
                units_generated DECIMAL(10,2) DEFAULT 0,
                units_consumed DECIMAL(10,2) DEFAULT 0,
                units_exported DECIMAL(10,2) DEFAULT 0,
                savings_amount DECIMAL(10,2) DEFAULT 0,
                weather_condition ENUM('sunny','partly_cloudy','cloudy','rainy') DEFAULT 'sunny',
                notes VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (installation_id) REFERENCES installation_requests(id) ON DELETE CASCADE,
                FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",

            "CREATE TABLE IF NOT EXISTS status_history (
                id INT PRIMARY KEY AUTO_INCREMENT,
                request_type ENUM('installation','service') NOT NULL,
                request_id INT NOT NULL,
                old_status VARCHAR(50),
                new_status VARCHAR(50) NOT NULL,
                changed_by INT,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB",

            "CREATE TABLE IF NOT EXISTS notifications (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                title VARCHAR(200) NOT NULL,
                message TEXT NOT NULL,
                type ENUM('info','success','warning','danger','reminder') DEFAULT 'info',
                link VARCHAR(255),
                is_read TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",

            "CREATE TABLE IF NOT EXISTS service_reminders (
                id INT PRIMARY KEY AUTO_INCREMENT,
                customer_id INT NOT NULL,
                installation_id INT NOT NULL,
                reminder_type VARCHAR(100),
                reminder_date DATE,
                message TEXT,
                is_sent TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (installation_id) REFERENCES installation_requests(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",

            "CREATE TABLE IF NOT EXISTS reviews (
                id INT PRIMARY KEY AUTO_INCREMENT,
                customer_id INT NOT NULL,
                technician_id INT NOT NULL,
                service_request_id INT,
                installation_request_id INT,
                rating INT CHECK (rating BETWEEN 1 AND 5),
                comment TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (technician_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",
        ];

        // Indexes (ignore errors if already exist)
        $indexes = [
            "CREATE INDEX idx_installation_customer ON installation_requests(customer_id)",
            "CREATE INDEX idx_installation_status ON installation_requests(status)",
            "CREATE INDEX idx_service_customer ON service_requests(customer_id)",
            "CREATE INDEX idx_service_status ON service_requests(status)",
            "CREATE INDEX idx_notifications_user ON notifications(user_id, is_read)",
            "CREATE INDEX idx_power_customer ON power_generation(customer_id, record_date)",
        ];

        foreach ($tables as $sql) {
            try {
                $pdo->exec($sql);
            } catch (PDOException $e) {
                addLog($logs, 'Table error: ' . $e->getMessage(), false);
            }
        }
        addLog($logs, 'Tables verified (CREATE IF NOT EXISTS — safe to re-run)');

        // ── 3. Seed Users ─────────────────────────────────────────────────────
        $users = [
            ['Admin User',    'admin@solar.com',    'admin123',    'admin',      '9800000001', '12 Solar HQ, MG Road', 'Mumbai',    'Maharashtra'],
            ['Rahul Sharma',  'customer@solar.com', 'customer123', 'customer',   '9800000002', '45 Green Colony',      'Delhi',     'Delhi'],
            ['Priya Patel',   'priya@solar.com',    'customer123', 'customer',   '9800000003', '78 Sunshine Apt',      'Ahmedabad', 'Gujarat'],
            ['Arjun Kumar',   'tech@solar.com',     'tech123',     'technician', '9800000004', '23 Tech Nagar',        'Pune',      'Maharashtra'],
            ['Sunita Rao',    'sunita@solar.com',   'tech123',     'technician', '9800000005', '56 Power Lane',        'Hyderabad', 'Telangana'],
        ];

        $userIds = [];
        $insertUser = $pdo->prepare(
            "INSERT IGNORE INTO users (name,email,password,role,phone,address,city,state,status,email_verified) VALUES (?,?,?,?,?,?,?,?,'active',1)"
        );

        foreach ($users as $u) {
            $insertUser->execute([$u[0], $u[1], password_hash($u[2], PASSWORD_DEFAULT), $u[3], $u[4], $u[5], $u[6], $u[7]]);
            // Get the ID (either inserted now or pre-existing)
            $idRow = $pdo->prepare("SELECT id FROM users WHERE email=?");
            $idRow->execute([$u[1]]);
            $userIds[$u[1]] = (int)$idRow->fetchColumn();
        }
        addLog($logs, 'Demo users seeded (admin, 2 customers, 2 technicians)');

        $adminId    = $userIds['admin@solar.com'];
        $custId1    = $userIds['customer@solar.com'];
        $custId2    = $userIds['priya@solar.com'];
        $techId1    = $userIds['tech@solar.com'];
        $techId2    = $userIds['sunita@solar.com'];

        // ── 4. Technician Profiles ────────────────────────────────────────────
        $tpInsert = $pdo->prepare(
            "INSERT IGNORE INTO technician_profiles (user_id,specialization,experience_years,certifications,availability,rating,total_jobs,bio) VALUES (?,?,?,?,?,?,?,?)"
        );
        $tpInsert->execute([$techId1, 'Solar Panel Installation', 6, 'MNRE Certified, IEC 62548', 'available', 4.80, 47,
            'Experienced solar technician with 6 years of residential and commercial installations.']);
        $tpInsert->execute([$techId2, 'Inverter & Wiring Specialist', 4, 'MNRE Certified, NABCEP Associate', 'available', 4.60, 31,
            'Specialist in inverter servicing, wiring audits and preventive maintenance.']);
        addLog($logs, 'Technician profiles created');

        // ── 5. Packages ───────────────────────────────────────────────────────
        $pkgs = [
            ['Solar Starter — 2 kW', 'residential', 2.00, 120000.00, 220.00, 18480.00, 10, 6,
             'Perfect for small homes with moderate electricity usage.',
             '["2 kW Polycrystalline Panels","Grid-Tie Inverter","Net Metering Ready","10-Year Warranty","Free Annual Servicing"]'],

            ['Solar Plus — 5 kW', 'residential', 5.00, 270000.00, 550.00, 46200.00, 15, 15,
             'Ideal for medium-to-large homes. Covers most household needs.',
             '["5 kW Monocrystalline Panels","Smart Hybrid Inverter","Battery Backup Ready","15-Year Warranty","24/7 Monitoring App","Free Annual Servicing x2"]'],

            ['Solar Pro — 10 kW', 'commercial', 10.00, 500000.00, 1100.00, 92400.00, 20, 29,
             'Designed for commercial establishments and large properties.',
             '["10 kW Premium Panels","Industrial Inverter","Remote Monitoring","20-Year Warranty","Priority Support","Quarterly Maintenance"]'],

            ['Solar Enterprise — 25 kW', 'commercial', 25.00, 1150000.00, 2750.00, 231000.00, 25, 72,
             'High-capacity solution for factories, malls, and office complexes.',
             '["25 kW High-Efficiency Panels","3-Phase Inverter System","SCADA Monitoring","25-Year Warranty","Dedicated Account Manager","Monthly Maintenance"]'],
        ];

        $pkgIds = [];
        $pkgInsert = $pdo->prepare(
            "INSERT IGNORE INTO packages (name,type,capacity_kw,price,monthly_generation_kwh,annual_savings,warranty_years,panel_count,description,features,status) VALUES (?,?,?,?,?,?,?,?,?,?,'active')"
        );
        foreach ($pkgs as $pk) {
            $pkgInsert->execute($pk);
            $pkgIds[] = (int)$pdo->lastInsertId();
        }
        // If already inserted, fetch IDs
        if ($pkgIds[0] === 0) {
            $rows = $pdo->query("SELECT id FROM packages ORDER BY id LIMIT 4")->fetchAll();
            $pkgIds = array_column($rows, 'id');
        }
        addLog($logs, '4 solar packages seeded');

        // ── 6. Installation Requests ──────────────────────────────────────────
        $instInsert = $pdo->prepare(
            "INSERT IGNORE INTO installation_requests
             (customer_id,package_id,request_number,property_type,installation_address,city,state,pincode,roof_area,monthly_bill,preferred_date,special_notes,estimated_cost,actual_cost,status,assigned_technician,completion_date,created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );

        $i1Date = date('Y-m-d', strtotime('-3 months'));
        $i2Date = date('Y-m-d', strtotime('-1 month'));
        $i3Date = date('Y-m-d', strtotime('-10 days'));

        $instInsert->execute([
            $custId1, $pkgIds[1] ?? 2, 'INST-'.date('Ymd').'-DEMO1',
            'residential', '45 Green Colony, Block B', 'Delhi', 'Delhi', '110001',
            800, 4500, date('Y-m-d', strtotime($i1Date . ' +7 days')),
            'South-facing roof, no shading from trees.',
            270000, 268500, 'completed', $techId1,
            date('Y-m-d', strtotime($i1Date . ' +14 days')),
            $i1Date . ' 10:00:00'
        ]);
        $instId1 = (int)$pdo->lastInsertId();

        $instInsert->execute([
            $custId2, $pkgIds[0] ?? 1, 'INST-'.date('Ymd').'-DEMO2',
            'residential', '78 Sunshine Apt, 3rd Floor', 'Ahmedabad', 'Gujarat', '380001',
            400, 2200, date('Y-m-d', strtotime($i2Date . ' +5 days')),
            'Flat roof with good sun exposure.',
            120000, null, 'in_progress', $techId2,
            null,
            $i2Date . ' 09:30:00'
        ]);
        $instId2 = (int)$pdo->lastInsertId();

        $instInsert->execute([
            $custId1, $pkgIds[2] ?? 3, 'INST-'.date('Ymd').'-DEMO3',
            'commercial', '90 Business Park, Tower A', 'Mumbai', 'Maharashtra', '400001',
            2000, 25000, date('Y-m-d', strtotime('+7 days')),
            'Rooftop installation for office building.',
            500000, null, 'pending', null,
            null,
            $i3Date . ' 14:00:00'
        ]);
        $instId3 = (int)$pdo->lastInsertId();

        // If INSERT IGNORE skipped (already exists), get real IDs
        if ($instId1 === 0) {
            $rows = $pdo->query("SELECT id FROM installation_requests ORDER BY id LIMIT 3")->fetchAll();
            $instId1 = (int)($rows[0]['id'] ?? 0);
            $instId2 = (int)($rows[1]['id'] ?? 0);
            $instId3 = (int)($rows[2]['id'] ?? 0);
        }
        addLog($logs, '3 sample installation requests created');

        // ── 7. Service Requests ───────────────────────────────────────────────
        $svcInsert = $pdo->prepare(
            "INSERT IGNORE INTO service_requests
             (customer_id,installation_id,request_number,service_type,preferred_date,description,urgency,status,assigned_technician,cost,completion_date,created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)"
        );

        $svcInsert->execute([
            $custId1, $instId1 ?: null, 'SRV-'.date('Ymd').'-DEMO1',
            'cleaning', date('Y-m-d', strtotime('-2 months')),
            'Quarterly panel cleaning required. Dust accumulation noticed.',
            'low', 'completed', $techId1, 1200,
            date('Y-m-d', strtotime('-2 months +2 days')),
            date('Y-m-d H:i:s', strtotime('-2 months'))
        ]);
        $svcInsert->execute([
            $custId2, $instId2 ?: null, 'SRV-'.date('Ymd').'-DEMO2',
            'inverter_service', date('Y-m-d', strtotime('+3 days')),
            'Inverter making unusual noise. Needs urgent inspection.',
            'high', 'assigned', $techId2, null, null,
            date('Y-m-d H:i:s', strtotime('-5 days'))
        ]);
        $svcInsert->execute([
            $custId1, null, 'SRV-'.date('Ymd').'-DEMO3',
            'annual_maintenance', date('Y-m-d', strtotime('+10 days')),
            'Annual system health check and preventive maintenance.',
            'medium', 'pending', null, null, null,
            date('Y-m-d H:i:s', strtotime('-2 days'))
        ]);
        addLog($logs, '3 sample service requests created');

        // ── 8. Status History ─────────────────────────────────────────────────
        if ($instId1) {
            $shInsert = $pdo->prepare(
                "INSERT IGNORE INTO status_history (request_type,request_id,old_status,new_status,changed_by,notes,created_at) VALUES (?,?,?,?,?,?,?)"
            );
            $shInsert->execute(['installation', $instId1, null, 'pending', $adminId, 'Request received.', date('Y-m-d H:i:s', strtotime('-3 months'))]);
            $shInsert->execute(['installation', $instId1, 'pending', 'reviewing', $adminId, 'Site survey scheduled.', date('Y-m-d H:i:s', strtotime('-3 months +1 day'))]);
            $shInsert->execute(['installation', $instId1, 'reviewing', 'assigned', $adminId, 'Technician Arjun Kumar assigned.', date('Y-m-d H:i:s', strtotime('-3 months +3 days'))]);
            $shInsert->execute(['installation', $instId1, 'assigned', 'in_progress', $techId1, 'Installation started.', date('Y-m-d H:i:s', strtotime('-3 months +10 days'))]);
            $shInsert->execute(['installation', $instId1, 'in_progress', 'completed', $techId1, 'Installation completed successfully.', date('Y-m-d H:i:s', strtotime('-3 months +14 days'))]);
        }
        addLog($logs, 'Status history logged for sample installation');

        // ── 9. Warranty Records ───────────────────────────────────────────────
        if ($instId1) {
            $wInsert = $pdo->prepare(
                "INSERT IGNORE INTO warranty_records (installation_id,customer_id,warranty_type,start_date,end_date,coverage_details,status) VALUES (?,?,?,?,?,?,?)"
            );
            $wInsert->execute([
                $instId1, $custId1, 'Product Warranty',
                date('Y-m-d', strtotime('-3 months +14 days')),
                date('Y-m-d', strtotime('-3 months +14 days + 15 years')),
                'Covers manufacturing defects, panel degradation below 80% output, inverter parts for 5 years.',
                'active'
            ]);
            $wInsert->execute([
                $instId1, $custId1, 'Performance Warranty',
                date('Y-m-d', strtotime('-3 months +14 days')),
                date('Y-m-d', strtotime('-3 months +14 days + 25 years')),
                'Guarantees minimum 80% power output for 25 years.',
                'active'
            ]);
        }
        addLog($logs, 'Warranty records created');

        // ── 10. Power Generation Records ──────────────────────────────────────
        if ($instId1) {
            $pgInsert = $pdo->prepare(
                "INSERT IGNORE INTO power_generation (installation_id,customer_id,record_date,units_generated,units_consumed,units_exported,savings_amount,weather_condition) VALUES (?,?,?,?,?,?,?,?)"
            );
            $weathers = ['sunny','sunny','partly_cloudy','sunny','cloudy','sunny','partly_cloudy','sunny','sunny','rainy','sunny','partly_cloudy'];
            $base = strtotime('-11 months');
            for ($m = 0; $m < 12; $m++) {
                $weather = $weathers[$m];
                $gen     = $weather === 'sunny' ? rand(450,600) : ($weather === 'partly_cloudy' ? rand(300,450) : rand(150,300));
                $con     = rand((int)($gen*0.5), (int)($gen*0.85));
                $exp     = max(0, $gen - $con);
                $sav     = round($gen * 7, 2); // ₹7/unit
                $date    = date('Y-m-d', strtotime("+$m months", $base));
                $pgInsert->execute([$instId1, $custId1, $date, $gen, $con, $exp, $sav, $weather]);
            }
        }
        addLog($logs, '12 months of power generation records created');

        // ── 11. Service Reminders ─────────────────────────────────────────────
        if ($instId1) {
            $remInsert = $pdo->prepare(
                "INSERT IGNORE INTO service_reminders (customer_id,installation_id,reminder_type,reminder_date,message,is_sent) VALUES (?,?,?,?,?,?)"
            );
            $remInsert->execute([$custId1, $instId1, 'Annual Maintenance', date('Y-m-d', strtotime('+1 month')),
                'Your annual solar system maintenance is due. Schedule a service to keep your system at peak efficiency.', 0]);
            $remInsert->execute([$custId1, $instId1, 'Panel Cleaning', date('Y-m-d', strtotime('+2 weeks')),
                'Quarterly panel cleaning is recommended to maintain optimal power output.', 0]);
        }
        addLog($logs, 'Service reminders created');

        // ── 12. Notifications ─────────────────────────────────────────────────
        $nInsert = $pdo->prepare(
            "INSERT IGNORE INTO notifications (user_id,title,message,type,link,is_read) VALUES (?,?,?,?,?,?)"
        );
        // Admin notifications
        $nInsert->execute([$adminId, 'New Installation Request', 'A new commercial installation request has been submitted by Rahul Sharma.', 'info', '/admin/requests.php', 0]);
        $nInsert->execute([$adminId, 'Technician Available', 'Arjun Kumar is now available for new assignments.', 'success', '/admin/assign_technician.php', 0]);
        // Customer 1 notifications
        $nInsert->execute([$custId1, 'Installation Completed!', 'Your 5 kW solar installation has been completed successfully. Welcome to solar power!', 'success', '/customer/tracking.php', 1]);
        $nInsert->execute([$custId1, 'Service Reminder', 'Your annual maintenance is due next month. Book a service today.', 'reminder', '/customer/service_request.php', 0]);
        $nInsert->execute([$custId1, 'Warranty Active', 'Your product warranty is now active and valid for 15 years.', 'info', '/customer/history.php', 1]);
        // Customer 2 notifications
        $nInsert->execute([$custId2, 'Installation In Progress', 'Your solar installation is currently in progress. Expected completion in 3 days.', 'info', '/customer/tracking.php', 0]);
        $nInsert->execute([$custId2, 'Technician Assigned', 'Sunita Rao has been assigned to your inverter service request.', 'info', '/customer/tracking.php', 0]);
        // Technician notifications
        $nInsert->execute([$techId1, 'New Job Assigned', 'You have been assigned a new installation at 45 Green Colony, Delhi.', 'info', '/technician/assignments.php', 1]);
        $nInsert->execute([$techId2, 'Urgent Service Request', 'High-priority inverter service request assigned. Please attend within 24 hours.', 'warning', '/technician/service_jobs.php', 0]);
        addLog($logs, 'Sample notifications created for all users');

        // ── Upload directory ──────────────────────────────────────────────────
        $uploadDir = __DIR__ . '/assets/images/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
            addLog($logs, 'Upload directory created at assets/images/uploads/');
        } else {
            addLog($logs, 'Upload directory already exists');
        }

        $success = 'Installation complete! Your SolarTech Solutions application is ready.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SolarTech Installer</title>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #0f2d4a; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
.installer { background: #fff; border-radius: 16px; max-width: 680px; width: 100%; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
.inst-header { background: linear-gradient(135deg, #0f2d4a 0%, #1e4976 100%); padding: 32px; text-align: center; }
.inst-header .sun { font-size: 48px; margin-bottom: 12px; }
.inst-header h1 { color: #fff; font-size: 24px; margin-bottom: 6px; }
.inst-header p { color: rgba(255,255,255,0.7); font-size: 14px; }
.inst-body { padding: 32px; }
.info-box { background: #fffbeb; border: 1px solid #fcd34d; border-radius: 10px; padding: 16px 20px; margin-bottom: 24px; }
.info-box h3 { color: #92400e; font-size: 14px; margin-bottom: 10px; }
.cred-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
.cred-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; text-align: center; }
.cred-role { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; margin-bottom: 4px; }
.cred-email { font-size: 12px; color: #374151; font-weight: 600; word-break: break-all; }
.cred-pass { font-size: 12px; color: #f59e0b; margin-top: 2px; }
.warn-box { background: #fef2f2; border: 1px solid #fca5a5; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; color: #b91c1c; font-size: 13px; }
.btn-install { display: block; width: 100%; padding: 16px; background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; border: none; border-radius: 10px; font-size: 16px; font-weight: 700; cursor: pointer; transition: opacity 0.2s; }
.btn-install:hover { opacity: 0.9; }
.log-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-top: 24px; max-height: 260px; overflow-y: auto; }
.log-item { display: flex; align-items: flex-start; gap: 10px; padding: 5px 0; font-size: 13px; border-bottom: 1px solid #f1f5f9; }
.log-item:last-child { border-bottom: none; }
.log-ok  { color: #10b981; font-size: 16px; }
.log-err { color: #ef4444; font-size: 16px; }
.success-box { background: #ecfdf5; border: 1px solid #6ee7b7; border-radius: 10px; padding: 20px; margin-top: 20px; }
.success-box h3 { color: #065f46; font-size: 18px; margin-bottom: 12px; }
.success-box p { color: #047857; font-size: 13px; margin-bottom: 16px; }
.link-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.link-card { display: block; background: #fff; border: 1px solid #6ee7b7; border-radius: 8px; padding: 14px; text-align: center; text-decoration: none; color: #065f46; font-weight: 600; font-size: 13px; transition: background 0.15s; }
.link-card:hover { background: #d1fae5; }
.link-card span { display: block; font-size: 11px; color: #6b7280; margin-top: 2px; font-weight: 400; }
.error-box { background: #fef2f2; border: 1px solid #fca5a5; border-radius: 10px; padding: 14px 18px; color: #b91c1c; font-size: 13px; margin-top: 16px; }
</style>
</head>
<body>
<div class="installer">
    <div class="inst-header">
        <div class="sun">☀️</div>
        <h1>SolarTech Solutions — Installer</h1>
        <p>This script sets up the database and seeds demo data</p>
    </div>
    <div class="inst-body">

        <?php if (!$success): ?>

        <div class="info-box">
            <h3>Demo Credentials (after install)</h3>
            <div class="cred-grid">
                <div class="cred-card">
                    <div class="cred-role">Admin</div>
                    <div class="cred-email">admin@solar.com</div>
                    <div class="cred-pass">admin123</div>
                </div>
                <div class="cred-card">
                    <div class="cred-role">Customer</div>
                    <div class="cred-email">customer@solar.com</div>
                    <div class="cred-pass">customer123</div>
                </div>
                <div class="cred-card">
                    <div class="cred-role">Technician</div>
                    <div class="cred-email">tech@solar.com</div>
                    <div class="cred-pass">tech123</div>
                </div>
            </div>
        </div>

        <?php if ($error): ?>
        <div class="error-box"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($logs)): ?>
        <div class="log-box">
            <?php foreach ($logs as $l): ?>
            <div class="log-item">
                <span class="<?= $l['ok'] ? 'log-ok' : 'log-err' ?>"><?= $l['ok'] ? '✓' : '✕' ?></span>
                <span><?= $l['msg'] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="warn-box" style="margin-top:<?= $error||!empty($logs)?'16px':'0' ?>;">
            <strong>Important:</strong> This will create the <code>solar_panel_db</code> database and overwrite demo data. Safe to run multiple times (uses INSERT IGNORE).
        </div>

        <form method="POST">
            <button type="submit" name="run_install" value="1" class="btn-install">
                ☀️ &nbsp; Run Installation
            </button>
        </form>

        <?php else: ?>

        <?php if (!empty($logs)): ?>
        <div class="log-box">
            <?php foreach ($logs as $l): ?>
            <div class="log-item">
                <span class="<?= $l['ok'] ? 'log-ok' : 'log-err' ?>"><?= $l['ok'] ? '✓' : '✕' ?></span>
                <span><?= $l['msg'] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="success-box">
            <h3>✓ Installation Complete!</h3>
            <p>Database created, tables set up, and demo data seeded. You're ready to go!</p>
            <div class="link-grid">
                <a href="/SolarPHP/index.php" class="link-card">
                    Home Page
                    <span>Public landing page</span>
                </a>
                <a href="/SolarPHP/auth/login.php" class="link-card">
                    Login
                    <span>Sign in with demo accounts</span>
                </a>
                <a href="/SolarPHP/admin/dashboard.php" class="link-card">
                    Admin Dashboard
                    <span>admin@solar.com / admin123</span>
                </a>
                <a href="/SolarPHP/customer/dashboard.php" class="link-card">
                    Customer Dashboard
                    <span>customer@solar.com / customer123</span>
                </a>
            </div>
            <p style="margin-top:16px;color:#6b7280;font-size:12px;">
                <strong>Security note:</strong> Delete or rename <code>install.php</code> after setup in a production environment.
            </p>
        </div>

        <?php endif; ?>

    </div>
</div>
</body>
</html>
