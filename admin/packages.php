<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$page_title   = 'Manage Packages';
$current_page = 'packages';
$layout       = 'dashboard';

// Handle Delete
if (isset($_GET['delete']) && (int)$_GET['delete'] > 0) {
    $pdo->prepare("UPDATE packages SET status='inactive' WHERE id=?")->execute([(int)$_GET['delete']]);
    setFlash('success', 'Package deactivated.');
    redirect(APP_URL . '/admin/packages.php');
}

// Handle Activate
if (isset($_GET['activate']) && (int)$_GET['activate'] > 0) {
    $pdo->prepare("UPDATE packages SET status='active' WHERE id=?")->execute([(int)$_GET['activate']]);
    setFlash('success', 'Package activated.');
    redirect(APP_URL . '/admin/packages.php');
}

// Handle Create / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pkg_id     = (int)($_POST['package_id'] ?? 0);
    $name       = sanitize($_POST['name']);
    $type       = sanitize($_POST['type']);
    $cap        = (float)$_POST['capacity_kw'];
    $price      = (float)$_POST['price'];
    $monthly_gen = (float)$_POST['monthly_generation_kwh'];
    $ann_sav    = (float)$_POST['annual_savings'];
    $warranty   = (int)$_POST['warranty_years'];
    $panels     = (int)$_POST['panel_count'];
    $desc       = sanitize($_POST['description'] ?? '');
    $features   = sanitize($_POST['features_raw'] ?? '');
    $features_json = json_encode(array_filter(array_map('trim', explode("\n", $features))));
    $status_val = sanitize($_POST['status'] ?? 'active');

    $errors = [];
    if (empty($name)) $errors[] = 'Package name is required.';
    if ($cap <= 0)    $errors[] = 'Capacity must be positive.';
    if ($price <= 0)  $errors[] = 'Price must be positive.';

    if (empty($errors)) {
        if ($pkg_id > 0) {
            $pdo->prepare("UPDATE packages SET name=?,type=?,capacity_kw=?,price=?,monthly_generation_kwh=?,annual_savings=?,warranty_years=?,panel_count=?,description=?,features=?,status=? WHERE id=?")->execute([$name,$type,$cap,$price,$monthly_gen,$ann_sav,$warranty,$panels,$desc,$features_json,$status_val,$pkg_id]);
            setFlash('success', 'Package updated successfully!');
        } else {
            $pdo->prepare("INSERT INTO packages (name,type,capacity_kw,price,monthly_generation_kwh,annual_savings,warranty_years,panel_count,description,features,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)")->execute([$name,$type,$cap,$price,$monthly_gen,$ann_sav,$warranty,$panels,$desc,$features_json,$status_val]);
            setFlash('success', 'Package created successfully!');
        }
        redirect(APP_URL . '/admin/packages.php');
    }
}

// Edit mode
$edit_pkg = null;
if (isset($_GET['edit'])) {
    $eStmt = $pdo->prepare("SELECT * FROM packages WHERE id=?");
    $eStmt->execute([(int)$_GET['edit']]);
    $edit_pkg = $eStmt->fetch();
}

// Fetch all packages
$packages = $pdo->query("SELECT p.*, (SELECT COUNT(*) FROM installation_requests WHERE package_id=p.id) as install_count FROM packages p ORDER BY p.status='active' DESC, p.type, p.capacity_kw")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Manage Packages</h2>
        <p>Create and manage solar installation packages</p>
    </div>
    <button class="btn btn-primary btn-sm" onclick="document.getElementById('packageForm').style.display='flex'">+ New Package</button>
</div>

<?php showFlash(); ?>
<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>

