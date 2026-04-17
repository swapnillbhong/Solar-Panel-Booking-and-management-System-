<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('customer');

$page_title   = 'Power Dashboard';
$current_page = 'power';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

// Get customer's installations (completed)
$instStmt = $pdo->prepare("SELECT ir.id, ir.request_number, ir.city, p.name as pkg_name, p.capacity_kw FROM installation_requests ir LEFT JOIN packages p ON ir.package_id=p.id WHERE ir.customer_id=? AND ir.status='completed' ORDER BY ir.created_at DESC");
$instStmt->execute([$uid]);
$installations = $instStmt->fetchAll();

$selected_inst = isset($_GET['inst_id']) ? (int)$_GET['inst_id'] : ($installations[0]['id'] ?? 0);
$period        = $_GET['period'] ?? '30';

// Summary totals
$totals = $pdo->prepare("SELECT COALESCE(SUM(units_generated),0) as total_gen, COALESCE(SUM(units_consumed),0) as total_con, COALESCE(SUM(units_exported),0) as total_exp, COALESCE(SUM(savings_amount),0) as total_sav FROM power_generation WHERE customer_id=?");
$totals->execute([$uid]);
$summary = $totals->fetch();

// Period-specific totals for selected installation
if ($selected_inst) {
    $pStmt = $pdo->prepare("SELECT COALESCE(SUM(units_generated),0) as gen, COALESCE(SUM(savings_amount),0) as sav FROM power_generation WHERE installation_id=? AND record_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)");
    $pStmt->execute([$selected_inst, $period]);
    $period_totals = $pStmt->fetch();

    // Daily data for chart
    $chartStmt = $pdo->prepare("SELECT record_date, units_generated, units_consumed, units_exported, savings_amount, weather_condition FROM power_generation WHERE installation_id=? AND record_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY) ORDER BY record_date ASC");
    $chartStmt->execute([$selected_inst, $period]);
    $chartData = $chartStmt->fetchAll();

    // Monthly aggregation
    $monthStmt = $pdo->prepare("SELECT DATE_FORMAT(record_date,'%b %Y') as month, SUM(units_generated) as gen, SUM(savings_amount) as sav FROM power_generation WHERE installation_id=? GROUP BY DATE_FORMAT(record_date,'%Y-%m') ORDER BY MIN(record_date) DESC LIMIT 12");
    $monthStmt->execute([$selected_inst]);
    $monthlyData = $monthStmt->fetchAll();
} else {
    $period_totals = ['gen' => 0, 'sav' => 0];
    $chartData     = [];
    $monthlyData   = [];
}

// Build chart arrays
$chart_labels  = [];
$chart_gen     = [];
$chart_con     = [];
$chart_exp     = [];
foreach ($chartData as $row) {
    $chart_labels[] = date('d M', strtotime($row['record_date']));
    $chart_gen[]    = (float)$row['units_generated'];
    $chart_con[]    = (float)$row['units_consumed'];
    $chart_exp[]    = (float)$row['units_exported'];
}

$monthly_labels  = [];
$monthly_gen     = [];
$monthly_sav     = [];
foreach (array_reverse($monthlyData) as $row) {
    $monthly_labels[] = $row['month'];
    $monthly_gen[]    = round((float)$row['gen'], 1);
    $monthly_sav[]    = round((float)$row['sav'], 0);
}

// Latest record
$latest = null;
if ($selected_inst) {
    $lStmt = $pdo->prepare("SELECT * FROM power_generation WHERE installation_id=? ORDER BY record_date DESC LIMIT 1");
    $lStmt->execute([$selected_inst]);
    $latest = $lStmt->fetch();
}

