<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('customer');

$page_title   = 'Book Installation';
$current_page = 'booking';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

$success = false;
$errors  = [];
$step    = (int)($_POST['step'] ?? 1);

// Fetch packages
$pkgStmt = $pdo->query("SELECT * FROM packages WHERE status='active' ORDER BY type, capacity_kw");
$packages = $pkgStmt->fetchAll();

// Pre-select package from URL
$pre_pkg = (int)($_GET['pkg'] ?? 0);
$pre_kw  = (float)($_GET['kw'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_booking'])) {
    $package_id  = (int)($_POST['package_id'] ?? 0);
    $prop_type   = sanitize($_POST['property_type'] ?? 'residential');
    $address     = sanitize($_POST['installation_address'] ?? '');
    $city        = sanitize($_POST['city'] ?? '');
    $state       = sanitize($_POST['state'] ?? '');
    $pincode     = sanitize($_POST['pincode'] ?? '');
    $roof_area   = (float)($_POST['roof_area'] ?? 0);
    $monthly_bill= (float)($_POST['monthly_bill'] ?? 0);
    $pref_date   = $_POST['preferred_date'] ?? '';
    $notes       = sanitize($_POST['special_notes'] ?? '');

    if (empty($address)) $errors[] = 'Installation address is required.';
    if (empty($city))    $errors[] = 'City is required.';
    if (empty($state))   $errors[] = 'State is required.';
    if (empty($pref_date))$errors[]= 'Preferred installation date is required.';

    // Validate date is in future
    if (!empty($pref_date) && strtotime($pref_date) < strtotime('+2 days')) {
        $errors[] = 'Please select a date at least 2 days from today.';
    }

    // Handle image uploads
    $uploaded_images = [];
    if (!empty($_FILES['site_images']['name'][0])) {
        foreach ($_FILES['site_images']['name'] as $k => $name) {
            if (!empty($name)) {
                $file = [
                    'name'     => $name,
                    'tmp_name' => $_FILES['site_images']['tmp_name'][$k],
                    'error'    => $_FILES['site_images']['error'][$k],
                    'size'     => $_FILES['site_images']['size'][$k],
                    'type'     => $_FILES['site_images']['type'][$k],
                ];
                $result = uploadFile($file, UPLOAD_PATH);
                if (is_string($result)) $uploaded_images[] = $result;
            }
        }
    }

    if (empty($errors)) {
        // Estimate cost
        $estimated_cost = 0;
        if ($package_id) {
            $ps = $pdo->prepare("SELECT price FROM packages WHERE id=?");
            $ps->execute([$package_id]);
            $estimated_cost = $ps->fetchColumn() ?: 0;
        }

        $req_num = generateRequestNumber('INST');
        $stmt = $pdo->prepare("INSERT INTO installation_requests
            (customer_id, package_id, request_number, property_type, installation_address, city, state, pincode, roof_area, monthly_bill, preferred_date, special_notes, site_images, estimated_cost)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $uid, $package_id ?: null, $req_num, $prop_type, $address, $city, $state, $pincode,
            $roof_area, $monthly_bill, $pref_date, $notes,
            json_encode($uploaded_images), $estimated_cost
        ]);
        $new_id = $pdo->lastInsertId();

        // Log status
        logStatusChange($pdo, 'installation', $new_id, null, 'pending', $uid, 'Request submitted by customer');

        // Notify customer
        createNotification($pdo, $uid, 'Installation Request Received!',
            "Your installation request {$req_num} has been received. Our team will review it shortly.",
            'success', APP_URL . '/customer/tracking.php?id=' . $new_id);

        // Notify all admins
        $admins = $pdo->query("SELECT id FROM users WHERE role='admin' AND status='active'")->fetchAll();
        foreach ($admins as $admin) {
            createNotification($pdo, $admin['id'], 'New Installation Request',
                "New installation request {$req_num} submitted. Please review and assign.", 'info');
        }

        setFlash('success', "Installation request {$req_num} submitted successfully! We'll contact you within 24 hours.");
        $success = true;
    }
}

$states = ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Delhi','Chandigarh','Ladakh','Jammu & Kashmir'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>📅 Book Solar Installation</h2>
        <p>Complete the form below to request your solar installation</p>
    </div>
    <a href="<?= APP_URL ?>/customer/calculator.php" class="btn btn-outline btn-sm">🧮 Use Calculator First</a>
</div>

<?php showFlash(); ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger alert-dismissible">
    <div><?php foreach ($errors as $e) echo "<div>⚠️ {$e}</div>"; ?></div>
    <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="card" style="border:2px solid var(--accent);background:rgba(16,185,129,0.05);text-align:center;padding:48px 24px;">
    <div style="font-size:4rem;margin-bottom:16px;">🎉</div>
    <h3 style="color:var(--accent);margin-bottom:8px;">Request Submitted Successfully!</h3>
    <p>Our team will review your request and contact you within 24 hours to confirm the installation date.</p>
    <div style="display:flex;gap:12px;justify-content:center;margin-top:24px;">
        <a href="<?= APP_URL ?>/customer/tracking.php" class="btn btn-primary">📊 Track Request</a>
        <a href="<?= APP_URL ?>/customer/dashboard.php" class="btn btn-light">Go to Dashboard</a>
    </div>
