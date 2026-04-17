<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('customer');

$page_title   = 'Solar Calculator';
$current_page = 'calculator';
$layout       = 'dashboard';

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bill     = (float)($_POST['monthly_bill'] ?? 0);
    $roof     = (float)($_POST['roof_area'] ?? 0);
    $location = $_POST['location'] ?? 'average';
    if ($bill > 0) {
        $result = calculateSolar($bill, $roof, $location);
        $result['bill']     = $bill;
        $result['roof']     = $roof;
        $result['location'] = $location;
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="page-header-row">
    <div>
        <h2>🧮 Solar Savings Calculator</h2>
        <p>Find the perfect solar system size and estimate your savings</p>
    </div>
    <a href="<?= APP_URL ?>/customer/booking.php" class="btn btn-primary btn-sm">📅 Book Installation</a>
</div>

<div class="calc-page-wrapper">
    <!-- Info cards -->
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:28px;">
        <?php foreach ([['🌞','Average Sunlight','5.5 hours/day'],['💡','Solar Rate','₹7 per unit'],['⚡','System Efficiency','80% standard']] as [$ic,$tt,$sv]): ?>
        <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius);padding:16px;text-align:center;">
            <div style="font-size:1.6rem;margin-bottom:6px;"><?= $ic ?></div>
            <div style="font-size:0.78rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;"><?= $tt ?></div>
            <div style="font-size:0.95rem;font-weight:700;color:var(--text);margin-top:2px;"><?= $sv ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Calculator Form -->
    <div class="card">
        <div class="card-header">
            <h5>Enter Your Details</h5>
            <p>We'll calculate the ideal solar system for your home</p>
        </div>
        <div class="card-body">
            <form method="POST" id="calcPageForm">
                <div class="form-row-3">
                    <div class="form-group">
                        <label for="monthly_bill">Monthly Electricity Bill <span class="required">*</span></label>
                        <div class="input-group">
                            <span class="input-group-prepend">₹</span>
                            <input type="number" id="monthly_bill" name="monthly_bill" class="form-control"
                                   placeholder="3000" min="500" max="200000"
                                   value="<?= htmlspecialchars($_POST['monthly_bill'] ?? '') ?>" required>
                        </div>
                        <div class="form-hint">Your average monthly electricity bill in rupees</div>
                    </div>
                    <div class="form-group">
                        <label for="roof_area">Available Roof Area</label>
                        <div class="input-group">
                            <input type="number" id="roof_area" name="roof_area" class="form-control"
                                   placeholder="500" min="0"
                                   value="<?= htmlspecialchars($_POST['roof_area'] ?? '') ?>">
                            <span class="input-group-append">sq ft</span>
                        </div>
                        <div class="form-hint">Approximate usable roof area for panels</div>
                    </div>
                    <div class="form-group">
                        <label for="location">Your State / Region</label>
                        <select id="location" name="location" class="form-select">
                            <option value="high"    <?= ($_POST['location']??'')=='high'    ?'selected':'' ?>>High Sunlight (Rajasthan, Gujarat, MP)</option>
                            <option value="average" <?= ($_POST['location']??'average')=='average'?'selected':'' ?>>Average (Maharashtra, AP, Karnataka)</option>
                            <option value="low"     <?= ($_POST['location']??'')=='low'     ?'selected':'' ?>>Low Sunlight (Northeast, Himachal)</option>
                        </select>
                        <div class="form-hint">Affects daily sunlight hours estimate</div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="property_type">Property Type</label>
                        <select id="property_type" name="property_type" class="form-select">
                            <option value="residential">Residential (Home / Apartment)</option>
                            <option value="commercial">Commercial (Office / Shop)</option>
                            <option value="industrial">Industrial (Factory / Warehouse)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Phase Connection</label>
                        <select name="phase" class="form-select">
                            <option value="single">Single Phase</option>
                            <option value="three">Three Phase</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">
                    🧮 Calculate My Solar Savings
                </button>
            </form>
        </div>
    </div>

    <!-- Results -->
    <?php if ($result): ?>
    <div class="calc-results" style="margin-top:28px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px;">
            <div>
                <h3 style="color:#fff;margin-bottom:4px;font-size:1.3rem;">Your Solar Recommendation</h3>
                <p style="color:rgba(255,255,255,.6);margin:0;font-size:0.875rem;">Based on monthly bill of ₹<?= number_format($result['bill']) ?></p>
            </div>
            <div style="display:flex;gap:10px;">
                <button onclick="window.print()" class="btn btn-light btn-sm">🖨️ Print</button>
                <a href="<?= APP_URL ?>/customer/booking.php?kw=<?= $result['required_kw'] ?>" class="btn btn-primary btn-sm">📅 Book Now</a>
            </div>
        </div>

        <div class="calc-result-grid">
            <?php
            $items = [
                ['Required Capacity',  $result['required_kw'] . ' kW',         'System Size'],
                ['Solar Panels',       $result['panel_count'] . ' panels',       '350W each'],
                ['Estimated Cost',     '₹' . number_format($result['estimated_cost']), 'Installed'],
                ['Monthly Savings',    '₹' . number_format($result['monthly_savings']), '/month'],
                ['Annual Savings',     '₹' . number_format($result['annual_savings']),  '/year'],
                ['Payback Period',     $result['payback_years'] . ' years',      'Break-even'],
                ['Roof Area Needed',   $result['roof_needed'] . ' sq ft',         'Required'],
                ['CO₂ Reduction',      number_format($result['annual_co2_saved']).' kg', '/year'],
                ['25-Year Savings',    '₹' . number_format($result['lifetime_savings']), 'Net benefit'],
            ];
            foreach ($items as [$unit, $val, $lbl]):
            ?>
            <div class="calc-result-item">
                <div class="r-unit"><?= $unit ?></div>
                <div class="r-val"><?= $val ?></div>
                <div class="r-lbl"><?= $lbl ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Feasibility check -->
        <?php if (!empty($result['roof']) && !$result['feasible_roof']): ?>
        <div style="margin-top:20px;padding:14px 20px;background:rgba(245,158,11,.15);border:1px solid rgba(245,158,11,.3);border-radius:var(--radius);">
            <div style="font-weight:700;color:#fff;margin-bottom:4px;">⚠️ Roof Area Note</div>
            <div style="font-size:0.875rem;color:rgba(255,255,255,.7);">Your available roof area (<?= $result['roof'] ?> sq ft) may be insufficient. Minimum required: <?= $result['roof_needed'] ?> sq ft. Our technician will do an on-site assessment.</div>
        </div>
        <?php endif; ?>

        <!-- Savings chart preview -->
        <div style="margin-top:24px;background:rgba(255,255,255,.06);border-radius:var(--radius);padding:20px;">
            <div style="color:rgba(255,255,255,.7);font-size:0.85rem;font-weight:600;margin-bottom:16px;">5-Year Savings Projection</div>
            <div style="display:flex;gap:12px;align-items:flex-end;height:60px;">
                <?php
                $yearly = $result['annual_savings'];
                $yearly_minus_cost = $result['annual_savings'] - ($result['estimated_cost'] / 5);
                for ($y = 1; $y <= 5; $y++):
                    $savings_y = $yearly * $y;
                    $cost_y    = $result['estimated_cost'];
                    $net       = max(0, $savings_y - $cost_y);
                    $pct       = min(100, ($savings_y / ($result['estimated_cost'] * 1.5)) * 100);
                ?>
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;">
                    <div style="width:100%;border-radius:4px 4px 0 0;background:rgba(245,158,11,0.7);height:<?= $pct ?>%"></div>
                    <div style="font-size:0.7rem;color:rgba(255,255,255,.5);">Yr <?= $y ?></div>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <div style="text-align:center;margin-top:28px;">
            <a href="<?= APP_URL ?>/customer/booking.php?kw=<?= $result['required_kw'] ?>" class="btn btn-primary btn-xl">
                ☀️ Book Installation (<?= $result['required_kw'] ?> kW System)
            </a>
            <p style="color:rgba(255,255,255,.5);font-size:0.8rem;margin-top:12px;">Free site visit & consultation included</p>
        </div>
    </div>

    <!-- Matching Packages -->
    <?php
    $kw = $result['required_kw'];
    $pkgs = $pdo->prepare("SELECT * FROM packages WHERE status='active' AND capacity_kw BETWEEN ? AND ? ORDER BY capacity_kw ASC LIMIT 3");
    $pkgs->execute([$kw * 0.8, $kw * 1.5]);
    $matched = $pkgs->fetchAll();
    if ($matched):
    ?>
    <div class="card" style="margin-top:24px;">
        <div class="card-header"><h5>Matching Packages for You</h5></div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;">
                <?php foreach ($matched as $pkg): ?>
                <div style="border:1.5px solid var(--border);border-radius:var(--radius-md);padding:20px;transition:all 0.2s;" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--border)'">
                    <div style="font-size:0.7rem;font-weight:700;text-transform:uppercase;color:var(--primary);letter-spacing:1px;margin-bottom:6px;"><?= ucfirst($pkg['type']) ?></div>
                    <div style="font-size:1rem;font-weight:700;margin-bottom:4px;"><?= htmlspecialchars($pkg['name']) ?></div>
                    <div style="font-size:0.85rem;color:var(--text-muted);margin-bottom:12px;">⚡ <?= $pkg['capacity_kw'] ?> kW</div>
                    <div style="font-size:1.4rem;font-weight:800;color:var(--primary);margin-bottom:12px;">₹<?= number_format($pkg['price']) ?></div>
                    <a href="<?= APP_URL ?>/customer/booking.php?pkg=<?= $pkg['id'] ?>" class="btn btn-outline btn-sm btn-block">Select Package</a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
