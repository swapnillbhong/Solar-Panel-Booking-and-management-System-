<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$page_title   = 'Admin Dashboard';
$current_page = 'dashboard';
$layout       = 'dashboard';

// Overview stats
$total_users    = $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$total_techs    = $pdo->query("SELECT COUNT(*) FROM users WHERE role='technician'")->fetchColumn();
$total_inst     = $pdo->query("SELECT COUNT(*) FROM installation_requests")->fetchColumn();
$total_svc      = $pdo->query("SELECT COUNT(*) FROM service_requests")->fetchColumn();
$pending_inst   = $pdo->query("SELECT COUNT(*) FROM installation_requests WHERE status='pending'")->fetchColumn();
$pending_svc    = $pdo->query("SELECT COUNT(*) FROM service_requests WHERE status='pending'")->fetchColumn();
$completed_inst = $pdo->query("SELECT COUNT(*) FROM installation_requests WHERE status='completed'")->fetchColumn();
$total_revenue  = $pdo->query("SELECT COALESCE(SUM(actual_cost),0) FROM installation_requests WHERE status='completed'")->fetchColumn();
$svc_revenue    = $pdo->query("SELECT COALESCE(SUM(cost),0) FROM service_requests WHERE status='completed'")->fetchColumn();
$grand_revenue  = (float)$total_revenue + (float)$svc_revenue;

// Monthly revenue chart (last 6 months)
$revStmt = $pdo->query("SELECT DATE_FORMAT(completion_date,'%b %Y') as mon, SUM(actual_cost) as rev FROM installation_requests WHERE status='completed' AND completion_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(completion_date,'%Y-%m') ORDER BY MIN(completion_date)");
$revRows  = $revStmt->fetchAll();
$rev_labels = array_column($revRows, 'mon');
$rev_data   = array_map(fn($r) => (float)$r['rev'], $revRows);

// Installation status distribution
$statusRows = $pdo->query("SELECT status, COUNT(*) as cnt FROM installation_requests GROUP BY status")->fetchAll();
$status_labels = array_column($statusRows, 'status');
$status_counts = array_column($statusRows, 'cnt');

// Recent installation requests
$recentInst = $pdo->query("SELECT ir.*, u.name as customer_name, p.name as pkg_name, t.name as tech_name FROM installation_requests ir JOIN users u ON ir.customer_id=u.id LEFT JOIN packages p ON ir.package_id=p.id LEFT JOIN users t ON ir.assigned_technician=t.id ORDER BY ir.created_at DESC LIMIT 6")->fetchAll();

// Recent service requests
$recentSvc = $pdo->query("SELECT sr.*, u.name as customer_name FROM service_requests sr JOIN users u ON sr.customer_id=u.id ORDER BY sr.created_at DESC LIMIT 5")->fetchAll();

// Technician availability
$techAvail = $pdo->query("SELECT u.name, tp.availability, tp.rating, tp.total_jobs FROM users u JOIN technician_profiles tp ON u.id=tp.user_id WHERE u.status='active' ORDER BY tp.availability, tp.rating DESC LIMIT 6")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Admin Dashboard</h2>
        <p>Platform overview — <?= date('l, d F Y') ?></p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= APP_URL ?>/admin/requests.php?status=pending" class="btn btn-outline btn-sm">
            Pending (<?= (int)$pending_inst + (int)$pending_svc ?>)
        </a>
        <a href="<?= APP_URL ?>/admin/assign_technician.php" class="btn btn-primary btn-sm">Assign Technicians</a>
    </div>
</div>

<?php showFlash(); ?>

