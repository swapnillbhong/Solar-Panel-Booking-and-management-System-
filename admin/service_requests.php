<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$page_title   = 'Service Requests';
$current_page = 'service_requests';
$layout       = 'dashboard';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $req_id     = (int)$_POST['request_id'];
    $new_status = sanitize($_POST['new_status']);
    $notes      = sanitize($_POST['admin_notes'] ?? '');

    if ($req_id > 0) {
        $old = $pdo->prepare("SELECT status, customer_id, request_number FROM service_requests WHERE id=?");
        $old->execute([$req_id]);
        $row = $old->fetch();
        if ($row) {
            $upd = $pdo->prepare("UPDATE service_requests SET status=?, updated_at=NOW() WHERE id=?");
            $upd->execute([$new_status, $req_id]);
            if ($notes) {
                $pdo->prepare("UPDATE service_requests SET technician_notes=? WHERE id=?")->execute([$notes, $req_id]);
            }
            logStatusChange($pdo, 'service', $req_id, $row['status'], $new_status, $_SESSION['user_id'], $notes);
            createNotification($pdo, $row['customer_id'], 'Service Update', "Your service request {$row['request_number']} is now ".ucfirst(str_replace('_',' ',$new_status)).".", 'info', APP_URL.'/customer/tracking.php?type=service&id='.$req_id);
            setFlash('success', 'Service request updated.');
        }
    }
    redirect(APP_URL . '/admin/service_requests.php');
}

