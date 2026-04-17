<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$page_title   = 'Installation Requests';
$current_page = 'requests';
$layout       = 'dashboard';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $req_id     = (int)$_POST['request_id'];
    $new_status = sanitize($_POST['new_status']);
    $notes      = sanitize($_POST['admin_notes'] ?? '');

    $allowed = ['pending','reviewing','assigned','in_progress','completed','cancelled'];
    if (in_array($new_status, $allowed) && $req_id > 0) {
        $old = $pdo->prepare("SELECT status, customer_id, request_number FROM installation_requests WHERE id=?");
        $old->execute([$req_id]);
        $row = $old->fetch();
        if ($row) {
            $upd = $pdo->prepare("UPDATE installation_requests SET status=?, admin_notes=?, updated_at=NOW() WHERE id=?");
            $upd->execute([$new_status, $notes, $req_id]);
            logStatusChange($pdo, 'installation', $req_id, $row['status'], $new_status, $_SESSION['user_id'], $notes);
            createNotification($pdo, $row['customer_id'], 'Installation Update', "Your request {$row['request_number']} status changed to ".ucfirst(str_replace('_',' ',$new_status)).".", 'info', APP_URL.'/customer/tracking.php?id='.$req_id);
            setFlash('success', 'Status updated successfully.');
        }
    }
    redirect(APP_URL . '/admin/requests.php');
}