<!-- Package Form Modal -->
<div id="packageForm" style="display:<?= ($edit_pkg || !empty($errors)) ? 'flex' : 'none' ?>;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:flex-start;justify-content:center;padding:20px;overflow-y:auto;">
    <div style="background:#fff;border-radius:var(--radius-lg);padding:32px;width:100%;max-width:640px;margin:auto;box-shadow:var(--shadow-xl);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
            <h4 style="font-weight:700;"><?= $edit_pkg ? 'Edit Package' : 'Create New Package' ?></h4>
            <button type="button" onclick="document.getElementById('packageForm').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;color:var(--text-muted);">&times;</button>
        </div>
        <form method="POST">
            <?php if ($edit_pkg): ?>
            <input type="hidden" name="package_id" value="<?= $edit_pkg['id'] ?>">
            <?php endif; ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Package Name *</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($edit_pkg['name'] ?? '') ?>" placeholder="e.g. Solar Basic 3kW" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Type *</label>
                    <select name="type" class="form-control" required>
                        <option value="residential" <?= ($edit_pkg['type'] ?? '') === 'residential' ? 'selected' : '' ?>>Residential</option>
                        <option value="commercial"  <?= ($edit_pkg['type'] ?? '') === 'commercial'  ? 'selected' : '' ?>>Commercial</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Capacity (kW) *</label>
                    <input type="number" name="capacity_kw" class="form-control" step="0.5" min="0.5" value="<?= $edit_pkg['capacity_kw'] ?? '' ?>" placeholder="e.g. 3" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Price (₹) *</label>
                    <input type="number" name="price" class="form-control" step="1000" min="0" value="<?= $edit_pkg['price'] ?? '' ?>" placeholder="e.g. 180000" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Monthly Generation (kWh)</label>
                    <input type="number" name="monthly_generation_kwh" class="form-control" step="1" min="0" value="<?= $edit_pkg['monthly_generation_kwh'] ?? '' ?>" placeholder="e.g. 360">
                </div>
                <div class="form-group">
                    <label class="form-label">Annual Savings (₹)</label>
                    <input type="number" name="annual_savings" class="form-control" step="100" min="0" value="<?= $edit_pkg['annual_savings'] ?? '' ?>" placeholder="e.g. 30000">
                </div>
                <div class="form-group">
                    <label class="form-label">Warranty (Years)</label>
                    <input type="number" name="warranty_years" class="form-control" min="1" max="50" value="<?= $edit_pkg['warranty_years'] ?? 10 ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Panel Count</label>
                    <input type="number" name="panel_count" class="form-control" min="1" value="<?= $edit_pkg['panel_count'] ?? '' ?>" placeholder="e.g. 9">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Brief description..."><?= htmlspecialchars($edit_pkg['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Features (one per line)</label>
                    <textarea name="features_raw" class="form-control" rows="4" placeholder="MNRE approved panels&#10;5-year installation warranty&#10;Free site inspection&#10;24/7 support"><?php
                        if ($edit_pkg && $edit_pkg['features']) {
                            $feats = json_decode($edit_pkg['features'], true) ?? [];
                            echo htmlspecialchars(implode("\n", $feats));
                        }
                    ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="active"   <?= ($edit_pkg['status'] ?? 'active') === 'active'   ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($edit_pkg['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:16px;">
                <button type="button" onclick="document.getElementById('packageForm').style.display='none'" class="btn btn-outline btn-sm">Cancel</button>
                <button type="submit" class="btn btn-primary"><?= $edit_pkg ? 'Update Package' : 'Create Package' ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Packages Grid -->
<?php if ($packages): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;">
    <?php foreach ($packages as $pkg):
        $feats = json_decode($pkg['features'] ?? '[]', true) ?? [];
    ?>
    <div class="card" style="<?= $pkg['status'] === 'inactive' ? 'opacity:0.6;' : '' ?>">
        <div style="padding:20px 24px 0;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
                <div>
                    <div style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--primary);margin-bottom:4px;"><?= ucfirst($pkg['type']) ?></div>
                    <h5 style="font-size:1rem;font-weight:700;color:var(--text);margin:0;"><?= htmlspecialchars($pkg['name']) ?></h5>
                </div>
                <div style="display:flex;flex-direction:column;gap:4px;align-items:flex-end;">
                    <?= getStatusBadge($pkg['status']) ?>
                    <span style="font-size:0.7rem;color:var(--text-muted);"><?= $pkg['install_count'] ?> installs</span>
                </div>
            </div>
            <div style="font-size:1.5rem;font-weight:800;color:var(--primary);margin-bottom:4px;">₹<?= number_format($pkg['price']) ?></div>
            <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:14px;">
                <?= $pkg['capacity_kw'] ?> kW • <?= $pkg['panel_count'] ?? '—' ?> panels • <?= $pkg['warranty_years'] ?>yr warranty
            </div>
        </div>
        <?php if ($feats): ?>
        <div style="padding:0 24px;margin-bottom:14px;">
            <?php foreach (array_slice($feats, 0, 4) as $f): ?>
            <div style="font-size:0.78rem;color:var(--text-muted);padding:3px 0;display:flex;gap:6px;">
                <span style="color:var(--accent);">✓</span> <?= htmlspecialchars($f) ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div style="padding:14px 24px;border-top:1px solid var(--border);display:flex;gap:8px;justify-content:flex-end;">
            <a href="?edit=<?= $pkg['id'] ?>" class="btn btn-outline btn-sm" style="font-size:0.78rem;">Edit</a>
            <?php if ($pkg['status'] === 'active'): ?>
            <a href="?delete=<?= $pkg['id'] ?>" class="btn btn-sm" style="font-size:0.78rem;background:#fef2f2;color:var(--danger);border:1.5px solid #fca5a5;" onclick="return confirm('Deactivate this package?')">Deactivate</a>
            <?php else: ?>
            <a href="?activate=<?= $pkg['id'] ?>" class="btn btn-sm" style="font-size:0.78rem;background:rgba(16,185,129,0.08);color:var(--accent);border:1.5px solid rgba(16,185,129,0.3);">Activate</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="card"><div class="card-body"><div class="empty-state"><span class="empty-icon">📦</span><h4>No packages yet</h4><p>Create your first solar package.</p><button class="btn btn-primary btn-sm" onclick="document.getElementById('packageForm').style.display='flex'">+ Create Package</button></div></div></div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
