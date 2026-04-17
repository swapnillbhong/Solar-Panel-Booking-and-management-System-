<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('technician');

$page_title   = 'Technician Dashboard';
$current_page = 'dashboard';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

// Stats
$totalAssigned = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE assigned_technician=?"); $totalAssigned->execute([$uid]); $total_inst = $totalAssigned->fetchColumn();
$totalSvc      = $pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE assigned_technician=?"); $totalSvc->execute([$uid]); $total_svc = $totalSvc->fetchColumn();
$completedInst = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE assigned_technician=? AND status='completed'"); $completedInst->execute([$uid]); $comp_inst = $completedInst->fetchColumn();
$completedSvc  = $pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE assigned_technician=? AND status='completed'"); $completedSvc->execute([$uid]); $comp_svc = $completedSvc->fetchColumn();
$pendingInst   = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE assigned_technician=? AND status IN ('assigned','in_progress')"); $pendingInst->execute([$uid]); $pend_inst = $pendingInst->fetchColumn();
$pendingSvc    = $pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE assigned_technician=? AND status IN ('assigned','in_progress')"); $pendingSvc->execute([$uid]); $pend_svc = $pendingSvc->fetchColumn();

// Technician profile
$techStmt = $pdo->prepare("SELECT * FROM technician_profiles WHERE user_id=?");
$techStmt->execute([$uid]);
$techProfile = $techStmt->fetch();

// Today's jobs
$todayInst = $pdo->prepare("SELECT ir.*, u.name as customer_name, u.phone as customer_phone, p.name as pkg_name FROM installation_requests ir JOIN users u ON ir.customer_id=u.id LEFT JOIN packages p ON ir.package_id=p.id WHERE ir.assigned_technician=? AND ir.preferred_date=CURDATE() ORDER BY ir.created_at DESC");
$todayInst->execute([$uid]);
$today_installations = $todayInst->fetchAll();

$todaySvc = $pdo->prepare("SELECT sr.*, u.name as customer_name, u.phone as customer_phone FROM service_requests sr JOIN users u ON sr.customer_id=u.id WHERE sr.assigned_technician=? AND sr.preferred_date=CURDATE() ORDER BY sr.urgency DESC, sr.created_at ASC");
$todaySvc->execute([$uid]);
$today_services = $todaySvc->fetchAll();

// Upcoming assignments (next 7 days)
$upcomingStmt = $pdo->prepare("SELECT ir.id, ir.request_number, ir.preferred_date, ir.city, ir.status, 'installation' as type, u.name as customer_name, p.name as pkg_name, NULL as service_type, NULL as urgency FROM installation_requests ir JOIN users u ON ir.customer_id=u.id LEFT JOIN packages p ON ir.package_id=p.id WHERE ir.assigned_technician=? AND ir.preferred_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY) AND ir.status IN ('assigned','in_progress') UNION ALL SELECT sr.id, sr.request_number, sr.preferred_date, NULL as city, sr.status, 'service' as type, u.name as customer_name, NULL as pkg_name, sr.service_type, sr.urgency FROM service_requests sr JOIN users u ON sr.customer_id=u.id WHERE sr.assigned_technician=? AND sr.preferred_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY) AND sr.status IN ('assigned','in_progress') ORDER BY preferred_date ASC LIMIT 8");
$upcomingStmt->execute([$uid, $uid]);
$upcoming = $upcomingStmt->fetchAll();

// Recent completions
$recentDone = $pdo->prepare("SELECT ir.id, ir.request_number, ir.completion_date, ir.city, 'installation' as type, u.name as customer_name FROM installation_requests ir JOIN users u ON ir.customer_id=u.id WHERE ir.assigned_technician=? AND ir.status='completed' UNION ALL SELECT sr.id, sr.request_number, sr.completion_date, NULL as city, 'service' as type, u.name as customer_name FROM service_requests sr JOIN users u ON sr.customer_id=u.id WHERE sr.assigned_technician=? AND sr.status='completed' ORDER BY completion_date DESC LIMIT 5");
$recentDone->execute([$uid, $uid]);
$recent_completed = $recentDone->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Welcome, <?= htmlspecialchars(explode(' ', $_SESSION['name'])[0]) ?>! 👷</h2>
        <p>Your work overview for <?= date('l, d F Y') ?></p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= APP_URL ?>/technician/schedule.php" class="btn btn-outline btn-sm">📅 My Schedule</a>
        <a href="<?= APP_URL ?>/technician/assignments.php" class="btn btn-primary btn-sm">📋 All Jobs</a>
    </div>
