<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('technician');

$page_title   = 'My Schedule';
$current_page = 'schedule';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

// Current month/year
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');

// Clamp
if ($month < 1)  { $month = 12; $year--; }
if ($month > 12) { $month = 1;  $year++; }

$prev_month = $month - 1; $prev_year = $year;
if ($prev_month < 1) { $prev_month = 12; $prev_year--; }
$next_month = $month + 1; $next_year = $year;
if ($next_month > 13) { $next_month = 1; $next_year++; }

// Get all jobs for this month
$start = sprintf('%04d-%02d-01', $year, $month);
$end   = date('Y-m-t', strtotime($start));

$instStmt = $pdo->prepare("SELECT ir.id, ir.request_number, ir.preferred_date, ir.status, ir.city, 'installation' as type, u.name as customer_name, p.name as pkg_name, NULL as urgency, NULL as service_type FROM installation_requests ir JOIN users u ON ir.customer_id=u.id LEFT JOIN packages p ON ir.package_id=p.id WHERE ir.assigned_technician=? AND ir.preferred_date BETWEEN ? AND ? AND ir.status != 'cancelled'");
$instStmt->execute([$uid, $start, $end]);
$inst_jobs = $instStmt->fetchAll();

$svcStmt = $pdo->prepare("SELECT sr.id, sr.request_number, sr.preferred_date, sr.status, NULL as city, 'service' as type, u.name as customer_name, NULL as pkg_name, sr.urgency, sr.service_type FROM service_requests sr JOIN users u ON sr.customer_id=u.id WHERE sr.assigned_technician=? AND sr.preferred_date BETWEEN ? AND ? AND sr.status != 'cancelled'");
$svcStmt->execute([$uid, $start, $end]);
$svc_jobs = $svcStmt->fetchAll();

// Index by date
$jobs_by_date = [];
foreach (array_merge($inst_jobs, $svc_jobs) as $j) {
    $jobs_by_date[$j['preferred_date']][] = $j;
}

// Month stats
$total_this_month = count($inst_jobs) + count($svc_jobs);
$done_this_month  = count(array_filter(array_merge($inst_jobs, $svc_jobs), fn($j) => $j['status'] === 'completed'));

include __DIR__ . '/../includes/header.php';

$days_in_month = (int)date('t', strtotime($start));
$first_dow     = (int)date('w', strtotime($start)); // 0=Sun
?>

<div class="page-header-row">
    <div>
        <h2>My Schedule</h2>
        <p>Calendar view of your assigned jobs</p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= APP_URL ?>/technician/assignments.php" class="btn btn-outline btn-sm">📋 Installations</a>
        <a href="<?= APP_URL ?>/technician/service_jobs.php" class="btn btn-primary btn-sm">🔧 Service Jobs</a>
    </div>
</div>

<?php showFlash(); ?>

<!-- Month Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
    <div class="stat-card stat-primary">
        <div class="stat-icon">📅</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $total_this_month ?></div>
            <div class="stat-label">Jobs This Month</div>
        </div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-icon">✅</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $done_this_month ?></div>
            <div class="stat-label">Completed</div>
        </div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-icon">⏳</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= $total_this_month - $done_this_month ?></div>
            <div class="stat-label">Remaining</div>
        </div>
    </div>
</div>

