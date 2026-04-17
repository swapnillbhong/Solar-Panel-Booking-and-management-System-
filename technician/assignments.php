<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('technician');

$page_title   = 'My Assignments';
$current_page = 'assignments';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

// Filters
$status_filter = $_GET['status'] ?? 'all';
$search        = sanitize($_GET['search'] ?? '');

// Build query
$where = "ir.assigned_technician = ?";
$params = [$uid];
if ($status_filter !== 'all') {
    $where  .= " AND ir.status = ?";
    $params[] = $status_filter;
}
if ($search) {
    $where  .= " AND (ir.request_number LIKE ? OR u.name LIKE ? OR ir.city LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}

$stmt = $pdo->prepare("SELECT ir.*, u.name as customer_name, u.phone as customer_phone, u.email as customer_email, p.name as pkg_name, p.capacity_kw FROM installation_requests ir JOIN users u ON ir.customer_id=u.id LEFT JOIN packages p ON ir.package_id=p.id WHERE $where ORDER BY FIELD(ir.status,'in_progress','assigned','reviewing','completed','cancelled'), ir.preferred_date ASC");
$stmt->execute($params);
$assignments = $stmt->fetchAll();

// Count by status
$counts = [];
foreach (['all','assigned','in_progress','completed','cancelled'] as $s) {
    if ($s === 'all') {
        $c = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE assigned_technician=?");
        $c->execute([$uid]);
    } else {
        $c = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE assigned_technician=? AND status=?");
        $c->execute([$uid, $s]);
    }
    $counts[$s] = $c->fetchColumn();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>My Installation Assignments</h2>
        <p>All solar installation jobs assigned to you</p>
    </div>
    <a href="<?= APP_URL ?>/technician/dashboard.php" class="btn btn-outline btn-sm">← Dashboard</a>
</div>

<?php showFlash(); ?>

<!-- Filter Tabs -->
<div class="filter-tabs" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;">
    <?php
    $tab_labels = ['all'=>'All','assigned'=>'Assigned','in_progress'=>'In Progress','completed'=>'Completed','cancelled'=>'Cancelled'];
    foreach ($tab_labels as $val => $label):
        $active = $status_filter === $val;
    ?>
    <a href="?status=<?= $val ?><?= $search ? '&search='.urlencode($search) : '' ?>"
       style="padding:7px 16px;border-radius:20px;font-size:0.8rem;font-weight:600;text-decoration:none;border:1.5px solid <?= $active ? 'var(--primary)' : 'var(--border)' ?>;background:<?= $active ? 'var(--primary)' : '#fff' ?>;color:<?= $active ? '#fff' : 'var(--text-muted)' ?>;">
        <?= $label ?> <span style="font-size:0.72rem;opacity:0.8;">(<?= $counts[$val] ?>)</span>
    </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<form method="GET" style="margin-bottom:20px;display:flex;gap:10px;">
    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search by request #, customer, city..." style="max-width:400px;">
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($search): ?>
    <a href="?status=<?= $status_filter ?>" class="btn btn-outline btn-sm">Clear</a>
    <?php endif; ?>
</form>

<!-- Assignments -->
<?php if ($assignments): ?>
<div style="display:grid;gap:16px;">
    <?php foreach ($assignments as $job): ?>
    <div class="card" style="border-left:4px solid <?= in_array($job['status'], ['assigned','in_progress']) ? 'var(--primary)' : ($job['status'] === 'completed' ? 'var(--accent)' : 'var(--border)') ?>;">
        <div class="card-body" style="padding:20px 24px;">
            <div style="display:flex;align-items:flex-start;gap:20px;flex-wrap:wrap;">
                <div style="flex:1;min-width:240px;">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                        <span style="font-size:1.5rem;">☀️</span>
                        <div>
                            <div style="font-size:1rem;font-weight:700;color:var(--text);"><?= htmlspecialchars($job['request_number'] ?? '#'.$job['id']) ?></div>
                            <div style="font-size:0.8rem;color:var(--text-muted);"><?= htmlspecialchars($job['pkg_name'] ?? 'Custom Installation') ?> <?= $job['capacity_kw'] ? '('.$job['capacity_kw'].' kW)' : '' ?></div>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px 20px;font-size:0.82rem;margin-top:12px;">
                        <div><span style="color:var(--text-muted);">Customer</span><br><strong><?= htmlspecialchars($job['customer_name']) ?></strong></div>
                        <div><span style="color:var(--text-muted);">Phone</span><br><strong><?= htmlspecialchars($job['customer_phone'] ?? '—') ?></strong></div>
                        <div><span style="color:var(--text-muted);">City</span><br><strong><?= htmlspecialchars($job['city'] ?? '—') ?>, <?= htmlspecialchars($job['state'] ?? '') ?></strong></div>
                        <div><span style="color:var(--text-muted);">Preferred Date</span><br><strong><?= $job['preferred_date'] ? date('d M Y', strtotime($job['preferred_date'])) : '—' ?></strong></div>
                        <div><span style="color:var(--text-muted);">Property Type</span><br><strong><?= ucfirst($job['property_type']) ?></strong></div>
                        <div><span style="color:var(--text-muted);">Est. Cost</span><br><strong><?= $job['estimated_cost'] ? '₹'.number_format($job['estimated_cost']) : '—' ?></strong></div>
                    </div>

                    <?php if ($job['special_notes']): ?>
                    <div style="margin-top:12px;padding:10px 14px;background:var(--bg-secondary);border-radius:var(--radius-sm);font-size:0.8rem;">
                        <span style="color:var(--text-muted);">Notes: </span><?= htmlspecialchars($job['special_notes']) ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:10px;min-width:150px;">
                    <?= getStatusBadge($job['status']) ?>
                    <div style="font-size:0.75rem;color:var(--text-muted);"><?= timeAgo($job['created_at']) ?></div>

                    <?php if (in_array($job['status'], ['assigned','in_progress'])): ?>
                    <a href="<?= APP_URL ?>/technician/update_status.php?type=installation&id=<?= $job['id'] ?>" class="btn btn-primary btn-sm" style="width:100%;text-align:center;">Update Status</a>
                    <?php endif; ?>

                    <?php if ($job['site_images']): ?>
                    <?php $imgs = json_decode($job['site_images'], true) ?? []; ?>
                    <?php if ($imgs): ?>
                    <a href="<?= UPLOAD_URL . $imgs[0] ?>" target="_blank" class="btn btn-outline btn-sm" style="width:100%;text-align:center;font-size:0.78rem;">📷 View Images (<?= count($imgs) ?>)</a>
                    <?php endif; ?>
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
            <span class="empty-icon">☀️</span>
            <h4>No assignments found</h4>
            <p><?= $search ? 'No results match your search.' : 'You have no installation assignments' . ($status_filter !== 'all' ? " with status '$status_filter'" : '') . ' yet.' ?></p>
            <?php if ($search || $status_filter !== 'all'): ?>
            <a href="?" class="btn btn-primary btn-sm">View All</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