</div>

<?php showFlash(); ?>

<!-- Stats -->
<div class="stats-grid" style="margin-bottom:28px;">
    <div class="stat-card stat-primary">
        <div class="stat-icon">📋</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $total_inst + $total_svc ?></div>
            <div class="stat-label">Total Jobs Assigned</div>
            <div class="stat-change up">↑ <?= $comp_inst + $comp_svc ?> completed</div>
        </div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-icon">⚡</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $pend_inst + $pend_svc ?></div>
            <div class="stat-label">Active Jobs</div>
            <div class="stat-change" style="color:var(--warning);">In progress</div>
        </div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-icon">✅</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $comp_inst + $comp_svc ?></div>
            <div class="stat-label">Completed</div>
            <div class="stat-change up">All time</div>
        </div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-icon">⭐</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $techProfile ? number_format((float)$techProfile['rating'],1) : '—' ?></div>
            <div class="stat-label">My Rating</div>
            <div class="stat-change up"><?= $techProfile['total_jobs'] ?? 0 ?> total jobs</div>
        </div>
    </div>
</div>

<!-- Today's Jobs -->
<?php if ($today_installations || $today_services): ?>
<div class="card" style="margin-bottom:24px;border-left:4px solid var(--primary);">
    <div class="card-header">
        <div>
            <h5>📅 Today's Jobs</h5>
            <p><?= date('d F Y') ?></p>
        </div>
    </div>
    <div class="card-body" style="padding:0;">
        <?php foreach ($today_installations as $job): ?>
        <div style="display:flex;align-items:center;gap:16px;padding:16px 20px;border-bottom:1px solid var(--border-light);">
            <div style="width:44px;height:44px;background:var(--primary-light);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;">☀️</div>
            <div style="flex:1;">
                <div style="font-size:0.9rem;font-weight:700;color:var(--text);"><?= htmlspecialchars($job['request_number'] ?? '#'.$job['id']) ?></div>
                <div style="font-size:0.8rem;color:var(--text-muted);"><?= htmlspecialchars($job['pkg_name'] ?? 'Custom Installation') ?> — <?= htmlspecialchars($job['city'] ?? '') ?></div>
                <div style="font-size:0.78rem;color:var(--text-muted);">Customer: <?= htmlspecialchars($job['customer_name']) ?> | <?= htmlspecialchars($job['customer_phone']) ?></div>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;align-items:flex-end;">
                <?= getStatusBadge($job['status']) ?>
                <a href="<?= APP_URL ?>/technician/update_status.php?type=installation&id=<?= $job['id'] ?>" class="btn btn-primary btn-sm">Update Status</a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php foreach ($today_services as $job): ?>
        <div style="display:flex;align-items:center;gap:16px;padding:16px 20px;border-bottom:1px solid var(--border-light);">
            <div style="width:44px;height:44px;background:rgba(59,130,246,0.1);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;">🔧</div>
            <div style="flex:1;">
                <div style="font-size:0.9rem;font-weight:700;color:var(--text);"><?= htmlspecialchars($job['request_number'] ?? '#'.$job['id']) ?></div>
                <div style="font-size:0.8rem;color:var(--text-muted);"><?= getServiceTypeLabel($job['service_type']) ?></div>
                <div style="font-size:0.78rem;color:var(--text-muted);">Customer: <?= htmlspecialchars($job['customer_name']) ?> | <?= htmlspecialchars($job['customer_phone']) ?></div>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;align-items:flex-end;">
                <?= getUrgencyBadge($job['urgency']) ?>
                <a href="<?= APP_URL ?>/technician/update_status.php?type=service&id=<?= $job['id'] ?>" class="btn btn-primary btn-sm">Update Status</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php else: ?>
