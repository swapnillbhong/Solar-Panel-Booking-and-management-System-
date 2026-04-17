<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('customer');

$page_title   = 'Request Service';
$current_page = 'service';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

$errors  = [];
$success = false;

// Fetch customer's completed installations for reference
$installs = $pdo->prepare("SELECT ir.id, ir.request_number, p.name as pkg_name FROM installation_requests ir LEFT JOIN packages p ON ir.package_id=p.id WHERE ir.customer_id=? AND ir.status='completed' ORDER BY ir.created_at DESC");
$installs->execute([$uid]);
$completed_installs = $installs->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_type   = sanitize($_POST['service_type'] ?? '');
    $install_id     = (int)($_POST['installation_id'] ?? 0);
    $preferred_date = $_POST['preferred_date'] ?? '';
    $description    = sanitize($_POST['description'] ?? '');
    $urgency        = sanitize($_POST['urgency'] ?? 'medium');

    $valid_services = ['cleaning','repair','battery_replacement','annual_maintenance','inspection','wiring','inverter_service','other'];
    $valid_urgency  = ['low','medium','high','emergency'];

    if (!in_array($service_type, $valid_services)) $errors[] = 'Please select a service type.';
    if (empty($description))                        $errors[] = 'Please describe the issue or service needed.';
    if (empty($preferred_date))                     $errors[] = 'Preferred service date is required.';
    if (!in_array($urgency, $valid_urgency))        $urgency = 'medium';

    if (empty($errors)) {
        $req_num = generateRequestNumber('SVC');
        $stmt = $pdo->prepare("INSERT INTO service_requests (customer_id, installation_id, request_number, service_type, preferred_date, description, urgency) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$uid, $install_id ?: null, $req_num, $service_type, $preferred_date, $description, $urgency]);
        $new_id = $pdo->lastInsertId();

        logStatusChange($pdo, 'service', $new_id, null, 'pending', $uid);

        createNotification($pdo, $uid, 'Service Request Received',
            "Your service request {$req_num} has been received. Our team will assign a technician shortly.",
            'success', APP_URL . '/customer/tracking.php');

        $admins = $pdo->query("SELECT id FROM users WHERE role='admin' AND status='active'")->fetchAll();
        foreach ($admins as $admin) {
            createNotification($pdo, $admin['id'], 'New Service Request',
                "New service request {$req_num} from " . $_SESSION['name'], 'info');
        }

        setFlash('success', "Service request {$req_num} submitted! A technician will be assigned within 24 hours.");
        redirect(APP_URL . '/customer/tracking.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>🔧 Request Service / Maintenance</h2>
        <p>Book a service appointment for your solar panels</p>
    </div>
    <a href="<?= APP_URL ?>/customer/tracking.php" class="btn btn-outline btn-sm">📊 My Requests</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger alert-dismissible">
    <?php foreach ($errors as $e) echo "<div>⚠️ {$e}</div>"; ?>
    <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
</div>
<?php endif; ?>

<div class="grid-2" style="align-items:start;">
    <div>
        <form method="POST">
            <!-- Service Type -->
            <div class="card" style="margin-bottom:20px;">
                <div class="card-header"><h5>Select Service Type <span class="required">*</span></h5></div>
                <div class="card-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <?php
                        $service_types = [
                            ['cleaning',            '🧹', 'Panel Cleaning',        'Remove dust & debris for maximum efficiency'],
                            ['repair',              '🔩', 'Panel Repair',           'Fix damaged or underperforming panels'],
                            ['battery_replacement', '🔋', 'Battery Replacement',    'Replace old or failing battery units'],
                            ['annual_maintenance',  '🛠️', 'Annual Maintenance',    'Complete yearly service package'],
                            ['inspection',          '🔍', 'System Inspection',      'Full system health check & report'],
                            ['wiring',              '⚡', 'Wiring Service',          'Repair or replace faulty wiring'],
                            ['inverter_service',    '🖥️', 'Inverter Service',      'Inverter repair or replacement'],
                            ['other',               '❓', 'Other Service',           'Describe your specific requirement'],
                        ];
                        foreach ($service_types as [$val, $icon, $title, $desc]):
                        ?>
                        <label style="display:flex;align-items:flex-start;gap:12px;padding:14px;border:2px solid var(--border);border-radius:var(--radius-md);cursor:pointer;transition:all 0.2s;"
                               onmouseover="this.style.borderColor='var(--primary)'" onmouseout="if(!this.querySelector('input').checked)this.style.borderColor='var(--border)'">
                            <input type="radio" name="service_type" value="<?= $val ?>" style="margin-top:3px;" onchange="this.closest('label').style.borderColor='var(--primary)';this.closest('label').style.background='var(--primary-light)'">
                            <span style="font-size:1.3rem;"><?= $icon ?></span>
                            <div>
                                <div style="font-weight:700;font-size:0.875rem;"><?= $title ?></div>
                                <div style="font-size:0.78rem;color:var(--text-muted);"><?= $desc ?></div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Details -->
            <div class="card" style="margin-bottom:20px;">
                <div class="card-header"><h5>Service Details</h5></div>
                <div class="card-body">
                    <?php if ($completed_installs): ?>
                    <div class="form-group">
                        <label for="installation_id">Related Installation (Optional)</label>
                        <select id="installation_id" name="installation_id" class="form-select">
                            <option value="">Select installation (if applicable)</option>
                            <?php foreach ($completed_installs as $inst): ?>
                            <option value="<?= $inst['id'] ?>"><?= htmlspecialchars($inst['request_number']) ?> — <?= htmlspecialchars($inst['pkg_name'] ?? 'Custom') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="description">Describe the Issue / Requirement <span class="required">*</span></label>
                        <textarea id="description" name="description" class="form-control" rows="4"
                                  placeholder="Please describe what's happening or what service you need. Be as specific as possible..."
                                  required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="preferred_date">Preferred Service Date <span class="required">*</span></label>
                            <input type="date" id="preferred_date" name="preferred_date" class="form-control"
                                   min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                                   value="<?= htmlspecialchars($_POST['preferred_date'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="urgency">Urgency Level</label>
                            <select id="urgency" name="urgency" class="form-select">
                                <option value="low">Low — Routine service</option>
                                <option value="medium" selected>Medium — Within a week</option>
                                <option value="high">High — Within 2 days</option>
                                <option value="emergency">Emergency — ASAP</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">
                🔧 Submit Service Request
            </button>
        </form>
    </div>

    <!-- Right: Info -->
    <div style="display:flex;flex-direction:column;gap:16px;">
        <div class="card" style="background:linear-gradient(135deg,var(--secondary),var(--secondary-light));color:#fff;border:none;">
            <div class="card-body">
                <div style="font-size:1.5rem;margin-bottom:12px;">📞</div>
                <div style="font-weight:700;font-size:1rem;margin-bottom:6px;">Emergency Support</div>
                <div style="font-size:0.875rem;color:rgba(255,255,255,.7);margin-bottom:12px;">For critical issues like complete system failure or safety hazards, call us immediately.</div>
                <div style="font-size:1.2rem;font-weight:800;color:var(--primary);">1800-SOLAR-24</div>
                <div style="font-size:0.78rem;color:rgba(255,255,255,.5);">Available 24/7</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5>Service Charges (Approx)</h5></div>
            <div class="card-body" style="padding:0;">
                <?php
                $charges = [
                    ['🧹','Panel Cleaning','₹500 – ₹1,500'],
                    ['🔩','Panel Repair','₹2,000 – ₹8,000'],
                    ['🔋','Battery Replacement','₹15,000 – ₹50,000'],
                    ['🛠️','Annual Maintenance','₹3,000 – ₹6,000'],
                    ['🔍','System Inspection','₹1,000 – ₹2,500'],
                    ['⚡','Wiring Service','₹1,500 – ₹5,000'],
                ];
                foreach ($charges as [$ic,$nm,$pr]):
                ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 20px;border-bottom:1px solid var(--border-light);font-size:0.85rem;">
                    <span><?= $ic ?> <?= $nm ?></span>
                    <span style="font-weight:600;color:var(--primary);"><?= $pr ?></span>
                </div>
                <?php endforeach; ?>
                <div style="padding:12px 20px;font-size:0.78rem;color:var(--text-muted);">* Final charges depend on system size and issue complexity. Warranty cases may be free.</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5>What to Expect</h5></div>
            <div class="card-body" style="padding:16px 20px;">
                <?php
                $steps = [
                    ['1','Request submitted','Immediate confirmation'],
                    ['2','Technician assigned','Within 24 hours'],
                    ['3','Pre-visit call','Our tech will call you'],
                    ['4','On-site service','On your preferred date'],
                    ['5','Service report','Emailed after completion'],
                ];
                foreach ($steps as [$n,$t,$d]):
                ?>
                <div style="display:flex;gap:12px;margin-bottom:12px;">
                    <div style="width:26px;height:26px;background:var(--primary);border-radius:50%;color:#fff;font-size:0.72rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><?=$n?></div>
                    <div>
                        <div style="font-size:0.85rem;font-weight:600;"><?=$t?></div>
                        <div style="font-size:0.78rem;color:var(--text-muted);"><?=$d?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
