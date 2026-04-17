<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('technician');

$page_title   = 'Service Jobs';
$current_page = 'service_jobs';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

// Filters
$status_filter  = $_GET['status'] ?? 'all';
$urgency_filter = $_GET['urgency'] ?? 'all';
$search         = sanitize($_GET['search'] ?? '');

$where  = "sr.assigned_technician = ?";
$params = [$uid];
if ($status_filter !== 'all') {
    $where  .= " AND sr.status = ?";
    $params[] = $status_filter;
}
if ($urgency_filter !== 'all') {
    $where  .= " AND sr.urgency = ?";
    $params[] = $urgency_filter;
}
if ($search) {
    $where  .= " AND (sr.request_number LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}

$stmt = $pdo->prepare("SELECT sr.*, u.name as customer_name, u.phone as customer_phone, ir.request_number as inst_number FROM service_requests sr JOIN users u ON sr.customer_id=u.id LEFT JOIN installation_requests ir ON sr.installation_id=ir.id WHERE $where ORDER BY FIELD(sr.urgency,'emergency','high','medium','low'), FIELD(sr.status,'in_progress','assigned','completed','cancelled'), sr.preferred_date ASC");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

// Counts
$counts = [];
foreach (['all','assigned','in_progress','completed','cancelled'] as $s) {
    if ($s === 'all') { $c = $pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE assigned_technician=?"); $c->execute([$uid]); }
    else              { $c = $pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE assigned_technician=? AND status=?"); $c->execute([$uid, $s]); }
    $counts[$s] = $c->fetchColumn();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>My Service Jobs</h2>
        <p>Maintenance and service requests assigned to you</p>
    </div>
    <a href="<?= APP_URL ?>/technician/dashboard.php" class="btn btn-outline btn-sm">← Dashboard</a>
</div>

<?php showFlash(); ?>

<!-- Filter Tabs -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
    <?php $tab_labels = ['all'=>'All','assigned'=>'Assigned','in_progress'=>'In Progress','completed'=>'Completed','cancelled'=>'Cancelled'];
    foreach ($tab_labels as $val => $label):
        $active = $status_filter === $val; ?>
    <a href="?status=<?= $val ?>&urgency=<?= $urgency_filter ?><?= $search ? '&search='.urlencode($search) : '' ?>"
       style="padding:7px 16px;border-radius:20px;font-size:0.8rem;font-weight:600;text-decoration:none;border:1.5px solid <?= $active ? 'var(--primary)' : 'var(--border)' ?>;background:<?= $active ? 'var(--primary)' : '#fff' ?>;color:<?= $active ? '#fff' : 'var(--text-muted)' ?>;">
        <?= $label ?> <span style="opacity:0.8;">(<?= $counts[$val] ?>)</span>
    </a>
    <?php endforeach; ?>
</div>

<!-- Search & Urgency Filter -->
<form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search by request # or customer..." style="max-width:320px;">
    <select name="urgency" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="all"       <?= $urgency_filter==='all'       ?'selected':'' ?>>All Urgency</option>
        <option value="emergency" <?= $urgency_filter==='emergency'  ?'selected':'' ?>>Emergency</option>
        <option value="high"      <?= $urgency_filter==='high'       ?'selected':'' ?>>High</option>
        <option value="medium"    <?= $urgency_filter==='medium'     ?'selected':'' ?>>Medium</option>
        <option value="low"       <?= $urgency_filter==='low'        ?'selected':'' ?>>Low</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <?php if ($search || $urgency_filter !== 'all'): ?><a href="?status=<?= $status_filter ?>" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
</form>

<!-- Jobs -->
<?php if ($jobs): ?>
<div style="display:grid;gap:16px;">
    <?php foreach ($jobs as $job): ?>
    <?php
    $urgencyColors = ['emergency'=>'#ef4444','high'=>'#f59e0b','medium'=>'#3b82f6','low'=>'#10b981'];
    $borderColor = $urgencyColors[$job['urgency']] ?? 'var(--border)';
    ?>
    <div class="card" style="border-left:4px solid <?= $borderColor ?>;">
        <div class="card-body" style="padding:20px 24px;">
            <div style="display:flex;align-items:flex-start;gap:20px;flex-wrap:wrap;">
                <div style="flex:1;min-width:240px;">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                        <span style="font-size:1.4rem;">🔧</span>
                        <div>
                            <div style="font-size:1rem;font-weight:700;color:var(--text);"><?= htmlspecialchars($job['request_number'] ?? '#'.$job['id']) ?></div>
                            <div style="font-size:0.85rem;color:var(--text-muted);"><?= getServiceTypeLabel($job['service_type']) ?></div>
                        </div>
                        <?= getUrgencyBadge($job['urgency']) ?>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px 20px;font-size:0.82rem;margin-top:8px;">
                        <div><span style="color:var(--text-muted);">Customer</span><br><strong><?= htmlspecialchars($job['customer_name']) ?></strong></div>
                        <div><span style="color:var(--text-muted);">Phone</span><br><strong><?= htmlspecialchars($job['customer_phone'] ?? '—') ?></strong></div>
                        <div><span style="color:var(--text-muted);">Preferred Date</span><br><strong><?= $job['preferred_date'] ? date('d M Y', strtotime($job['preferred_date'])) : '—' ?></strong></div>
                        <div><span style="color:var(--text-muted);">Installation Ref</span><br><strong><?= htmlspecialchars($job['inst_number'] ?? '—') ?></strong></div>
                    </div>

                    <?php if ($job['description']): ?>
                    <div style="margin-top:12px;padding:10px 14px;background:var(--bg-secondary);border-radius:var(--radius-sm);font-size:0.8rem;">
                        <span style="color:var(--text-muted);">Issue: </span><?= htmlspecialchars($job['description']) ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($job['technician_notes']): ?>
                    <div style="margin-top:8px;padding:10px 14px;background:rgba(16,185,129,0.06);border-radius:var(--radius-sm);font-size:0.8rem;border-left:3px solid var(--accent);">
                        <span style="color:var(--accent);font-weight:600;">My Notes: </span><?= htmlspecialchars($job['technician_notes']) ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:10px;min-width:150px;">
                    <?= getStatusBadge($job['status']) ?>
                    <div style="font-size:0.75rem;color:var(--text-muted);"><?= timeAgo($job['created_at']) ?></div>
                    <?php if ($job['cost']): ?>
                    <div style="font-size:0.85rem;font-weight:700;color:var(--accent);">₹<?= number_format($job['cost']) ?></div>
                    <?php endif; ?>
                    <?php if (in_array($job['status'], ['assigned','in_progress'])): ?>
                    <a href="<?= APP_URL ?>/technician/update_status.php?type=service&id=<?= $job['id'] ?>" class="btn btn-primary btn-sm" style="width:100%;text-align:center;">Update Status</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="card">
    <div class="card-body">
        <div class="empty-state">
            <span class="empty-icon">🔧</span>
            <h4>No service jobs found</h4>
            <p><?= $search ? 'No results match your search.' : 'No service jobs assigned to you' . ($status_filter !== 'all' ? " with status '$status_filter'" : '') . '.' ?></p>
            <?php if ($search || $status_filter !== 'all' || $urgency_filter !== 'all'): ?>
            <a href="?" class="btn btn-primary btn-sm">View All</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