</div>
<?php else: ?>

<form method="POST" enctype="multipart/form-data" id="bookingForm">
    <div class="grid-2" style="align-items:start;">
        <!-- Left: Form -->
        <div style="display:flex;flex-direction:column;gap:20px;">
            <!-- Step 1: Select Package -->
            <div class="card">
                <div class="card-header">
                    <h5>☀️ Step 1: Choose a Package</h5>
                    <p>Select the solar package that fits your needs</p>
                </div>
                <div class="card-body">
                    <input type="hidden" name="package_id" id="package_id" value="<?= $pre_pkg ?>">
                    <?php if ($packages): ?>
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <?php foreach ($packages as $pkg):
                            $feats = json_decode($pkg['features'] ?? '[]', true) ?: [];
                            $isSelected = ($pkg['id'] == $pre_pkg);
                        ?>
                        <div class="pkg-option" style="border:2px solid <?= $isSelected ? 'var(--primary)' : 'var(--border)' ?>;border-radius:var(--radius-md);padding:16px 20px;cursor:pointer;transition:all 0.2s;background:<?= $isSelected ? 'var(--primary-light)' : '#fff' ?>;"
                             onclick="selectPackage(<?= $pkg['id'] ?>,'<?= addslashes($pkg['name']) ?>', this)">
                            <div style="display:flex;align-items:center;gap:14px;">
                                <div style="width:44px;height:44px;background:linear-gradient(135deg,var(--secondary),var(--secondary-light));border-radius:var(--radius);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:0.85rem;flex-shrink:0;"><?= $pkg['capacity_kw'] ?>kW</div>
                                <div style="flex:1;">
                                    <div style="font-weight:700;font-size:0.9rem;"><?= htmlspecialchars($pkg['name']) ?></div>
                                    <div style="font-size:0.78rem;color:var(--text-muted);"><?= ucfirst($pkg['type']) ?> • <?= $pkg['panel_count'] ?? ceil($pkg['capacity_kw']*1000/350) ?> panels • <?= $pkg['warranty_years'] ?>yr warranty</div>
                                </div>
                                <div style="text-align:right;flex-shrink:0;">
                                    <div style="font-weight:800;font-size:1rem;color:var(--primary);">₹<?= number_format($pkg['price']) ?></div>
                                    <div style="font-size:0.72rem;color:var(--text-muted);">incl. installation</div>
                                </div>
                                <div class="pkg-check" style="display:<?= $isSelected ? 'flex' : 'none' ?>;width:24px;height:24px;background:var(--primary);border-radius:50%;align-items:center;justify-content:center;color:#fff;font-size:0.8rem;flex-shrink:0;">✓</div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">No packages available. You can still submit a custom request.</div>
                    <?php endif; ?>
                    <div style="margin-top:12px;padding:12px;background:var(--border-light);border-radius:var(--radius);font-size:0.82rem;color:var(--text-muted);">
                        💡 Don't see the right size? Our team will recommend the best option during site visit.
                    </div>
                </div>
            </div>

            <!-- Step 2: Site Details -->
            <div class="card">
                <div class="card-header">
                    <h5>📍 Step 2: Site Information</h5>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Property Type <span class="required">*</span></label>
                        <div class="option-cards" style="grid-template-columns:repeat(3,1fr);">
                            <?php foreach ([['residential','🏠','Residential'],['commercial','🏢','Commercial'],['industrial','🏭','Industrial']] as [$v,$ic,$lb]): ?>
                            <div class="option-card">
                                <input type="radio" name="property_type" id="pt_<?=$v?>" value="<?=$v?>" <?=$v==='residential'?'checked':''?>>
                                <label for="pt_<?=$v?>"><span class="option-icon"><?=$ic?></span><?=$lb?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="installation_address">Full Installation Address <span class="required">*</span></label>
                        <textarea id="installation_address" name="installation_address" class="form-control" rows="2" placeholder="House No., Street, Area..." required><?= htmlspecialchars($_POST['installation_address'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row-3">
                        <div class="form-group">
                            <label for="book_city">City <span class="required">*</span></label>
                            <input type="text" id="book_city" name="city" class="form-control" placeholder="Mumbai" value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="book_state">State <span class="required">*</span></label>
                            <select id="book_state" name="state" class="form-select" required>
                                <option value="">Select State</option>
                                <?php foreach ($states as $s): ?>
                                <option value="<?=$s?>" <?=(($_POST['state']??'')===$s?'selected':'')?>><?=$s?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="pincode">Pincode</label>
                            <input type="text" id="pincode" name="pincode" class="form-control" placeholder="400001" maxlength="6" value="<?= htmlspecialchars($_POST['pincode'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="roof_area">Available Roof Area (sq ft)</label>
                            <input type="number" id="roof_area" name="roof_area" class="form-control" placeholder="500" min="0" value="<?= htmlspecialchars($_POST['roof_area'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="monthly_bill_b">Current Monthly Bill (₹)</label>
                            <input type="number" id="monthly_bill_b" name="monthly_bill" class="form-control" placeholder="3000" min="0" value="<?= htmlspecialchars($_POST['monthly_bill'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 3: Schedule + Images -->
            <div class="card">
                <div class="card-header">
                    <h5>📸 Step 3: Date & Site Images</h5>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="preferred_date">Preferred Installation Date <span class="required">*</span></label>
                        <input type="date" id="preferred_date" name="preferred_date" class="form-control"
                               min="<?= date('Y-m-d', strtotime('+2 days')) ?>"
                               value="<?= htmlspecialchars($_POST['preferred_date'] ?? '') ?>" required>
                        <div class="form-hint">Please select a date at least 2 days from today</div>
                    </div>

                    <div class="form-group">
                        <label>Upload Site Photos (Optional)</label>
                        <div class="file-upload file-upload-zone" data-preview="imagePreview" onclick="document.getElementById('site_images').click()">
                            <span class="upload-icon">📷</span>
                            <p><strong>Click to upload</strong> or drag & drop site photos</p>
                            <p style="font-size:0.78rem;margin-top:4px;">JPG, PNG, GIF up to 5MB each (max 5 images)</p>
                            <input type="file" id="site_images" name="site_images[]" multiple accept="image/*" onchange="previewImages(this)">
                        </div>
                        <div id="imagePreview" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;"></div>
                    </div>

                    <div class="form-group">
                        <label for="special_notes">Special Notes / Requirements</label>
                        <textarea id="special_notes" name="special_notes" class="form-control" rows="3" placeholder="Any specific requirements, access issues, or additional information..."><?= htmlspecialchars($_POST['special_notes'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <button type="submit" name="submit_booking" class="btn btn-primary btn-block btn-xl">
                ✅ Submit Installation Request
            </button>
        </div>

        <!-- Right: Summary -->
        <div>
            <div class="card" style="position:sticky;top:88px;">
                <div class="card-header" style="background:var(--secondary);margin:-1px -1px 0;">
                    <h5 style="color:#fff;">📋 Booking Summary</h5>
                </div>
                <div class="card-body">
                    <div id="summaryPkg" style="margin-bottom:16px;padding:12px;background:var(--primary-light);border-radius:var(--radius);<?= $pre_pkg ? '' : 'display:none;' ?>">
                        <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:4px;">Selected Package</div>
                        <div id="summaryPkgName" style="font-weight:700;color:var(--text);">
                            <?php if ($pre_pkg): foreach ($packages as $p): if ($p['id'] == $pre_pkg): echo htmlspecialchars($p['name']); endif; endforeach; endif; ?>
                        </div>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:12px;font-size:0.875rem;">
                        <?php
                        $summary_items = [
                            ['🏠','Property Type','Residential (default)'],
                            ['📍','Location','To be filled'],
                            ['📅','Preferred Date','To be selected'],
                            ['⚡','Estimated Capacity','Based on package'],
                            ['💰','Estimated Cost','Based on package'],
                        ];
                        foreach ($summary_items as [$ic,$lb,$df]):
                        ?>
                        <div style="display:flex;gap:10px;padding-bottom:10px;border-bottom:1px solid var(--border-light);">
                            <span style="font-size:1rem;"><?=$ic?></span>
                            <div>
                                <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;"><?=$lb?></div>
                                <div style="font-weight:500;color:var(--text);"><?=$df?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="divider"></div>

                    <div style="font-size:0.82rem;color:var(--text-muted);line-height:1.6;">
                        <div style="font-weight:700;color:var(--text);margin-bottom:8px;">What happens next?</div>
                        <div>✅ Request received & reviewed (24 hours)</div>
                        <div>📞 Our team will call to confirm details</div>
                        <div>👷 Technician assigned for site survey</div>
                        <div>📅 Installation scheduled as per your date</div>
                        <div>⚡ System commissioned & handover</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
<?php endif; ?>

<script>
function selectPackage(id, name, el) {
    document.getElementById('package_id').value = id;
    document.querySelectorAll('.pkg-option').forEach(o => {
        o.style.borderColor = 'var(--border)';
        o.style.background  = '#fff';
        o.querySelector('.pkg-check').style.display = 'none';
    });
    el.style.borderColor = 'var(--primary)';
    el.style.background  = 'var(--primary-light)';
    el.querySelector('.pkg-check').style.display = 'flex';

    const box = document.getElementById('summaryPkg');
    document.getElementById('summaryPkgName').textContent = name;
    box.style.display = 'block';
}

function previewImages(input) {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    Array.from(input.files).forEach(file => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = e => {
            const wrap = document.createElement('div');
            wrap.style.cssText = 'position:relative;display:inline-block;';
            wrap.innerHTML = `<img src="${e.target.result}" style="width:80px;height:80px;object-fit:cover;border-radius:8px;border:2px solid var(--border);">`;
            preview.appendChild(wrap);
        };
        reader.readAsDataURL(file);
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
