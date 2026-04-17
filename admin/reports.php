<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$page_title   = 'Reports & Analytics';
$current_page = 'reports';
$layout       = 'dashboard';

// --- Date range filter ---
$range = $_GET['range'] ?? '6months';
$rangeMap = [
    '1month'  => ['1 MONTH',  '1 month'],
    '3months' => ['3 MONTH',  '3 months'],
    '6months' => ['6 MONTH',  '6 months'],
    '1year'   => ['12 MONTH', '1 year'],
];
$intervalSQL = $rangeMap[$range][0] ?? '6 MONTH';
$rangeLabel  = $rangeMap[$range][1] ?? '6 months';

// ── Revenue by month (installations + services) ──────────────────────────────
$instRevStmt = $pdo->query("
    SELECT DATE_FORMAT(completion_date,'%b %Y') as mon,
           DATE_FORMAT(completion_date,'%Y-%m')  as sort_key,
           COALESCE(SUM(actual_cost),0)           as rev
    FROM installation_requests
    WHERE status='completed'
      AND completion_date >= DATE_SUB(CURDATE(), INTERVAL $intervalSQL)
    GROUP BY DATE_FORMAT(completion_date,'%Y-%m')
    ORDER BY sort_key
");
$instRevRows = $instRevStmt->fetchAll();

$svcRevStmt = $pdo->query("
    SELECT DATE_FORMAT(completion_date,'%b %Y') as mon,
           DATE_FORMAT(completion_date,'%Y-%m')  as sort_key,
           COALESCE(SUM(cost),0)                 as rev
    FROM service_requests
    WHERE status='completed'
      AND completion_date >= DATE_SUB(CURDATE(), INTERVAL $intervalSQL)
    GROUP BY DATE_FORMAT(completion_date,'%Y-%m')
    ORDER BY sort_key
");
$svcRevRows = $svcRevStmt->fetchAll();

// Merge both into one month-keyed array
$revenueByMonth = [];
foreach ($instRevRows as $r) {
    $revenueByMonth[$r['sort_key']] = [
        'mon'     => $r['mon'],
        'install' => (float)$r['rev'],
        'service' => 0,
    ];
}
foreach ($svcRevRows as $r) {
    if (!isset($revenueByMonth[$r['sort_key']])) {
        $revenueByMonth[$r['sort_key']] = ['mon' => $r['mon'], 'install' => 0, 'service' => 0];
    }
    $revenueByMonth[$r['sort_key']]['service'] += (float)$r['rev'];
}
ksort($revenueByMonth);

$rev_labels   = array_column(array_values($revenueByMonth), 'mon');
$rev_install  = array_column(array_values($revenueByMonth), 'install');
$rev_service  = array_column(array_values($revenueByMonth), 'service');

// ── Installation status distribution ─────────────────────────────────────────
$instStatusRows = $pdo->query("SELECT status, COUNT(*) as cnt FROM installation_requests GROUP BY status")->fetchAll();
$inst_status_labels = array_map(fn($r) => ucfirst(str_replace('_',' ',$r['status'])), $instStatusRows);
$inst_status_counts = array_column($instStatusRows, 'cnt');

// ── Service request by type ───────────────────────────────────────────────────
$svcTypeRows = $pdo->query("SELECT service_type, COUNT(*) as cnt FROM service_requests GROUP BY service_type ORDER BY cnt DESC")->fetchAll();
$svc_type_labels = array_map(fn($r) => getServiceTypeLabel($r['service_type']), $svcTypeRows);
$svc_type_counts  = array_column($svcTypeRows, 'cnt');

// ── Weekly new requests (last 8 weeks) ───────────────────────────────────────
$weeklyInst = $pdo->query("
    SELECT YEARWEEK(created_at,1) as wk, COUNT(*) as cnt
    FROM installation_requests
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 8 WEEK)
    GROUP BY wk ORDER BY wk
")->fetchAll();
$weeklySvc = $pdo->query("
    SELECT YEARWEEK(created_at,1) as wk, COUNT(*) as cnt
    FROM service_requests
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 8 WEEK)
    GROUP BY wk ORDER BY wk
")->fetchAll();

// Merge weekly
$weeklyMap = [];
foreach ($weeklyInst as $r) {
    $weeklyMap[$r['wk']] = ['install' => (int)$r['cnt'], 'service' => 0, 'label' => 'Wk '.$r['wk']];
}
foreach ($weeklySvc as $r) {
    if (!isset($weeklyMap[$r['wk']])) $weeklyMap[$r['wk']] = ['install' => 0, 'service' => 0, 'label' => 'Wk '.$r['wk']];
    $weeklyMap[$r['wk']]['service'] = (int)$r['cnt'];
}
ksort($weeklyMap);
$weekly_labels  = array_values(array_map(fn($r) => $r['label'], $weeklyMap));
$weekly_install = array_values(array_map(fn($r) => $r['install'], $weeklyMap));
$weekly_service = array_values(array_map(fn($r) => $r['service'], $weeklyMap));

// ── Power generation stats (last 12 months) ───────────────────────────────────
$pgRows = $pdo->query("
    SELECT DATE_FORMAT(record_date,'%b %Y') as mon,
           DATE_FORMAT(record_date,'%Y-%m')  as sort_key,
           SUM(units_generated)              as gen,
           SUM(units_exported)               as exp,
           SUM(savings_amount)               as sav
    FROM power_generation
    WHERE record_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY sort_key
    ORDER BY sort_key
")->fetchAll();
$pg_labels  = array_column($pgRows, 'mon');
$pg_gen     = array_map(fn($r) => round((float)$r['gen'], 1), $pgRows);
$pg_savings = array_map(fn($r) => round((float)$r['sav'], 2), $pgRows);

// ── Summary KPIs ──────────────────────────────────────────────────────────────
$totalRevenue    = $pdo->query("SELECT COALESCE(SUM(actual_cost),0) FROM installation_requests WHERE status='completed'")->fetchColumn();
$totalSvcRevenue = $pdo->query("SELECT COALESCE(SUM(cost),0) FROM service_requests WHERE status='completed'")->fetchColumn();
$totalRequests   = $pdo->query("SELECT COUNT(*) FROM installation_requests")->fetchColumn();
$totalSvcReqs    = $pdo->query("SELECT COUNT(*) FROM service_requests")->fetchColumn();
$completionRate  = $totalRequests > 0
    ? round($pdo->query("SELECT COUNT(*) FROM installation_requests WHERE status='completed'")->fetchColumn() / $totalRequests * 100)
    : 0;
$avgCost         = $pdo->query("SELECT COALESCE(AVG(actual_cost),0) FROM installation_requests WHERE status='completed'")->fetchColumn();
$totalPowerGen   = $pdo->query("SELECT COALESCE(SUM(units_generated),0) FROM power_generation")->fetchColumn();
$totalCO2Saved   = round((float)$totalPowerGen * 0.82, 0);

// ── Top Technicians ───────────────────────────────────────────────────────────
$topTechs = $pdo->query("
    SELECT u.name, tp.rating, tp.total_jobs, tp.specialization,
           (SELECT COUNT(*) FROM installation_requests WHERE assigned_technician=u.id AND status='completed') as inst_done,
           (SELECT COUNT(*) FROM service_requests WHERE assigned_technician=u.id AND status='completed') as svc_done
    FROM users u
    JOIN technician_profiles tp ON u.id=tp.user_id
    WHERE u.role='technician' AND u.status='active'
    ORDER BY tp.total_jobs DESC, tp.rating DESC
    LIMIT 5
")->fetchAll();

// ── Customer growth (new customers per month, last 6 months) ─────────────────
$custGrowthRows = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%b %Y') as mon,
           DATE_FORMAT(created_at,'%Y-%m')  as sort_key,
           COUNT(*) as cnt
    FROM users
    WHERE role='customer'
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY sort_key
    ORDER BY sort_key
")->fetchAll();
$cg_labels = array_column($custGrowthRows, 'mon');
$cg_counts = array_column($custGrowthRows, 'cnt');

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header-row">
    <div>
        <h2>Reports &amp; Analytics</h2>
        <p>Platform performance metrics and data insights</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
        <form method="GET" style="display:flex;gap:8px;align-items:center;">
            <label style="font-size:13px;color:var(--text-muted);">Period:</label>
            <select name="range" class="form-control" style="width:auto;padding:6px 12px;font-size:13px;" onchange="this.form.submit()">
                <option value="1month"  <?= $range==='1month'  ? 'selected':'' ?>>Last 1 Month</option>
                <option value="3months" <?= $range==='3months' ? 'selected':'' ?>>Last 3 Months</option>
                <option value="6months" <?= $range==='6months' ? 'selected':'' ?>>Last 6 Months</option>
                <option value="1year"   <?= $range==='1year'   ? 'selected':'' ?>>Last 1 Year</option>
            </select>
        </form>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card stat-primary">
        <div class="stat-icon"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
        <div class="stat-value"><?= formatCurrency((float)$totalRevenue + (float)$totalSvcRevenue) ?></div>
        <div class="stat-label">Total Revenue</div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-icon"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></div>
        <div class="stat-value"><?= (int)$totalRequests + (int)$totalSvcReqs ?></div>
        <div class="stat-label">Total Requests</div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-icon"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
        <div class="stat-value"><?= $completionRate ?>%</div>
        <div class="stat-label">Completion Rate</div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-icon"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg></div>
        <div class="stat-value"><?= number_format((float)$totalPowerGen, 0) ?> kWh</div>
        <div class="stat-label">Total Power Generated</div>
    </div>
</div>

<!-- Row 1: Revenue Chart + Status Donut -->
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Revenue Breakdown</h3>
            <span style="font-size:12px;color:var(--text-muted);">Last <?= $rangeLabel ?></span>
        </div>
        <div class="card-body">
            <canvas id="revenueChart" height="220"></canvas>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Installation Status</h3>
            <span style="font-size:12px;color:var(--text-muted);">All time</span>
        </div>
        <div class="card-body" style="display:flex;align-items:center;justify-content:center;">
            <canvas id="statusDonut" height="220" style="max-width:260px;"></canvas>
        </div>
    </div>
</div>

<!-- Row 2: Weekly Requests + Service Types -->
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Weekly New Requests</h3>
            <span style="font-size:12px;color:var(--text-muted);">Last 8 weeks</span>
        </div>
        <div class="card-body">
            <canvas id="weeklyChart" height="220"></canvas>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Service Requests by Type</h3>
            <span style="font-size:12px;color:var(--text-muted);">All time</span>
        </div>
        <div class="card-body" style="display:flex;align-items:center;justify-content:center;">
            <canvas id="svcTypeChart" height="220" style="max-width:280px;"></canvas>
        </div>
    </div>
</div>

<!-- Row 3: Power Generation + Customer Growth -->
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Power Generation (kWh)</h3>
            <span style="font-size:12px;color:var(--text-muted);">Last 12 months</span>
        </div>
        <div class="card-body">
            <canvas id="powerChart" height="220"></canvas>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Customer Growth</h3>
            <span style="font-size:12px;color:var(--text-muted);">New customers per month</span>
        </div>
        <div class="card-body">
            <canvas id="custGrowthChart" height="220"></canvas>
        </div>
    </div>
</div>

<!-- Row 4: Top Technicians + Additional KPIs -->
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Top Technicians</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if ($topTechs): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Specialization</th>
                        <th>Rating</th>
                        <th>Jobs Done</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topTechs as $t): ?>
                    <tr>
                        <td><?= sanitize($t['name']) ?></td>
                        <td style="font-size:12px;color:var(--text-muted);"><?= sanitize($t['specialization'] ?? '—') ?></td>
                        <td>
                            <span style="color:#f59e0b;font-weight:600;">
                                <?= number_format((float)$t['rating'],1) ?> &#9733;
                            </span>
                        </td>
                        <td><?= (int)$t['inst_done'] + (int)$t['svc_done'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state"><p>No technician data yet.</p></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Environmental Impact</h3>
        </div>
        <div class="card-body">
            <div class="stats-grid" style="grid-template-columns:1fr 1fr;">
                <div style="text-align:center;padding:20px;background:var(--bg-light);border-radius:10px;">
                    <div style="font-size:28px;font-weight:700;color:#10b981;"><?= number_format($totalCO2Saved) ?></div>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">kg CO&#8322; Saved</div>
                </div>
                <div style="text-align:center;padding:20px;background:var(--bg-light);border-radius:10px;">
                    <div style="font-size:28px;font-weight:700;color:#0f2d4a;"><?= number_format((float)$totalPowerGen, 0) ?></div>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">kWh Generated</div>
                </div>
                <div style="text-align:center;padding:20px;background:var(--bg-light);border-radius:10px;">
                    <div style="font-size:28px;font-weight:700;color:#f59e0b;"><?= formatCurrency($avgCost) ?></div>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">Avg Install Cost</div>
                </div>
                <div style="text-align:center;padding:20px;background:var(--bg-light);border-radius:10px;">
                    <div style="font-size:28px;font-weight:700;color:#3b82f6;"><?= (int)$totalSvcReqs ?></div>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">Service Requests</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Scripts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const chartDefaults = {
    font: { family: "'Inter', sans-serif", size: 12 },
    color: '#6b7280',
};
Chart.defaults.font.family = chartDefaults.font.family;
Chart.defaults.font.size   = chartDefaults.font.size;
Chart.defaults.color       = chartDefaults.color;

// 1. Revenue Chart (grouped bar)
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($rev_labels ?: ['No Data']) ?>,
        datasets: [
            {
                label: 'Installation Revenue (₹)',
                data: <?= json_encode($rev_install ?: [0]) ?>,
                backgroundColor: 'rgba(245,158,11,0.85)',
                borderRadius: 6,
            },
            {
                label: 'Service Revenue (₹)',
                data: <?= json_encode($rev_service ?: [0]) ?>,
                backgroundColor: 'rgba(16,185,129,0.85)',
                borderRadius: 6,
            }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { callback: v => '₹' + v.toLocaleString('en-IN') },
                grid: { color: 'rgba(0,0,0,0.05)' }
            },
            x: { grid: { display: false } }
        }
    }
});