// Filters
$status_filter  = $_GET['status'] ?? 'all';
$urgency_filter = $_GET['urgency'] ?? 'all';
$type_filter    = $_GET['type'] ?? 'all';
$search         = sanitize($_GET['search'] ?? '');
$detail_id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Tab counts
$tab_counts = [];
foreach (['all','pending','assigned','in_progress','completed','cancelled'] as $s) {
    if ($s === 'all') $c = $pdo->query("SELECT COUNT(*) FROM service_requests")->fetchColumn();
    else { $c = $pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE status=?"); $c->execute([$s]); $c = $c->fetchColumn(); }
    $tab_counts[$s] = $c;
}

// Build query
$where = '1=1'; $params = [];
if ($status_filter !== 'all')  { $where .= " AND sr.status=?";   $params[] = $status_filter; }
if ($urgency_filter !== 'all') { $where .= " AND sr.urgency=?";  $params[] = $urgency_filter; }
if ($type_filter !== 'all')    { $where .= " AND sr.service_type=?"; $params[] = $type_filter; }
if ($search)                   { $where .= " AND (sr.request_number LIKE ? OR u.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("SELECT sr.*, u.name as customer_name, u.phone as customer_phone, t.name as tech_name FROM service_requests sr JOIN users u ON sr.customer_id=u.id LEFT JOIN users t ON sr.assigned_technician=t.id WHERE $where ORDER BY FIELD(sr.urgency,'emergency','high','medium','low'), sr.created_at DESC");
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Detail
$detail = null;
if ($detail_id) {
    $dStmt = $pdo->prepare("SELECT sr.*, u.name as customer_name, u.phone as customer_phone, u.email as customer_email, t.name as tech_name, ir.request_number as inst_number FROM service_requests sr JOIN users u ON sr.customer_id=u.id LEFT JOIN users t ON sr.assigned_technician=t.id LEFT JOIN installation_requests ir ON sr.installation_id=ir.id WHERE sr.id=?");
    $dStmt->execute([$detail_id]);
    $detail = $dStmt->fetch();
}

// Available technicians for assign dropdown
$techs = $pdo->query("SELECT u.id, u.name, tp.availability, tp.specialization FROM users u JOIN technician_profiles tp ON u.id=tp.user_id WHERE u.status='active' ORDER BY tp.availability='available' DESC, u.name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Service Requests</h2>
        <p>Manage all maintenance and service jobs</p>
    </div>
</div>

<?php showFlash(); ?>

<?php if ($detail): ?>
<!-- Detail View -->
<div style="margin-bottom:16px;"><a href="<?= APP_URL ?>/admin/service_requests.php" class="btn btn-outline btn-sm">← Back to List</a></div>
<div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start;">
    <div class="card">
        <div class="card-header">
            <div>
                <h5><?= htmlspecialchars($detail['request_number'] ?? '#'.$detail['id']) ?></h5>
                <p><?= getServiceTypeLabel($detail['service_type']) ?> — <?= htmlspecialchars($detail['customer_name']) ?></p>
            </div>
            <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-end;">
                <?= getStatusBadge($detail['status']) ?>
                <?= getUrgencyBadge($detail['urgency']) ?>
            </div>
        </div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
                <?php $fields = [['Customer', $detail['customer_name']], ['Email', $detail['customer_email']], ['Phone', $detail['customer_phone'] ?? '—'], ['Service Type', getServiceTypeLabel($detail['service_type'])], ['Urgency', ucfirst($detail['urgency'])], ['Preferred Date', $detail['preferred_date'] ? date('d M Y', strtotime($detail['preferred_date'])) : '—'], ['Technician', $detail['tech_name'] ?? 'Unassigned'], ['Installation Ref', $detail['inst_number'] ?? '—'], ['Cost Charged', $detail['cost'] ? '₹'.number_format($detail['cost']) : '—'], ['Booking Date', date('d M Y', strtotime($detail['created_at']))]]; ?>
                <?php foreach ($fields as [$l, $v]): ?>
                <div style="background:var(--bg-secondary);padding:12px;border-radius:var(--radius-sm);">
                    <div style="font-size:0.72rem;color:var(--text-muted);font-weight:600;text-transform:uppercase;"><?= $l ?></div>
                    <div style="font-size:0.875rem;font-weight:600;"><?= htmlspecialchars(strip_tags($v) ? $v : '—') ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($detail['description']): ?>
            <div style="padding:12px 16px;background:rgba(245,158,11,0.06);border-left:3px solid var(--primary);border-radius:var(--radius-sm);margin-bottom:12px;">
                <div style="font-size:0.75rem;color:var(--primary);font-weight:700;margin-bottom:4px;">ISSUE DESCRIPTION</div>
                <div style="font-size:0.875rem;"><?= htmlspecialchars($detail['description']) ?></div>
            </div>
            <?php endif; ?>
            <?php if ($detail['technician_notes']): ?>
            <div style="padding:12px 16px;background:rgba(16,185,129,0.06);border-left:3px solid var(--accent);border-radius:var(--radius-sm);">
                <div style="font-size:0.75rem;color:var(--accent);font-weight:700;margin-bottom:4px;">TECHNICIAN NOTES</div>
                <div style="font-size:0.875rem;"><?= htmlspecialchars($detail['technician_notes']) ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:16px;">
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
                            <?php foreach (['pending','assigned','in_progress','completed','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $detail['status'] === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Notes</label>
                        <textarea name="admin_notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">Update</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <?php
        $histStmt = $pdo->prepare("SELECT sh.*, u.name as by_name FROM status_history sh LEFT JOIN users u ON sh.changed_by=u.id WHERE sh.request_type='service' AND sh.request_id=? ORDER BY sh.created_at DESC");
        $histStmt->execute([$detail_id]);
        $hist = $histStmt->fetchAll();
        if ($hist): ?>
        <div class="card">
            <div class="card-header"><h5>Status History</h5></div>
            <div class="card-body" style="padding:8px 0;">
                <?php foreach ($hist as $h): ?>
                <div style="padding:8px 16px;border-bottom:1px solid var(--border-light);font-size:0.8rem;">
                    <div><?= htmlspecialchars($h['old_status'] ?? 'New') ?> → <strong><?= ucfirst(str_replace('_',' ',$h['new_status'])) ?></strong></div>
                    <div style="color:var(--text-muted);font-size:0.73rem;"><?= timeAgo($h['created_at']) ?> by <?= htmlspecialchars($h['by_name'] ?? 'System') ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- List View -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
    <?php $tabs = ['all'=>'All','pending'=>'Pending','assigned'=>'Assigned','in_progress'=>'In Progress','completed'=>'Completed','cancelled'=>'Cancelled'];
    foreach ($tabs as $v => $l):
        $active = $status_filter === $v; ?>
    <a href="?status=<?= $v ?>&urgency=<?= $urgency_filter ?>&type=<?= $type_filter ?><?= $search ? '&search='.urlencode($search) : '' ?>"
       style="padding:7px 14px;border-radius:20px;font-size:0.78rem;font-weight:600;text-decoration:none;border:1.5px solid <?= $active ? 'var(--primary)' : 'var(--border)' ?>;background:<?= $active ? 'var(--primary)' : '#fff' ?>;color:<?= $active ? '#fff' : 'var(--text-muted)' ?>;">
        <?= $l ?> (<?= $tab_counts[$v] ?>)
    </a>
    <?php endforeach; ?>
</div>

<form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Request # or customer..." style="max-width:280px;">
    <select name="urgency" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="all">All Urgency</option>
        <?php foreach (['emergency','high','medium','low'] as $u): ?>
        <option value="<?= $u ?>" <?= $urgency_filter===$u?'selected':'' ?>><?= ucfirst($u) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="type" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="all">All Types</option>
        <?php foreach (['cleaning','repair','battery_replacement','annual_maintenance','inspection','wiring','inverter_service','other'] as $t): ?>
        <option value="<?= $t ?>" <?= $type_filter===$t?'selected':'' ?>><?= getServiceTypeLabel($t) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <?php if ($search || $urgency_filter !== 'all' || $type_filter !== 'all'): ?><a href="?status=<?= $status_filter ?>" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
</form>

<?php if ($requests): ?>
<div class="card">
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead><tr><th>Request #</th><th>Customer</th><th>Type</th><th>Urgency</th><th>Status</th><th>Technician</th><th>Date</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($requests as $r): ?>
                <tr>
                    <td><strong style="color:var(--primary);"><?= htmlspecialchars($r['request_number'] ?? '#'.$r['id']) ?></strong></td>
                    <td><?= htmlspecialchars($r['customer_name']) ?><br><small style="color:var(--text-muted);"><?= htmlspecialchars($r['customer_phone'] ?? '') ?></small></td>
                    <td><?= getServiceTypeLabel($r['service_type']) ?></td>
                    <td><?= getUrgencyBadge($r['urgency']) ?></td>
                    <td><?= getStatusBadge($r['status']) ?></td>
                    <td><?= $r['tech_name'] ? htmlspecialchars($r['tech_name']) : '<span style="color:var(--text-muted);">Unassigned</span>' ?></td>
                    <td style="font-size:0.8rem;color:var(--text-muted);"><?= date('d M', strtotime($r['created_at'])) ?></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="?id=<?= $r['id'] ?>" class="btn btn-outline btn-sm" style="font-size:0.73rem;">View</a>
                            <?php if ($r['status'] === 'pending'): ?>
                            <a href="<?= APP_URL ?>/admin/assign_technician.php?svc_id=<?= $r['id'] ?>" class="btn btn-primary btn-sm" style="font-size:0.73rem;">Assign</a>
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
<div class="card"><div class="card-body"><div class="empty-state"><span class="empty-icon">🔧</span><h4>No service requests found</h4><p><?= $search ? 'No results match your search.' : 'No requests yet.' ?></p></div></div></div>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