<!-- Key Stats -->
<div class="stats-grid" style="margin-bottom:28px;">
    <div class="stat-card stat-primary">
        <div class="stat-icon">☀️</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $total_inst ?></div>
            <div class="stat-label">Total Installations</div>
            <div class="stat-change up">↑ <?= $completed_inst ?> completed</div>
        </div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-icon">⏳</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= (int)$pending_inst + (int)$pending_svc ?></div>
            <div class="stat-label">Pending Requests</div>
            <div class="stat-change" style="color:var(--warning);">Needs attention</div>
        </div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-icon">💰</div>
        <div class="stat-info-text">
            <div class="stat-number">₹<?= number_format($grand_revenue / 100000, 1) ?>L</div>
            <div class="stat-label">Total Revenue</div>
            <div class="stat-change up">All time</div>
        </div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-icon">👥</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $total_users ?></div>
            <div class="stat-label">Customers</div>
            <div class="stat-change up"><?= $total_techs ?> technicians</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="grid-2" style="gap:24px;margin-bottom:24px;">
    <!-- Revenue Chart -->
    <div class="card">
        <div class="card-header">
            <div>
                <h5>Monthly Revenue</h5>
                <p>Last 6 months installation revenue</p>
            </div>
            <a href="<?= APP_URL ?>/admin/reports.php" class="btn btn-light btn-sm">Full Report</a>
        </div>
        <div class="card-body">
            <?php if ($rev_data): ?>
            <canvas id="revenueChart" height="240"></canvas>
            <?php else: ?>
            <div class="empty-state" style="padding:48px 20px;"><span class="empty-icon">📈</span><h4>No revenue data yet</h4></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Status Distribution -->
    <div class="card">
        <div class="card-header">
            <div>
                <h5>Installation Status</h5>
                <p>Distribution by current status</p>
            </div>
        </div>
        <div class="card-body" style="display:flex;align-items:center;gap:24px;">
            <?php if ($statusRows): ?>
            <canvas id="statusChart" style="max-width:200px;max-height:200px;"></canvas>
            <div style="flex:1;">
                <?php
                $sColors = ['pending'=>'#f59e0b','reviewing'=>'#3b82f6','assigned'=>'#8b5cf6','in_progress'=>'#f97316','completed'=>'#10b981','cancelled'=>'#ef4444'];
                foreach ($statusRows as $row):
                ?>
                <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 0;font-size:0.83rem;border-bottom:1px solid var(--border-light);">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div style="width:12px;height:12px;border-radius:3px;background:<?= $sColors[$row['status']] ?? '#888' ?>;"></div>
                        <span style="color:var(--text);"><?= ucfirst(str_replace('_',' ',$row['status'])) ?></span>
                    </div>
                    <strong><?= $row['cnt'] ?></strong>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state" style="width:100%;padding:48px 20px;"><span class="empty-icon">📊</span><h4>No data yet</h4></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Requests + Technicians -->
