<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('customer');

$page_title   = 'Track Requests';
$current_page = 'tracking';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

// Detail view
$detail_id   = (int)($_GET['id'] ?? 0);
$detail_type = $_GET['type'] ?? 'installation';
$detail      = null;
$history     = [];

if ($detail_id) {
    if ($detail_type === 'installation') {
        $s = $pdo->prepare("SELECT ir.*, p.name as pkg_name, p.capacity_kw, u.name as tech_name, u.phone as tech_phone FROM installation_requests ir LEFT JOIN packages p ON ir.package_id=p.id LEFT JOIN users u ON ir.assigned_technician=u.id WHERE ir.id=? AND ir.customer_id=?");
        $s->execute([$detail_id, $uid]);
        $detail = $s->fetch();
    } else {
        $s = $pdo->prepare("SELECT sr.*, u.name as tech_name, u.phone as tech_phone FROM service_requests sr LEFT JOIN users u ON sr.assigned_technician=u.id WHERE sr.id=? AND sr.customer_id=?");
        $s->execute([$detail_id, $uid]);
        $detail = $s->fetch();
    }
    if ($detail) {
        $h = $pdo->prepare("SELECT sh.*, u.name as changed_by_name FROM status_history sh LEFT JOIN users u ON sh.changed_by=u.id WHERE sh.request_type=? AND sh.request_id=? ORDER BY sh.created_at ASC");
        $h->execute([$detail_type, $detail_id]);
        $history = $h->fetchAll();
    }
}

// All requests
$filter = sanitize($_GET['filter'] ?? 'all');
$inst_where = $filter === 'all' ? '' : " AND ir.status='$filter'";
$svc_where  = $filter === 'all' ? '' : " AND sr.status='$filter'";

$installs = $pdo->prepare("SELECT ir.*, p.name as pkg_name FROM installation_requests ir LEFT JOIN packages p ON ir.package_id=p.id WHERE ir.customer_id=? {$inst_where} ORDER BY ir.created_at DESC");
$installs->execute([$uid]);
$all_installs = $installs->fetchAll();

$services = $pdo->prepare("SELECT * FROM service_requests WHERE customer_id=? {$svc_where} ORDER BY created_at DESC");
$services->execute([$uid]);
$all_services = $services->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>📊 Track My Requests</h2>
        <p>Monitor the status of all your installation and service requests</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="<?= APP_URL ?>/customer/booking.php" class="btn btn-primary btn-sm">+ Book Installation</a>
        <a href="<?= APP_URL ?>/customer/service_request.php" class="btn btn-outline btn-sm">+ Service Request</a>
    </div>
</div>

<?php showFlash(); ?>

<?php if ($detail): ?>
<!-- ===== DETAIL VIEW ===== -->
<div style="margin-bottom:16px;">
    <a href="<?= APP_URL ?>/customer/tracking.php" style="font-size:0.875rem;color:var(--primary);">← Back to All Requests</a>
</div>