<div class="card" style="margin-bottom:24px;">
    <div class="card-body">
        <div class="empty-state" style="padding:32px 20px;">
            <span class="empty-icon">🌞</span>
            <h4>No jobs scheduled for today</h4>
            <p>Check your upcoming assignments below.</p>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="grid-2" style="gap:24px;">
    <!-- Upcoming Assignments -->
    <div class="card">
        <div class="card-header">
            <div>
                <h5>Upcoming (Next 7 Days)</h5>
            </div>
            <a href="<?= APP_URL ?>/technician/schedule.php" class="btn btn-light btn-sm">Full Schedule</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if ($upcoming): ?>
                <?php foreach ($upcoming as $job): ?>
                <div style="display:flex;align-items:center;gap:12px;padding:12px 18px;border-bottom:1px solid var(--border-light);">
                    <div style="min-width:46px;text-align:center;">
                        <div style="font-size:1.1rem;font-weight:800;color:var(--primary);"><?= date('d', strtotime($job['preferred_date'])) ?></div>
                        <div style="font-size:0.68rem;color:var(--text-muted);text-transform:uppercase;"><?= date('M', strtotime($job['preferred_date'])) ?></div>
                    </div>
                    <div style="flex:1;">
                        <div style="font-size:0.83rem;font-weight:700;color:var(--text);">
                            <?= $job['type'] === 'installation' ? '☀️' : '🔧' ?>
                            <?= htmlspecialchars($job['request_number'] ?? '#'.$job['id']) ?>
                        </div>
                        <div style="font-size:0.76rem;color:var(--text-muted);">
                            <?= $job['type'] === 'installation' ? htmlspecialchars($job['pkg_name'] ?? 'Installation') : getServiceTypeLabel($job['service_type']) ?>
                            — <?= htmlspecialchars($job['customer_name']) ?>
                        </div>
                    </div>
                    <?= getStatusBadge($job['status']) ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <div class="empty-state" style="padding:32px 20px;">
                <span class="empty-icon">📅</span>
                <h4>No upcoming assignments</h4>
                <p>Your schedule for the next 7 days is clear.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Completions & Profile -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <?php if ($techProfile): ?>
        <div class="card" style="background:linear-gradient(135deg,var(--primary-dark),#0f2d4a);color:#fff;">
            <div class="card-body" style="padding:20px 24px;">
                <div style="font-size:0.75rem;text-transform:uppercase;letter-spacing:1px;opacity:0.7;margin-bottom:12px;">My Status</div>
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                    <div>
                        <div style="font-size:0.85rem;opacity:0.8;">Availability</div>
                        <div style="font-size:1.1rem;font-weight:700;"><?= ucfirst($techProfile['availability']) ?></div>
                    </div>
                    <div>
                        <div style="font-size:0.85rem;opacity:0.8;">Specialization</div>
                        <div style="font-size:1rem;font-weight:600;"><?= htmlspecialchars($techProfile['specialization'] ?? '—') ?></div>
                    </div>
                    <div>
                        <div style="font-size:0.85rem;opacity:0.8;">Experience</div>
                        <div style="font-size:1rem;font-weight:600;"><?= $techProfile['experience_years'] ?> Years</div>
                    </div>
                </div>
                <a href="<?= APP_URL ?>/profile.php" style="display:inline-block;margin-top:16px;padding:6px 16px;background:rgba(255,255,255,0.15);border-radius:8px;color:#fff;font-size:0.8rem;text-decoration:none;">Edit Profile →</a>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5>Recent Completions</h5>
                <a href="<?= APP_URL ?>/technician/assignments.php" class="btn btn-light btn-sm">View All</a>
            </div>
            <div class="card-body" style="padding:0;">
                <?php if ($recent_completed): ?>
                    <?php foreach ($recent_completed as $job): ?>
                    <div style="display:flex;align-items:center;gap:12px;padding:12px 18px;border-bottom:1px solid var(--border-light);">
                        <span style="font-size:1.3rem;"><?= $job['type'] === 'installation' ? '☀️' : '🔧' ?></span>
                        <div style="flex:1;">
                            <div style="font-size:0.83rem;font-weight:600;color:var(--text);"><?= htmlspecialchars($job['request_number'] ?? '#'.$job['id']) ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($job['customer_name']) ?></div>
                        </div>
                        <div style="text-align:right;">
                            <span class="badge badge-success">Done</span>
                            <?php if ($job['completion_date']): ?>
                            <div style="font-size:0.72rem;color:var(--text-muted);margin-top:4px;"><?= date('d M', strtotime($job['completion_date'])) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                <div class="empty-state" style="padding:28px 20px;">
                    <span class="empty-icon">✅</span>
                    <h4>No completions yet</h4>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
