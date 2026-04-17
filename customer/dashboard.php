<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('customer');

$page_title   = 'My Dashboard';
$current_page = 'dashboard';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

// Stats
$inst_total  = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE customer_id=?"); $inst_total->execute([$uid]); $inst_count = $inst_total->fetchColumn();
$svc_total   = $pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE customer_id=?");      $svc_total->execute([$uid]);  $svc_count  = $svc_total->fetchColumn();
$completed   = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE customer_id=? AND status='completed'"); $completed->execute([$uid]); $comp_count = $completed->fetchColumn();
$pending     = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE customer_id=? AND status IN ('pending','reviewing','assigned','in_progress')"); $pending->execute([$uid]); $pend_count = $pending->fetchColumn();

// Total savings (from power generation)
$savings = $pdo->prepare("SELECT COALESCE(SUM(savings_amount),0) FROM power_generation WHERE customer_id=?"); $savings->execute([$uid]); $total_savings = $savings->fetchColumn();

// Recent installation requests
$rec_inst = $pdo->prepare("SELECT ir.*, p.name as pkg_name, u.name as tech_name FROM installation_requests ir LEFT JOIN packages p ON ir.package_id=p.id LEFT JOIN users u ON ir.assigned_technician=u.id WHERE ir.customer_id=? ORDER BY ir.created_at DESC LIMIT 5"); $rec_inst->execute([$uid]); $recent_inst = $rec_inst->fetchAll();

// Recent service requests
$rec_svc = $pdo->prepare("SELECT * FROM service_requests WHERE customer_id=? ORDER BY created_at DESC LIMIT 3"); $rec_svc->execute([$uid]); $recent_svc = $rec_svc->fetchAll();

// Upcoming reminders
$reminders = $pdo->prepare("SELECT * FROM service_reminders WHERE customer_id=? AND is_sent=0 AND reminder_date >= CURDATE() ORDER BY reminder_date ASC LIMIT 3"); $reminders->execute([$uid]); $upcoming = $reminders->fetchAll();

// Warranty status
$warranty = $pdo->prepare("SELECT w.*, ir.request_number FROM warranty_records w JOIN installation_requests ir ON w.installation_id=ir.id WHERE w.customer_id=? AND w.status='active' LIMIT 1"); $warranty->execute([$uid]); $active_warranty = $warranty->fetch();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Welcome back, <?= htmlspecialchars(explode(' ', $_SESSION['name'])[0]) ?>! 👋</h2>
        <p>Here's your solar management overview for today, <?= date('l, d F Y') ?></p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= APP_URL ?>/customer/calculator.php" class="btn btn-outline btn-sm">🧮 Calculator</a>
        <a href="<?= APP_URL ?>/customer/booking.php" class="btn btn-primary btn-sm">+ Book Installation</a>
    </div>
</div>

<?php showFlash(); ?>

<!-- Stats -->
<div class="stats-grid" style="margin-bottom:28px;">
    <div class="stat-card stat-primary">
        <div class="stat-icon">☀️</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $inst_count ?></div>
            <div class="stat-label">Total Installations</div>
            <div class="stat-change up">↑ <?= $comp_count ?> completed</div>
        </div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-icon">⏳</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $pend_count ?></div>
            <div class="stat-label">Active Requests</div>
            <div class="stat-change" style="color:var(--primary);">In progress</div>
        </div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-icon">🔧</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $svc_count ?></div>
            <div class="stat-label">Service Requests</div>
            <div class="stat-change up">All time</div>
        </div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-icon">💰</div>
        <div class="stat-info-text">
            <div class="stat-number">₹<?= number_format($total_savings) ?></div>
            <div class="stat-label">Total Savings</div>
            <div class="stat-change up">↑ From solar energy</div>
        </div>
    </div>
</div>