<div class="grid-2" style="align-items:start;">
    <div style="display:flex;flex-direction:column;gap:20px;">
        <!-- Request Info -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h5><?= $detail_type === 'installation' ? '☀️ Installation Request' : '🔧 Service Request' ?></h5>
                    <p style="font-family:monospace;font-weight:700;color:var(--primary);"><?= htmlspecialchars($detail['request_number'] ?? '#' . $detail['id']) ?></p>
                </div>
                <?= getStatusBadge($detail['status']) ?>
            </div>
            <div class="card-body">
                <!-- Progress Bar -->
                <?php
                $steps_install = [['pending','📥','Received'],['reviewing','🔍','Reviewing'],['assigned','👷','Assigned'],['in_progress','🔨','In Progress'],['completed','✅','Completed']];
                $steps_service = [['pending','📥','Received'],['assigned','👷','Assigned'],['in_progress','🔨','In Progress'],['completed','✅','Completed']];
                $steps = $detail_type === 'installation' ? $steps_install : $steps_service;
                $cur_step = getStatusStep($detail['status'], $detail_type);
                ?>
                <div class="progress-steps" style="margin-bottom:28px;">
                    <?php foreach ($steps as $i => [$st, $ic, $lb]):
                        $sn = $i + 1;
                        $cls = $sn < $cur_step ? 'completed' : ($sn === $cur_step ? 'active' : '');
                    ?>
                    <div class="progress-step <?= $cls ?>">
                        <div class="step-circle"><?= $sn < $cur_step ? '✓' : $ic ?></div>
                        <div class="step-label"><?= $lb ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Details grid -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <?php if ($detail_type === 'installation'): ?>
                    <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Package</div><div style="font-weight:600;"><?= htmlspecialchars($detail['pkg_name'] ?? 'Custom') ?></div></div>
                    <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Capacity</div><div style="font-weight:600;"><?= $detail['capacity_kw'] ?? 'TBD' ?> kW</div></div>
                    <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Location</div><div style="font-weight:600;"><?= htmlspecialchars($detail['city'] . ', ' . $detail['state']) ?></div></div>
                    <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Preferred Date</div><div style="font-weight:600;"><?= $detail['preferred_date'] ? date('d M Y', strtotime($detail['preferred_date'])) : 'TBD' ?></div></div>
                    <?php if ($detail['estimated_cost']): ?>
                    <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Estimated Cost</div><div style="font-weight:600;color:var(--primary);">₹<?= number_format($detail['estimated_cost']) ?></div></div>
                    <?php endif; ?>
                    <?php else: ?>
                    <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Service Type</div><div style="font-weight:600;"><?= getServiceTypeLabel($detail['service_type']) ?></div></div>
                    <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Urgency</div><div><?= getUrgencyBadge($detail['urgency']) ?></div></div>
                    <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Preferred Date</div><div style="font-weight:600;"><?= $detail['preferred_date'] ? date('d M Y', strtotime($detail['preferred_date'])) : 'TBD' ?></div></div>
                    <?php if ($detail['cost']): ?>
                    <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Service Cost</div><div style="font-weight:600;color:var(--primary);">₹<?= number_format($detail['cost']) ?></div></div>
                    <?php endif; ?>
                    <?php endif; ?>
                    <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Submitted</div><div style="font-weight:600;"><?= date('d M Y', strtotime($detail['created_at'])) ?></div></div>
                </div>

                <?php if (!empty($detail['tech_name'])): ?>
                <div style="margin-top:16px;padding:14px;background:rgba(16,185,129,0.08);border-radius:var(--radius);border:1px solid rgba(16,185,129,0.2);">
                    <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:6px;">👷 ASSIGNED TECHNICIAN</div>
                    <div style="font-weight:700;"><?= htmlspecialchars($detail['tech_name']) ?></div>
                    <?php if (!empty($detail['tech_phone'])): ?>
                    <div style="font-size:0.82rem;color:var(--text-muted);">📞 <?= htmlspecialchars($detail['tech_phone']) ?></div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($detail_type === 'service' && !empty($detail['technician_notes'])): ?>
                <div style="margin-top:12px;padding:14px;background:var(--border-light);border-radius:var(--radius);">
                    <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:4px;">TECHNICIAN NOTES</div>
                    <div style="font-size:0.875rem;"><?= htmlspecialchars($detail['technician_notes']) ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Site Images -->
        <?php if ($detail_type === 'installation' && !empty($detail['site_images'])):
            $imgs = json_decode($detail['site_images'], true) ?? [];
            if ($imgs):
        ?>
        <div class="card">
            <div class="card-header"><h5>📸 Site Photos</h5></div>
            <div class="card-body">
                <div style="display:flex;flex-wrap:wrap;gap:10px;">
                    <?php foreach ($imgs as $img): ?>
                    <img src="<?= UPLOAD_URL . htmlspecialchars($img) ?>" alt="Site photo" style="width:120px;height:120px;object-fit:cover;border-radius:var(--radius);border:1px solid var(--border);">
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; endif; ?>
    </div>

    <!-- Status Timeline -->
    <div class="card">
        <div class="card-header"><h5>📋 Status History</h5></div>
        <div class="card-body">
            <?php if ($history): ?>
            <div class="timeline">
                <?php foreach ($history as $h):
                    $is_last = ($h === end($history));
                ?>
                <div class="timeline-item">
                    <div class="timeline-dot <?= $is_last ? 'active' : 'done' ?>">
                        <?= $is_last ? '●' : '✓' ?>
                    </div>
                    <div class="timeline-content">
                        <div class="tc-title">
                            <?= $h['old_status'] ? getStatusBadge($h['old_status']) . ' → ' : '' ?>
                            <?= getStatusBadge($h['new_status']) ?>
                        </div>
                        <?php if (!empty($h['notes'])): ?>
                        <div class="tc-desc"><?= htmlspecialchars($h['notes']) ?></div>
                        <?php endif; ?>
                        <div class="tc-time">
                            <?= !empty($h['changed_by_name']) ? 'by ' . htmlspecialchars($h['changed_by_name']) . ' • ' : '' ?>
                            <?= date('d M Y, h:i A', strtotime($h['created_at'])) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div style="text-align:center;padding:32px;color:var(--text-muted);">
                <div style="font-size:2rem;margin-bottom:8px;">📋</div>
                <p>No history available yet</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ===== LIST VIEW ===== -->

