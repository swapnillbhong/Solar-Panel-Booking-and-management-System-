<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('customer');

$page_title   = 'Service History';
$current_page = 'history';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

// Installation history
$installs = $pdo->prepare("
    SELECT ir.*, p.name as pkg_name, p.capacity_kw, u.name as tech_name
    FROM installation_requests ir
    LEFT JOIN packages p ON ir.package_id=p.id
    LEFT JOIN users u ON ir.assigned_technician=u.id
    WHERE ir.customer_id=?
    ORDER BY ir.created_at DESC
");
$installs->execute([$uid]);
$all_installs = $installs->fetchAll();

// Service history
$services = $pdo->prepare("
    SELECT sr.*, u.name as tech_name
    FROM service_requests sr
    LEFT JOIN users u ON sr.assigned_technician=u.id
    WHERE sr.customer_id=?
    ORDER BY sr.created_at DESC
");
$services->execute([$uid]);
$all_services = $services->fetchAll();

// Stats
$total_completed_inst = count(array_filter($all_installs, fn($r) => $r['status'] === 'completed'));
$total_completed_svc  = count(array_filter($all_services, fn($r) => $r['status'] === 'completed'));
$total_svc_cost = array_sum(array_column(array_filter($all_services, fn($r) => !empty($r['cost'])), 'cost'));

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>📋 Service History</h2>
        <p>Complete record of all your installations and service requests</p>
    </div>
    <a href="<?= APP_URL ?>/customer/service_request.php" class="btn btn-primary btn-sm">+ New Service Request</a>
</div>

<!-- Stats -->
<div class="stats-grid" style="margin-bottom:28px;">
    <div class="stat-card stat-primary">
        <div class="stat-icon">☀️</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= count($all_installs) ?></div>
            <div class="stat-label">Total Installations</div>
            <div class="stat-change up">↑ <?= $total_completed_inst ?> completed</div>
        </div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-icon">🔧</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= count($all_services) ?></div>
            <div class="stat-label">Service Requests</div>
            <div class="stat-change up">↑ <?= $total_completed_svc ?> completed</div>
        </div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-icon">💰</div>
        <div class="stat-info-text">
            <div class="stat-number">₹<?= number_format($total_svc_cost) ?></div>
            <div class="stat-label">Total Service Spent</div>
        </div>
    </div>
    <?php
    $warranty_s = $pdo->prepare("SELECT COUNT(*) FROM warranty_records WHERE customer_id=? AND status='active'");
    $warranty_s->execute([$uid]);
    ?>
    <div class="stat-card stat-warning">
        <div class="stat-icon">🛡️</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $warranty_s->fetchColumn() ?></div>
            <div class="stat-label">Active Warranties</div>
        </div>
    </div>
</div>

<!-- Installation History -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header"><h5>☀️ Installation History</h5></div>
    <?php if ($all_installs): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Request #</th><th>Package</th><th>Location</th>
                    <th>Date Requested</th><th>Est. Cost</th>
                    <th>Technician</th><th>Status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_installs as $r): ?>
                <tr>
                    <td style="font-weight:700;color:var(--primary);"><?= htmlspecialchars($r['request_number'] ?? '#'.$r['id']) ?></td>
                    <td>
                        <div style="font-weight:600;"><?= htmlspecialchars($r['pkg_name'] ?? 'Custom') ?></div>
                        <?php if (!empty($r['capacity_kw'])): ?>
                        <div style="font-size:0.75rem;color:var(--text-muted);">⚡ <?= $r['capacity_kw'] ?> kW</div>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($r['city'] . ', ' . $r['state']) ?></td>
                    <td style="font-size:0.82rem;"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                    <td><?= $r['estimated_cost'] ? '₹'.number_format($r['estimated_cost']) : '—' ?></td>
                    <td><?= !empty($r['tech_name']) ? htmlspecialchars($r['tech_name']) : '<span style="color:var(--text-muted)">Unassigned</span>' ?></td>
                    <td><?= getStatusBadge($r['status']) ?></td>
                    <td>
                        <a href="<?= APP_URL ?>/customer/tracking.php?id=<?= $r['id'] ?>&type=installation" class="btn btn-light btn-sm">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><span class="empty-icon">☀️</span><h4>No installation history</h4><a href="<?= APP_URL ?>/customer/booking.php" class="btn btn-primary btn-sm">Book Now</a></div>
    <?php endif; ?>
</div>

<!-- Service History -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header"><h5>🔧 Service Request History</h5></div>
    <?php if ($all_services): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Request #</th><th>Service Type</th><th>Urgency</th>
                    <th>Date</th><th>Technician</th><th>Cost</th><th>Status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_services as $r): ?>
                <tr>
                    <td style="font-weight:700;color:var(--primary);"><?= htmlspecialchars($r['request_number'] ?? '#'.$r['id']) ?></td>
                    <td><?= getServiceTypeLabel($r['service_type']) ?></td>
                    <td><?= getUrgencyBadge($r['urgency']) ?></td>
                    <td style="font-size:0.82rem;"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                    <td><?= !empty($r['tech_name']) ? htmlspecialchars($r['tech_name']) : '<span style="color:var(--text-muted)">Unassigned</span>' ?></td>
                    <td><?= $r['cost'] ? '₹'.number_format($r['cost']) : '—' ?></td>
                    <td><?= getStatusBadge($r['status']) ?></td>
                    <td><a href="<?= APP_URL ?>/customer/tracking.php?id=<?= $r['id'] ?>&type=service" class="btn btn-light btn-sm">View</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><span class="empty-icon">🔧</span><h4>No service history</h4><a href="<?= APP_URL ?>/customer/service_request.php" class="btn btn-primary btn-sm">Request Service</a></div>
    <?php endif; ?>
</div>

<!-- Warranty Records -->
<?php
$warranties = $pdo->prepare("SELECT w.*, ir.request_number FROM warranty_records w JOIN installation_requests ir ON w.installation_id=ir.id WHERE w.customer_id=? ORDER BY w.created_at DESC");
$warranties->execute([$uid]);
$all_warranties = $warranties->fetchAll();
if ($all_warranties):
?>
<div class="card">
    <div class="card-header"><h5>🛡️ Warranty Records</h5></div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Installation</th><th>Warranty Type</th><th>Start Date</th><th>End Date</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($all_warranties as $w): ?>
                <tr>
                    <td style="font-weight:600;"><?= htmlspecialchars($w['request_number']) ?></td>
                    <td><?= htmlspecialchars($w['warranty_type']) ?></td>
                    <td><?= $w['start_date'] ? date('d M Y', strtotime($w['start_date'])) : '—' ?></td>
                    <td><?= $w['end_date'] ? date('d M Y', strtotime($w['end_date'])) : '—' ?></td>
                    <td><?= getStatusBadge($w['status']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