<div class="grid-2" style="gap:24px;margin-bottom:24px;">
    <!-- Recent Installations -->
    <div class="card">
        <div class="card-header">
            <div>
                <h5>Recent Installation Requests</h5>
                <p>Your latest installation bookings</p>
            </div>
            <a href="<?= APP_URL ?>/customer/tracking.php" class="btn btn-light btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if ($recent_inst): ?>
            <table style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr>
                        <th style="background:#f8fafc;color:var(--text-muted);padding:10px 18px;text-align:left;font-size:0.75rem;font-weight:600;text-transform:uppercase;border-bottom:1px solid var(--border);">Request #</th>
                        <th style="background:#f8fafc;color:var(--text-muted);padding:10px 18px;text-align:left;font-size:0.75rem;font-weight:600;text-transform:uppercase;border-bottom:1px solid var(--border);">Package</th>
                        <th style="background:#f8fafc;color:var(--text-muted);padding:10px 18px;text-align:left;font-size:0.75rem;font-weight:600;text-transform:uppercase;border-bottom:1px solid var(--border);">Status</th>
                        <th style="background:#f8fafc;color:var(--text-muted);padding:10px 18px;text-align:left;font-size:0.75rem;font-weight:600;text-transform:uppercase;border-bottom:1px solid var(--border);">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_inst as $r): ?>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:12px 18px;font-size:0.83rem;font-weight:600;color:var(--primary);">
                            <a href="<?= APP_URL ?>/customer/tracking.php?id=<?= $r['id'] ?>"><?= htmlspecialchars($r['request_number'] ?? '#' . $r['id']) ?></a>
                        </td>
                        <td style="padding:12px 18px;font-size:0.83rem;color:var(--text);"><?= htmlspecialchars($r['pkg_name'] ?? 'Custom') ?></td>
                        <td style="padding:12px 18px;"><?= getStatusBadge($r['status']) ?></td>
                        <td style="padding:12px 18px;font-size:0.78rem;color:var(--text-muted);"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">☀️</span>
                <h4>No installations yet</h4>
                <p>Book your first solar installation and start saving on electricity bills.</p>
                <a href="<?= APP_URL ?>/customer/booking.php" class="btn btn-primary btn-sm">Book Now</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header"><h5>Quick Actions</h5></div>
            <div class="card-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <?php
                    $actions = [
                        [APP_URL.'/customer/calculator.php',   '🧮', 'Solar Calculator',  'var(--primary-light)',   'var(--primary-dark)'],
                        [APP_URL.'/customer/booking.php',      '📅', 'Book Install',       'rgba(16,185,129,0.1)',   'var(--accent-dark)'],
                        [APP_URL.'/customer/service_request.php','🔧','Request Service',  'rgba(59,130,246,0.1)',   'var(--info-dark)'],
                        [APP_URL.'/customer/tracking.php',     '📊', 'Track Status',       'rgba(139,92,246,0.1)',   'var(--purple)'],
                        [APP_URL.'/customer/history.php',      '📋', 'Service History',    'rgba(249,115,22,0.1)',   'var(--orange)'],
                        [APP_URL.'/customer/power_dashboard.php','⚡','Power Stats',       'rgba(245,158,11,0.1)',   'var(--primary-dark)'],
                    ];
                    foreach ($actions as [$url, $icon, $label, $bg, $color]):
                    ?>
                    <a href="<?= $url ?>" style="display:flex;align-items:center;gap:10px;padding:12px;border:1.5px solid var(--border);border-radius:var(--radius);text-decoration:none;transition:all 0.2s;background:<?= $bg ?>;"
                       onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='var(--shadow)'"
                       onmouseout="this.style.transform='';this.style.boxShadow=''">
                        <span style="font-size:1.3rem;"><?= $icon ?></span>
                        <span style="font-size:0.82rem;font-weight:600;color:<?= $color ?>;"><?= $label ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Warranty Card -->
        <?php if ($active_warranty): ?>
        <div class="card" style="border:2px solid rgba(16,185,129,0.3);background:rgba(16,185,129,0.04);">
            <div class="card-body">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
                    <span style="font-size:1.8rem;">🛡️</span>
                    <div>
                        <div style="font-weight:700;font-size:0.95rem;color:var(--text);">Active Warranty</div>
                        <div style="font-size:0.78rem;color:var(--text-muted);"><?= htmlspecialchars($active_warranty['request_number']) ?></div>
                    </div>
                    <span class="badge badge-success" style="margin-left:auto;">Active</span>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:0.8rem;">
                    <div><span style="color:var(--text-muted);">Valid Until</span><br><strong><?= date('d M Y', strtotime($active_warranty['end_date'])) ?></strong></div>
                    <div><span style="color:var(--text-muted);">Type</span><br><strong><?= $active_warranty['warranty_type'] ?></strong></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent Services -->
        <?php if ($recent_svc): ?>
        <div class="card">
            <div class="card-header"><h5>Recent Service Requests</h5><a href="<?= APP_URL ?>/customer/history.php" class="btn btn-light btn-sm">View All</a></div>
            <div class="card-body" style="padding:12px 0 4px;">
                <?php foreach ($recent_svc as $s): ?>
                <div style="display:flex;align-items:center;gap:12px;padding:10px 18px;border-bottom:1px solid var(--border-light);">
                    <span style="font-size:1.2rem;">🔧</span>
                    <div style="flex:1;">
                        <div style="font-size:0.83rem;font-weight:600;color:var(--text);"><?= getServiceTypeLabel($s['service_type']) ?></div>
                        <div style="font-size:0.75rem;color:var(--text-muted);"><?= date('d M Y', strtotime($s['created_at'])) ?></div>
                    </div>
                    <?= getStatusBadge($s['status']) ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Reminders -->
<?php if ($upcoming): ?>
<div class="card" style="border-left:4px solid var(--primary);">
    <div class="card-header"><h5>🔔 Upcoming Reminders</h5></div>
    <div class="card-body" style="padding:12px 0;">
        <?php foreach ($upcoming as $rem): ?>
        <div style="display:flex;align-items:center;gap:14px;padding:12px 24px;">
            <div style="width:44px;height:44px;background:var(--primary-light);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.1rem;">⏰</div>
            <div style="flex:1;">
                <div style="font-size:0.875rem;font-weight:600;color:var(--text);"><?= htmlspecialchars($rem['reminder_type']) ?></div>
                <div style="font-size:0.8rem;color:var(--text-muted);"><?= htmlspecialchars($rem['message']) ?></div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:0.82rem;font-weight:700;color:var(--primary);"><?= date('d M Y', strtotime($rem['reminder_date'])) ?></div>
                <div style="font-size:0.72rem;color:var(--text-muted);">Upcoming</div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