// Log new reading (POST)
$form_error = '';
$form_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_reading'])) {
    $inst_id    = (int)$_POST['installation_id'];
    $rec_date   = sanitize($_POST['record_date']);
    $gen        = (float)$_POST['units_generated'];
    $con        = (float)$_POST['units_consumed'];
    $exp        = max(0, $gen - $con);
    $sav        = round($gen * 7, 2); // ₹7/unit
    $weather    = sanitize($_POST['weather_condition']);
    $notes      = sanitize($_POST['notes'] ?? '');

    // Verify installation belongs to this customer
    $chk = $pdo->prepare("SELECT id FROM installation_requests WHERE id=? AND customer_id=? AND status='completed'");
    $chk->execute([$inst_id, $uid]);
    if ($chk->fetch()) {
        // Check duplicate
        $dup = $pdo->prepare("SELECT id FROM power_generation WHERE installation_id=? AND record_date=?");
        $dup->execute([$inst_id, $rec_date]);
        if ($dup->fetch()) {
            $form_error = 'A reading for this date already exists. Please choose a different date.';
        } else {
            $ins = $pdo->prepare("INSERT INTO power_generation (installation_id, customer_id, record_date, units_generated, units_consumed, units_exported, savings_amount, weather_condition, notes) VALUES (?,?,?,?,?,?,?,?,?)");
            $ins->execute([$inst_id, $uid, $rec_date, $gen, $con, $exp, $sav, $weather, $notes]);
            setFlash('success', 'Power reading logged successfully!');
            redirect(APP_URL . '/customer/power_dashboard.php?inst_id=' . $inst_id);
        }
    } else {
        $form_error = 'Invalid installation selected.';
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>⚡ Power Generation Dashboard</h2>
        <p>Track your solar power output, consumption and savings</p>
    </div>
    <?php if ($installations): ?>
    <button class="btn btn-primary btn-sm" onclick="document.getElementById('logModal').style.display='flex'">+ Log Reading</button>
    <?php endif; ?>
</div>

<?php showFlash(); ?>
<?php if ($form_error): ?>
<div class="alert alert-danger alert-dismissible"><span><?= $form_error ?></span><button onclick="this.parentElement.remove()" class="alert-close">&times;</button></div>
<?php endif; ?>

<?php if (!$installations): ?>
<div class="card">
    <div class="card-body">
        <div class="empty-state">
            <span class="empty-icon">⚡</span>
            <h4>No Completed Installations</h4>
            <p>Power tracking is available after your solar installation is completed. Check back once your installation is done!</p>
            <a href="<?= APP_URL ?>/customer/booking.php" class="btn btn-primary btn-sm">Book Installation</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; exit(); ?>
<?php endif; ?>

<!-- Installation & Period Selector -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-body" style="padding:16px 24px;">
        <form method="GET" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;">
            <div style="flex:1;min-width:220px;">
                <label style="font-size:0.78rem;font-weight:600;color:var(--text-muted);margin-bottom:4px;display:block;">INSTALLATION</label>
                <select name="inst_id" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($installations as $inst): ?>
                    <option value="<?= $inst['id'] ?>" <?= $selected_inst == $inst['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($inst['request_number'] ?? '#'.$inst['id']) ?> — <?= htmlspecialchars($inst['pkg_name'] ?? 'Custom') ?> (<?= htmlspecialchars($inst['city'] ?? '') ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="font-size:0.78rem;font-weight:600;color:var(--text-muted);margin-bottom:4px;display:block;">PERIOD</label>
                <select name="period" class="form-control" onchange="this.form.submit()">
                    <option value="7"  <?= $period == 7  ? 'selected' : '' ?>>Last 7 Days</option>
                    <option value="30" <?= $period == 30 ? 'selected' : '' ?>>Last 30 Days</option>
                    <option value="90" <?= $period == 90 ? 'selected' : '' ?>>Last 90 Days</option>
                    <option value="365"<?= $period == 365? 'selected' : '' ?>>Last 12 Months</option>
                </select>
            </div>
        </form>
    </div>
</div>

<!-- Stats Row -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card stat-primary">
        <div class="stat-icon">⚡</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= number_format((float)$summary['total_gen'], 1) ?></div>
            <div class="stat-label">Total Units Generated (kWh)</div>
            <div class="stat-change up">All time</div>
        </div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-icon">💰</div>
        <div class="stat-info-text">
            <div class="stat-number">₹<?= number_format((float)$summary['total_sav']) ?></div>
            <div class="stat-label">Total Savings</div>
            <div class="stat-change up">All time</div>
        </div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-icon">📤</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= number_format((float)$summary['total_exp'], 1) ?></div>
            <div class="stat-label">Units Exported</div>
            <div class="stat-change up">Grid feed-in</div>
        </div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-icon">📅</div>
        <div class="stat-info-text">
            <div class="stat-number"><?= number_format((float)$period_totals['gen'], 1) ?></div>
            <div class="stat-label">Generated (<?= $period ?>d)</div>
            <div class="stat-change up">₹<?= number_format((float)$period_totals['sav']) ?> saved</div>
        </div>
    </div>
</div>

<div class="grid-2" style="gap:24px;margin-bottom:24px;">
    <!-- Daily Generation Chart -->
    <div class="card">
        <div class="card-header">
            <div>
                <h5>Daily Generation vs Consumption</h5>
                <p>kWh over the selected period</p>
            </div>
        </div>
        <div class="card-body">
            <?php if ($chartData): ?>
            <canvas id="dailyChart" height="280"></canvas>
            <?php else: ?>
            <div class="empty-state" style="padding:40px 20px;">
                <span class="empty-icon">📊</span>
                <h4>No data for this period</h4>
                <p>Log your power readings to see charts here.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Monthly Summary Chart -->
    <div class="card">
        <div class="card-header">
            <div>
                <h5>Monthly Generation Summary</h5>
                <p>kWh per month</p>
            </div>
        </div>
        <div class="card-body">
            <?php if ($monthlyData): ?>
            <canvas id="monthlyChart" height="280"></canvas>
            <?php else: ?>
            <div class="empty-state" style="padding:40px 20px;">
                <span class="empty-icon">📈</span>
                <h4>No monthly data yet</h4>
                <p>Monthly charts will appear once you log readings.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid-2" style="gap:24px;margin-bottom:24px;">
    <!-- Latest Reading -->
    <div class="card">
        <div class="card-header"><h5>Latest Reading</h5></div>
        <div class="card-body">
            <?php if ($latest): ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <?php
                $metrics = [
                    ['📅', 'Date',           date('d M Y', strtotime($latest['record_date'])), '#f59e0b'],
                    ['⚡', 'Generated',      number_format((float)$latest['units_generated'],1).' kWh', '#10b981'],
                    ['🏠', 'Consumed',       number_format((float)$latest['units_consumed'],1).' kWh', '#3b82f6'],
                    ['📤', 'Exported',       number_format((float)$latest['units_exported'],1).' kWh', '#8b5cf6'],
                    ['💰', 'Savings',        '₹'.number_format((float)$latest['savings_amount'],2), '#10b981'],
                    ['🌤️', 'Weather',        ucfirst(str_replace('_',' ',$latest['weather_condition'])), '#6b7280'],
                ];
                foreach ($metrics as [$icon, $label, $value, $color]):
                ?>
                <div style="background:var(--bg-secondary);border-radius:var(--radius-sm);padding:14px;">
                    <div style="font-size:1.3rem;margin-bottom:4px;"><?= $icon ?></div>
                    <div style="font-size:0.72rem;color:var(--text-muted);font-weight:600;text-transform:uppercase;"><?= $label ?></div>
                    <div style="font-size:1rem;font-weight:700;color:<?= $color ?>;"><?= $value ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($latest['notes']): ?>
            <div style="margin-top:14px;padding:10px 14px;background:rgba(245,158,11,0.08);border-radius:var(--radius-sm);border-left:3px solid var(--primary);">
                <div style="font-size:0.78rem;color:var(--text-muted);">Notes</div>
                <div style="font-size:0.875rem;color:var(--text);"><?= htmlspecialchars($latest['notes']) ?></div>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <div class="empty-state" style="padding:32px 20px;">
                <span class="empty-icon">📋</span>
                <h4>No readings yet</h4>
                <p>Log your first power reading to see stats here.</p>
                <button class="btn btn-primary btn-sm" onclick="document.getElementById('logModal').style.display='flex'">Log Reading</button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Readings Table -->
    <div class="card">
        <div class="card-header">
            <h5>Recent Readings</h5>
            <button class="btn btn-primary btn-sm" onclick="document.getElementById('logModal').style.display='flex'">+ Log</button>
        </div>
        <div class="card-body" style="padding:0;overflow-x:auto;">
            <?php
            if ($selected_inst) {
                $recStmt = $pdo->prepare("SELECT * FROM power_generation WHERE installation_id=? ORDER BY record_date DESC LIMIT 10");
                $recStmt->execute([$selected_inst]);
                $recentReadings = $recStmt->fetchAll();
            } else {
                $recentReadings = [];
            }
            ?>
            <?php if ($recentReadings): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Generated</th>
                        <th>Consumed</th>
                        <th>Savings</th>
                        <th>Weather</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentReadings as $r): ?>
                    <tr>
                        <td><?= date('d M Y', strtotime($r['record_date'])) ?></td>
                        <td><strong style="color:var(--accent);"><?= number_format((float)$r['units_generated'],1) ?> kWh</strong></td>
                        <td><?= number_format((float)$r['units_consumed'],1) ?> kWh</td>
                        <td style="color:var(--accent);font-weight:600;">₹<?= number_format((float)$r['savings_amount'],2) ?></td>
                        <td>
                            <?php $wIcons = ['sunny'=>'☀️','partly_cloudy'=>'⛅','cloudy'=>'☁️','rainy'=>'🌧️']; ?>
                            <?= $wIcons[$r['weather_condition']] ?? '🌤️' ?> <?= ucfirst(str_replace('_',' ',$r['weather_condition'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state" style="padding:32px 20px;">
                <span class="empty-icon">📊</span>
                <h4>No readings logged</h4>
                <p>Start logging daily readings to track performance.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- CO2 & Environmental Impact -->
<?php if ((float)$summary['total_gen'] > 0):
    $co2_saved  = round((float)$summary['total_gen'] * 0.82, 1);
    $trees_eq   = round($co2_saved / 21, 1);
    $coal_saved = round($co2_saved / 2.2, 1);
?>
<div class="card" style="border:2px solid rgba(16,185,129,0.25);background:rgba(16,185,129,0.03);">
    <div class="card-header">
        <div>
            <h5>🌱 Environmental Impact</h5>
            <p>Your contribution to a cleaner planet</p>
        </div>
    </div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;text-align:center;">
            <div style="padding:20px;background:rgba(16,185,129,0.08);border-radius:var(--radius);">
                <div style="font-size:2.5rem;margin-bottom:8px;">🌿</div>
                <div style="font-size:1.8rem;font-weight:800;color:#10b981;"><?= number_format($co2_saved) ?> kg</div>
                <div style="font-size:0.85rem;color:var(--text-muted);">CO₂ Emissions Prevented</div>
            </div>
            <div style="padding:20px;background:rgba(16,185,129,0.08);border-radius:var(--radius);">
                <div style="font-size:2.5rem;margin-bottom:8px;">🌳</div>
                <div style="font-size:1.8rem;font-weight:800;color:#10b981;"><?= number_format($trees_eq) ?></div>
                <div style="font-size:0.85rem;color:var(--text-muted);">Trees Equivalent Planted</div>
            </div>
            <div style="padding:20px;background:rgba(16,185,129,0.08);border-radius:var(--radius);">
                <div style="font-size:2.5rem;margin-bottom:8px;">⛏️</div>
                <div style="font-size:1.8rem;font-weight:800;color:#10b981;"><?= number_format($coal_saved) ?> kg</div>
                <div style="font-size:0.85rem;color:var(--text-muted);">Coal Not Burned</div>
            </div>
            <div style="padding:20px;background:rgba(16,185,129,0.08);border-radius:var(--radius);">
                <div style="font-size:2.5rem;margin-bottom:8px;">⚡</div>
                <div style="font-size:1.8rem;font-weight:800;color:#10b981;"><?= number_format((float)$summary['total_gen'],1) ?> kWh</div>
                <div style="font-size:0.85rem;color:var(--text-muted);">Clean Energy Generated</div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Log Reading Modal -->
<div id="logModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;padding:20px;">
    <div style="background:#fff;border-radius:var(--radius-lg);padding:32px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;box-shadow:var(--shadow-xl);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
            <h4 style="font-size:1.1rem;font-weight:700;color:var(--text);">⚡ Log Power Reading</h4>
            <button onclick="document.getElementById('logModal').style.display='none'" style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:var(--text-muted);">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="log_reading" value="1">
            <div class="form-group">
                <label class="form-label">Installation</label>
                <select name="installation_id" class="form-control" required>
                    <?php foreach ($installations as $inst): ?>
                    <option value="<?= $inst['id'] ?>" <?= $selected_inst == $inst['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($inst['request_number'] ?? '#'.$inst['id']) ?> — <?= htmlspecialchars($inst['pkg_name'] ?? 'Custom') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Reading Date</label>
                <input type="date" name="record_date" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label class="form-label">Units Generated (kWh)</label>
                    <input type="number" name="units_generated" class="form-control" step="0.1" min="0" placeholder="e.g. 25.5" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Units Consumed (kWh)</label>
                    <input type="number" name="units_consumed" class="form-control" step="0.1" min="0" placeholder="e.g. 18.2" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Weather Condition</label>
                <select name="weather_condition" class="form-control">
                    <option value="sunny">☀️ Sunny</option>
                    <option value="partly_cloudy">⛅ Partly Cloudy</option>
                    <option value="cloudy">☁️ Cloudy</option>
                    <option value="rainy">🌧️ Rainy</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Notes (optional)</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Any observations..."></textarea>
            </div>
            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px;">
                <button type="button" onclick="document.getElementById('logModal').style.display='none'" class="btn btn-outline btn-sm">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Save Reading</button>
            </div>
        </form>
    </div>
</div>

<?php if ($chartData): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Daily chart
    new Chart(document.getElementById('dailyChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [
                {
                    label: 'Generated (kWh)',
                    data: <?= json_encode($chart_gen) ?>,
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245,158,11,0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3,
                    borderWidth: 2,
                },
                {
                    label: 'Consumed (kWh)',
                    data: <?= json_encode($chart_con) ?>,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59,130,246,0.05)',
                    fill: false,
                    tension: 0.4,
                    pointRadius: 3,
                    borderWidth: 2,
                    borderDash: [5,3],
                }
            ]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'top' } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>
<?php endif; ?>

<?php if ($monthlyData): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    new Chart(document.getElementById('monthlyChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($monthly_labels) ?>,
            datasets: [{
                label: 'Monthly Generation (kWh)',
                data: <?= json_encode($monthly_gen) ?>,
                backgroundColor: 'rgba(245,158,11,0.75)',
                borderColor: '#f59e0b',
                borderWidth: 1,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