// 2. Status Donut
new Chart(document.getElementById('statusDonut'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($inst_status_labels ?: ['No Data']) ?>,
        datasets: [{
            data: <?= json_encode($inst_status_counts ?: [1]) ?>,
            backgroundColor: ['#f59e0b','#3b82f6','#8b5cf6','#f97316','#10b981','#ef4444'],
            borderWidth: 2,
            borderColor: '#fff',
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom', labels: { padding: 12, boxWidth: 14 } }
        },
        cutout: '60%'
    }
});

// 3. Weekly Requests Chart
new Chart(document.getElementById('weeklyChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($weekly_labels ?: ['No Data']) ?>,
        datasets: [
            {
                label: 'Installations',
                data: <?= json_encode($weekly_install ?: [0]) ?>,
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245,158,11,0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#f59e0b',
            },
            {
                label: 'Services',
                data: <?= json_encode($weekly_service ?: [0]) ?>,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16,185,129,0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#10b981',
            }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' }, ticks: { precision: 0 } },
            x: { grid: { display: false } }
        }
    }
});

// 4. Service Type Pie
new Chart(document.getElementById('svcTypeChart'), {
    type: 'pie',
    data: {
        labels: <?= json_encode($svc_type_labels ?: ['No Data']) ?>,
        datasets: [{
            data: <?= json_encode($svc_type_counts ?: [1]) ?>,
            backgroundColor: ['#f59e0b','#10b981','#3b82f6','#8b5cf6','#f97316','#ef4444','#06b6d4','#84cc16'],
            borderWidth: 2,
            borderColor: '#fff',
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom', labels: { padding: 10, boxWidth: 14, font: { size: 11 } } }
        }
    }
});

// 5. Power Generation Chart
new Chart(document.getElementById('powerChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($pg_labels ?: ['No Data']) ?>,
        datasets: [
            {
                label: 'Units Generated (kWh)',
                data: <?= json_encode($pg_gen ?: [0]) ?>,
                backgroundColor: 'rgba(245,158,11,0.85)',
                borderRadius: 6,
                yAxisID: 'y',
            },
            {
                label: 'Savings (₹)',
                data: <?= json_encode($pg_savings ?: [0]) ?>,
                type: 'line',
                borderColor: '#10b981',
                backgroundColor: 'rgba(16,185,129,0.1)',
                tension: 0.4,
                fill: false,
                pointBackgroundColor: '#10b981',
                yAxisID: 'y1',
            }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: {
            y:  { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' }, position: 'left',  title: { display: true, text: 'kWh' } },
            y1: { beginAtZero: true, grid: { drawOnChartArea: false },      position: 'right', title: { display: true, text: '₹ Savings' }, ticks: { callback: v => '₹' + v.toLocaleString('en-IN') } },
            x:  { grid: { display: false } }
        }
    }
});

// 6. Customer Growth Chart
new Chart(document.getElementById('custGrowthChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($cg_labels ?: ['No Data']) ?>,
        datasets: [{
            label: 'New Customers',
            data: <?= json_encode($cg_counts ?: [0]) ?>,
            backgroundColor: 'rgba(15,45,74,0.8)',
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' }, ticks: { precision: 0 } },
            x: { grid: { display: false } }
        }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