<!-- Filter -->
<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
    <?php foreach ([['all','All'],['pending','Pending'],['assigned','Assigned'],['in_progress','In Progress'],['completed','Completed'],['cancelled','Cancelled']] as [$f,$l]): ?>
    <a href="?filter=<?=$f?>" class="btn btn-sm <?= $filter===$f ? 'btn-secondary' : 'btn-light' ?>"><?=$l?></a>
    <?php endforeach; ?>
</div>

<!-- Installation Requests -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <h5>☀️ Installation Requests</h5>
        <a href="<?= APP_URL ?>/customer/booking.php" class="btn btn-primary btn-sm">+ New</a>
    </div>
    <?php if ($all_installs): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Request #</th>
                    <th>Package</th>
                    <th>Location</th>
                    <th>Pref. Date</th>
                    <th>Est. Cost</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_installs as $r): ?>
                <tr>
                    <td style="font-weight:700;color:var(--primary);"><?= htmlspecialchars($r['request_number'] ?? '#'.$r['id']) ?></td>
                    <td><?= htmlspecialchars($r['pkg_name'] ?? 'Custom') ?></td>
                    <td><?= htmlspecialchars($r['city'] . ', ' . $r['state']) ?></td>
                    <td><?= $r['preferred_date'] ? date('d M Y', strtotime($r['preferred_date'])) : '—' ?></td>
                    <td><?= $r['estimated_cost'] ? '₹' . number_format($r['estimated_cost']) : '—' ?></td>
                    <td><?= getStatusBadge($r['status']) ?></td>
                    <td><a href="?id=<?= $r['id'] ?>&type=installation" class="btn btn-light btn-sm">View →</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <span class="empty-icon">☀️</span>
        <h4>No installation requests</h4>
        <a href="<?= APP_URL ?>/customer/booking.php" class="btn btn-primary btn-sm">Book Now</a>
    </div>
    <?php endif; ?>
</div>

<!-- Service Requests -->
<div class="card">
    <div class="card-header">
        <h5>🔧 Service Requests</h5>
        <a href="<?= APP_URL ?>/customer/service_request.php" class="btn btn-primary btn-sm">+ New</a>
    </div>
    <?php if ($all_services): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Request #</th>
                    <th>Service Type</th>
                    <th>Urgency</th>
                    <th>Pref. Date</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_services as $r): ?>
                <tr>
                    <td style="font-weight:700;color:var(--primary);"><?= htmlspecialchars($r['request_number'] ?? '#'.$r['id']) ?></td>
                    <td><?= getServiceTypeLabel($r['service_type']) ?></td>
                    <td><?= getUrgencyBadge($r['urgency']) ?></td>
                    <td><?= $r['preferred_date'] ? date('d M Y', strtotime($r['preferred_date'])) : '—' ?></td>
                    <td><?= getStatusBadge($r['status']) ?></td>
                    <td style="font-size:0.8rem;color:var(--text-muted);"><?= timeAgo($r['created_at']) ?></td>
                    <td><a href="?id=<?= $r['id'] ?>&type=service" class="btn btn-light btn-sm">View →</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <span class="empty-icon">🔧</span>
        <h4>No service requests</h4>
        <a href="<?= APP_URL ?>/customer/service_request.php" class="btn btn-primary btn-sm">Request Service</a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