// Filters
$status_filter = $_GET['status'] ?? 'all';
$search        = sanitize($_GET['search'] ?? '');
$detail_id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Count tabs
$tab_counts = [];
foreach (['all','pending','reviewing','assigned','in_progress','completed','cancelled'] as $s) {
    if ($s === 'all') { $c = $pdo->query("SELECT COUNT(*) FROM installation_requests")->fetchColumn(); }
    else              { $c = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE status=?"); $c->execute([$s]); $c = $c->fetchColumn(); }
    $tab_counts[$s] = $c;
}

// Fetch requests
$where = '1=1'; $params = [];
if ($status_filter !== 'all') { $where .= " AND ir.status=?"; $params[] = $status_filter; }
if ($search) { $where .= " AND (ir.request_number LIKE ? OR u.name LIKE ? OR ir.city LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("SELECT ir.*, u.name as customer_name, u.phone as customer_phone, p.name as pkg_name, t.name as tech_name FROM installation_requests ir JOIN users u ON ir.customer_id=u.id LEFT JOIN packages p ON ir.package_id=p.id LEFT JOIN users t ON ir.assigned_technician=t.id WHERE $where ORDER BY ir.created_at DESC");
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Detail view
$detail = null;
if ($detail_id) {
    $dStmt = $pdo->prepare("SELECT ir.*, u.name as customer_name, u.phone as customer_phone, u.email as customer_email, p.name as pkg_name, p.capacity_kw, t.name as tech_name FROM installation_requests ir JOIN users u ON ir.customer_id=u.id LEFT JOIN packages p ON ir.package_id=p.id LEFT JOIN users t ON ir.assigned_technician=t.id WHERE ir.id=?");
    $dStmt->execute([$detail_id]);
    $detail = $dStmt->fetch();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Installation Requests</h2>
        <p>Manage all solar installation bookings</p>
    </div>
    <a href="<?= APP_URL ?>/admin/assign_technician.php" class="btn btn-primary btn-sm">👷 Assign Technicians</a>
</div>

<?php showFlash(); ?>

<?php if ($detail): ?>
<!-- Detail View -->
<div style="margin-bottom:16px;">
    <a href="<?= APP_URL ?>/admin/requests.php" class="btn btn-outline btn-sm">← Back to List</a>
</div>
<div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start;">
    <div class="card">
        <div class="card-header">
            <div>
                <h5><?= htmlspecialchars($detail['request_number'] ?? '#'.$detail['id']) ?></h5>
                <p><?= htmlspecialchars($detail['customer_name']) ?> — <?= htmlspecialchars($detail['city'] ?? '') ?></p>
            </div>
            <?= getStatusBadge($detail['status']) ?>
        </div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
                <?php $fields = [['Customer', $detail['customer_name']], ['Email', $detail['customer_email']], ['Phone', $detail['customer_phone'] ?? '—'], ['Package', $detail['pkg_name'].' ('.($detail['capacity_kw']).' kW)'], ['Property Type', ucfirst($detail['property_type'])], ['Address', $detail['installation_address']], ['City', $detail['city'].', '.$detail['state'].' '.$detail['pincode']], ['Preferred Date', $detail['preferred_date'] ? date('d M Y', strtotime($detail['preferred_date'])) : '—'], ['Est. Cost', $detail['estimated_cost'] ? '₹'.number_format($detail['estimated_cost']) : '—'], ['Actual Cost', $detail['actual_cost'] ? '₹'.number_format($detail['actual_cost']) : '—'], ['Technician', $detail['tech_name'] ?? 'Not assigned'], ['Booking Date', date('d M Y', strtotime($detail['created_at']))]]; ?>
                <?php foreach ($fields as [$l, $v]): ?>
                <div style="background:var(--bg-secondary);padding:12px;border-radius:var(--radius-sm);">
                    <div style="font-size:0.72rem;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-bottom:4px;"><?= $l ?></div>
                    <div style="font-size:0.875rem;font-weight:600;color:var(--text);"><?= htmlspecialchars($v ?? '—') ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($detail['special_notes']): ?>
            <div style="padding:12px 16px;background:rgba(245,158,11,0.06);border-radius:var(--radius-sm);border-left:3px solid var(--primary);margin-bottom:16px;">
                <div style="font-size:0.75rem;color:var(--primary);font-weight:700;margin-bottom:4px;">CUSTOMER NOTES</div>
                <div style="font-size:0.875rem;"><?= htmlspecialchars($detail['special_notes']) ?></div>
            </div>
            <?php endif; ?>
            <?php
            // Site images
            if ($detail['site_images']) {
                $imgs = json_decode($detail['site_images'], true) ?? [];
                if ($imgs): ?>
            <div><div style="font-size:0.78rem;font-weight:700;color:var(--text-muted);margin-bottom:10px;text-transform:uppercase;">Site Images</div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <?php foreach ($imgs as $img): ?>
                <a href="<?= UPLOAD_URL . $img ?>" target="_blank"><img src="<?= UPLOAD_URL . $img ?>" style="width:80px;height:60px;object-fit:cover;border-radius:var(--radius-sm);border:2px solid var(--border);"></a>
                <?php endforeach; ?>
            </div></div>
            <?php endif; } ?>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:16px;">
        <!-- Update Status -->
        <?php if (!in_array($detail['status'], ['completed','cancelled'])): ?>
        <div class="card">
            <div class="card-header"><h5>Update Status</h5></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="update_status" value="1">
                    <input type="hidden" name="request_id" value="<?= $detail['id'] ?>">
                    <div class="form-group">
                        <label class="form-label">New Status</label>
                        <select name="new_status" class="form-control">
                            <?php foreach (['pending','reviewing','assigned','in_progress','completed','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $detail['status'] === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Admin Notes</label>
                        <textarea name="admin_notes" class="form-control" rows="3"><?= htmlspecialchars($detail['admin_notes'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">Update Status</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Status History -->
        <?php
        $histStmt = $pdo->prepare("SELECT sh.*, u.name as by_name FROM status_history sh LEFT JOIN users u ON sh.changed_by=u.id WHERE sh.request_type='installation' AND sh.request_id=? ORDER BY sh.created_at DESC");
        $histStmt->execute([$detail['id']]);
        $hist = $histStmt->fetchAll();
        if ($hist): ?>
        <div class="card">
            <div class="card-header"><h5>Status History</h5></div>
            <div class="card-body" style="padding:8px 0;">
                <?php foreach ($hist as $h): ?>
                <div style="padding:8px 16px;border-bottom:1px solid var(--border-light);font-size:0.8rem;">
                    <div><?= htmlspecialchars($h['old_status'] ?? 'New') ?> → <strong><?= ucfirst(str_replace('_',' ',$h['new_status'])) ?></strong></div>
                    <div style="color:var(--text-muted);font-size:0.75rem;"><?= timeAgo($h['created_at']) ?> by <?= htmlspecialchars($h['by_name'] ?? 'System') ?></div>
                    <?php if ($h['notes']): ?><div style="color:var(--text-muted);font-size:0.75rem;"><?= htmlspecialchars(substr($h['notes'],0,80)) ?></div><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- List View -->
<!-- Tabs -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
    <?php $tabs = ['all'=>'All','pending'=>'Pending','reviewing'=>'Reviewing','assigned'=>'Assigned','in_progress'=>'In Progress','completed'=>'Completed','cancelled'=>'Cancelled'];
    foreach ($tabs as $v => $l):
        $active = $status_filter === $v; ?>
    <a href="?status=<?= $v ?><?= $search ? '&search='.urlencode($search) : '' ?>"
       style="padding:7px 14px;border-radius:20px;font-size:0.78rem;font-weight:600;text-decoration:none;border:1.5px solid <?= $active ? 'var(--primary)' : 'var(--border)' ?>;background:<?= $active ? 'var(--primary)' : '#fff' ?>;color:<?= $active ? '#fff' : 'var(--text-muted)' ?>;">
        <?= $l ?> (<?= $tab_counts[$v] ?>)
    </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<form method="GET" style="display:flex;gap:10px;margin-bottom:20px;">
    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search by request #, customer, city..." style="max-width:400px;">
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($search): ?><a href="?status=<?= $status_filter ?>" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
</form>

<!-- Table -->
<?php if ($requests): ?>
<div class="card">
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead><tr><th>Request #</th><th>Customer</th><th>Package</th><th>City</th><th>Status</th><th>Technician</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($requests as $r): ?>
                <tr>
                    <td><strong style="color:var(--primary);"><?= htmlspecialchars($r['request_number'] ?? '#'.$r['id']) ?></strong></td>
                    <td><?= htmlspecialchars($r['customer_name']) ?><br><small style="color:var(--text-muted);"><?= htmlspecialchars($r['customer_phone'] ?? '') ?></small></td>
                    <td><?= htmlspecialchars($r['pkg_name'] ?? 'Custom') ?></td>
                    <td><?= htmlspecialchars($r['city'] ?? '—') ?></td>
                    <td><?= getStatusBadge($r['status']) ?></td>
                    <td><?= $r['tech_name'] ? htmlspecialchars($r['tech_name']) : '<span style="color:var(--text-muted);">Unassigned</span>' ?></td>
                    <td style="font-size:0.8rem;color:var(--text-muted);"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="?id=<?= $r['id'] ?>" class="btn btn-outline btn-sm" style="font-size:0.73rem;">View</a>
                            <?php if ($r['status'] === 'pending'): ?>
                            <a href="<?= APP_URL ?>/admin/assign_technician.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-sm" style="font-size:0.73rem;">Assign</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card"><div class="card-body"><div class="empty-state"><span class="empty-icon">☀️</span><h4>No requests found</h4><p><?= $search ? 'No results match.' : 'No installation requests yet.' ?></p></div></div></div>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