<!-- Calendar -->
<div class="card">
    <div class="card-header" style="background:var(--primary-dark);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
        <div style="display:flex;align-items:center;gap:16px;">
            <a href="?month=<?= $prev_month ?>&year=<?= $prev_year ?>" style="color:#fff;font-size:1.3rem;text-decoration:none;padding:4px 8px;border-radius:6px;background:rgba(255,255,255,0.1);">‹</a>
            <h5 style="font-size:1.1rem;font-weight:700;margin:0;"><?= date('F Y', strtotime($start)) ?></h5>
            <a href="?month=<?= $next_month ?>&year=<?= $next_year ?>" style="color:#fff;font-size:1.3rem;text-decoration:none;padding:4px 8px;border-radius:6px;background:rgba(255,255,255,0.1);">›</a>
        </div>
        <a href="?month=<?= date('m') ?>&year=<?= date('Y') ?>" style="font-size:0.8rem;color:rgba(255,255,255,0.7);text-decoration:none;border:1px solid rgba(255,255,255,0.3);padding:5px 12px;border-radius:8px;">Today</a>
    </div>
    <div class="card-body" style="padding:0;">
        <!-- Day headers -->
        <div style="display:grid;grid-template-columns:repeat(7,1fr);border-bottom:1px solid var(--border);">
            <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
            <div style="text-align:center;padding:10px;font-size:0.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;background:var(--bg-secondary);"><?= $d ?></div>
            <?php endforeach; ?>
        </div>

        <!-- Days grid -->
        <div style="display:grid;grid-template-columns:repeat(7,1fr);">
            <!-- Empty cells before first day -->
            <?php for ($i = 0; $i < $first_dow; $i++): ?>
            <div style="min-height:90px;border-right:1px solid var(--border-light);border-bottom:1px solid var(--border-light);background:#fafafa;"></div>
            <?php endfor; ?>

            <?php for ($day = 1; $day <= $days_in_month; $day++):
                $dateStr   = sprintf('%04d-%02d-%02d', $year, $month, $day);
                $dayJobs   = $jobs_by_date[$dateStr] ?? [];
                $isToday   = ($dateStr === date('Y-m-d'));
                $isPast    = ($dateStr < date('Y-m-d'));
            ?>
            <div style="min-height:90px;border-right:1px solid var(--border-light);border-bottom:1px solid var(--border-light);padding:6px;background:<?= $isToday ? 'rgba(245,158,11,0.05)' : '#fff' ?>;">
                <div style="font-size:0.85rem;font-weight:<?= $isToday ? '800' : '500' ?>;color:<?= $isToday ? 'var(--primary)' : ($isPast ? 'var(--text-muted)' : 'var(--text)') ?>;margin-bottom:4px;width:24px;height:24px;border-radius:50%;<?= $isToday ? 'background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;' : '' ?>">
                    <?= $day ?>
                </div>
                <?php foreach (array_slice($dayJobs, 0, 3) as $j): ?>
                <?php $jColor = $j['type'] === 'installation' ? '#f59e0b' : '#3b82f6'; ?>
                <a href="<?= APP_URL ?>/technician/update_status.php?type=<?= $j['type'] ?>&id=<?= $j['id'] ?>" title="<?= htmlspecialchars($j['customer_name']) ?>"
                   style="display:block;background:<?= $jColor ?>22;border-left:3px solid <?= $jColor ?>;padding:2px 5px;border-radius:3px;font-size:0.68rem;color:var(--text);text-decoration:none;margin-bottom:3px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;">
                    <?= $j['type'] === 'installation' ? '☀️' : '🔧' ?> <?= htmlspecialchars(substr($j['customer_name'],0,12)) ?>
                </a>
                <?php endforeach; ?>
                <?php if (count($dayJobs) > 3): ?>
                <div style="font-size:0.65rem;color:var(--text-muted);padding:2px 5px;">+<?= count($dayJobs) - 3 ?> more</div>
                <?php endif; ?>
            </div>
            <?php endfor; ?>

            <!-- Trailing empty cells -->
            <?php
            $total_cells = $first_dow + $days_in_month;
            $trailing    = (7 - ($total_cells % 7)) % 7;
            for ($i = 0; $i < $trailing; $i++):
            ?>
            <div style="min-height:90px;border-right:1px solid var(--border-light);border-bottom:1px solid var(--border-light);background:#fafafa;"></div>
            <?php endfor; ?>
        </div>
    </div>
</div>

<!-- Legend -->
<div style="display:flex;gap:20px;margin-top:16px;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:8px;font-size:0.8rem;color:var(--text-muted);">
        <div style="width:14px;height:14px;background:#f59e0b44;border-left:3px solid #f59e0b;border-radius:2px;"></div> Installation Job
    </div>
    <div style="display:flex;align-items:center;gap:8px;font-size:0.8rem;color:var(--text-muted);">
        <div style="width:14px;height:14px;background:#3b82f644;border-left:3px solid #3b82f6;border-radius:2px;"></div> Service Job
    </div>
    <div style="display:flex;align-items:center;gap:8px;font-size:0.8rem;color:var(--text-muted);">
        <div style="width:20px;height:20px;background:var(--primary);border-radius:50%;"></div> Today
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