<div class="grid-2" style="gap:24px;margin-bottom:24px;">
    <!-- Recent Installation Requests -->
    <div class="card">
        <div class="card-header">
            <div>
                <h5>Recent Installation Requests</h5>
            </div>
            <a href="<?= APP_URL ?>/admin/requests.php" class="btn btn-light btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding:0;overflow-x:auto;">
            <?php if ($recentInst): ?>
            <table class="data-table">
                <thead><tr><th>Request #</th><th>Customer</th><th>Package</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($recentInst as $r): ?>
                    <tr>
                        <td><strong style="color:var(--primary);"><?= htmlspecialchars($r['request_number'] ?? '#'.$r['id']) ?></strong><br><small style="color:var(--text-muted);"><?= timeAgo($r['created_at']) ?></small></td>
                        <td><?= htmlspecialchars($r['customer_name']) ?></td>
                        <td><?= htmlspecialchars($r['pkg_name'] ?? 'Custom') ?></td>
                        <td><?= getStatusBadge($r['status']) ?></td>
                        <td>
                            <?php if ($r['status'] === 'pending'): ?>
                            <a href="<?= APP_URL ?>/admin/assign_technician.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-sm" style="font-size:0.75rem;">Assign</a>
                            <?php else: ?>
                            <a href="<?= APP_URL ?>/admin/requests.php?id=<?= $r['id'] ?>" class="btn btn-outline btn-sm" style="font-size:0.75rem;">View</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state" style="padding:32px;"><span class="empty-icon">☀️</span><h4>No installation requests yet</h4></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Technician Status -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="card">
            <div class="card-header">
                <h5>Technician Status</h5>
                <a href="<?= APP_URL ?>/admin/users.php?role=technician" class="btn btn-light btn-sm">Manage</a>
            </div>
            <div class="card-body" style="padding:0;">
                <?php if ($techAvail): ?>
                <?php foreach ($techAvail as $t): ?>
                <div style="display:flex;align-items:center;gap:12px;padding:12px 18px;border-bottom:1px solid var(--border-light);">
                    <div style="width:36px;height:36px;background:var(--primary-light);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--primary-dark);font-size:0.85rem;flex-shrink:0;">
                        <?= strtoupper(substr($t['name'],0,1)) ?>
                    </div>
                    <div style="flex:1;">
                        <div style="font-size:0.85rem;font-weight:600;color:var(--text);"><?= htmlspecialchars($t['name']) ?></div>
                        <div style="font-size:0.75rem;color:var(--text-muted);"><?= $t['total_jobs'] ?> jobs • ⭐ <?= number_format($t['rating'],1) ?></div>
                    </div>
                    <?= getStatusBadge($t['availability']) ?>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div class="empty-state" style="padding:32px;"><span class="empty-icon">👷</span><h4>No technicians registered</h4></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="card">
            <div class="card-header"><h5>Quick Actions</h5></div>
            <div class="card-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <?php
                    $actions = [
                        [APP_URL.'/admin/requests.php',         '☀️', 'All Installations', 'var(--primary-light)',    'var(--primary-dark)'],
                        [APP_URL.'/admin/service_requests.php', '🔧', 'Service Requests',   'rgba(59,130,246,0.1)',    'var(--info-dark)'],
                        [APP_URL.'/admin/assign_technician.php','👷', 'Assign Techs',       'rgba(139,92,246,0.1)',    '#7c3aed'],
                        [APP_URL.'/admin/packages.php',         '📦', 'Manage Packages',    'rgba(16,185,129,0.1)',    'var(--accent-dark)'],
                        [APP_URL.'/admin/users.php',            '👥', 'Manage Users',       'rgba(249,115,22,0.1)',    '#ea580c'],
                        [APP_URL.'/admin/reports.php',          '📈', 'Reports',            'rgba(245,158,11,0.1)',    'var(--primary-dark)'],
                    ];
                    foreach ($actions as [$url, $icon, $label, $bg, $color]):
                    ?>
                    <a href="<?= $url ?>" style="display:flex;align-items:center;gap:8px;padding:10px 12px;border:1.5px solid var(--border);border-radius:var(--radius);text-decoration:none;transition:all 0.2s;background:<?= $bg ?>;"
                       onmouseover="this.style.transform='translateY(-1px)';this.style.boxShadow='var(--shadow)'"
                       onmouseout="this.style.transform='';this.style.boxShadow=''">
                        <span style="font-size:1.1rem;"><?= $icon ?></span>
                        <span style="font-size:0.8rem;font-weight:600;color:<?= $color ?>;"><?= $label ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Service Requests -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <h5>Recent Service Requests</h5>
        <a href="<?= APP_URL ?>/admin/service_requests.php" class="btn btn-light btn-sm">View All</a>
    </div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <?php if ($recentSvc): ?>
        <table class="data-table">
            <thead><tr><th>Request #</th><th>Customer</th><th>Type</th><th>Urgency</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
                <?php foreach ($recentSvc as $r): ?>
                <tr>
                    <td><strong style="color:var(--primary);"><?= htmlspecialchars($r['request_number'] ?? '#'.$r['id']) ?></strong></td>
                    <td><?= htmlspecialchars($r['customer_name']) ?></td>
                    <td><?= getServiceTypeLabel($r['service_type']) ?></td>
                    <td><?= getUrgencyBadge($r['urgency']) ?></td>
                    <td><?= getStatusBadge($r['status']) ?></td>
                    <td style="color:var(--text-muted);font-size:0.8rem;"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state" style="padding:32px;"><span class="empty-icon">🔧</span><h4>No service requests yet</h4></div>
        <?php endif; ?>
    </div>
</div>

<?php if ($rev_data): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($rev_labels) ?>,
            datasets: [{
                label: 'Revenue (₹)',
                data: <?= json_encode($rev_data) ?>,
                backgroundColor: 'rgba(245,158,11,0.75)',
                borderColor: '#f59e0b',
                borderWidth: 1,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } }, x: { grid: { display: false } } }
        }
    });
});
</script>
<?php endif; ?>

<?php if ($statusRows): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_map(fn($s) => ucfirst(str_replace('_',' ',$s)), $status_labels)) ?>,
            datasets: [{
                data: <?= json_encode($status_counts) ?>,
                backgroundColor: ['#f59e0b','#3b82f6','#8b5cf6','#f97316','#10b981','#ef4444'],
                borderWidth: 2,
                borderColor: '#fff',
            }]
        },
        options: {
            cutout: '65%',
            plugins: { legend: { display: false } }
        }
    });
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
