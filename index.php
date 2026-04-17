<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$layout     = 'public';
$page_title = 'Home';

// Fetch active packages for listing
$pkgStmt = $pdo->query("SELECT * FROM packages WHERE status='active' ORDER BY price ASC LIMIT 4");
$packages = $pkgStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- ===== HERO ===== -->
<section class="hero" id="home">
    <div class="container">
        <div class="hero-content">
            <!-- Left: Text -->
            <div class="fade-in">
                <div class="hero-badge">
                    <span>⚡</span> India's #1 Solar Service Platform
                </div>
                <h1>Power Your Home With <span class="highlight">Clean Solar Energy</span></h1>
                <p>Get expert solar panel installation, maintenance, and monitoring — all in one platform. Save up to 80% on electricity bills and go green today.</p>

                <div class="hero-actions">
                    <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary btn-xl">
                        ☀️ Get Free Quote
                    </a>
                    <a href="#calculator" class="btn btn-xl" style="background:rgba(255,255,255,.1);color:#fff;border-color:rgba(255,255,255,.2);">
                        🧮 Try Calculator
                    </a>
                </div>

                <div class="hero-stats">
                    <div class="hero-stat">
                        <div class="num" data-counter="5000">0</div>
                        <div class="lbl">Installations</div>
                    </div>
                    <div class="hero-stat">
                        <div class="num" data-counter="120">0</div>
                        <div class="lbl">Technicians</div>
                    </div>
                    <div class="hero-stat">
                        <div class="num" data-counter="25">0</div>
                        <div class="lbl">States</div>
                    </div>
                    <div class="hero-stat">
                        <div class="num" data-counter="98">0</div>
                        <div class="lbl">% Satisfaction</div>
                    </div>
                </div>
            </div>

            <!-- Right: Visual Card -->
            <div class="hero-visual fade-in fade-in-delay-2">
                <div class="solar-card">
                    <div class="solar-card-title">Live Energy Dashboard</div>
                    <div class="solar-output">28.4</div>
                    <div class="solar-unit">kWh Generated Today</div>

                    <div class="solar-bars">
                        <div class="solar-bar"></div>
                        <div class="solar-bar"></div>
                        <div class="solar-bar"></div>
                        <div class="solar-bar"></div>
                        <div class="solar-bar"></div>
                        <div class="solar-bar"></div>
                        <div class="solar-bar"></div>
                    </div>

                    <div class="solar-metrics">
                        <div class="solar-metric">
                            <div class="metric-val">₹198</div>
                            <div class="metric-lbl">Today's Savings</div>
                        </div>
                        <div class="solar-metric">
                            <div class="metric-val">23.2 kg</div>
                            <div class="metric-lbl">CO₂ Avoided</div>
                        </div>
                        <div class="solar-metric">
                            <div class="metric-val">5.2 kW</div>
                            <div class="metric-lbl">System Capacity</div>
                        </div>
                        <div class="solar-metric">
                            <div class="metric-val">94%</div>
                            <div class="metric-lbl">Efficiency</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== FEATURES ===== -->
<section class="features-section" id="features">
    <div class="container">
        <div class="section-header">
            <div class="section-tag">⚡ Why Choose Us</div>
            <h2>Everything You Need for Solar</h2>
            <p>From installation to monitoring, we provide end-to-end solar solutions for homes and businesses across India.</p>
        </div>
        <div class="features-grid">
            <?php
            $features = [
                ['🧮', 'Smart Solar Calculator',     'Enter your electricity bill and roof details. Get instant recommendations for capacity, cost, and savings.'],
                ['📅', 'Easy Online Booking',         'Book installation appointments online. Choose your preferred date, package, and upload site photos.'],
                ['👷', 'Expert Technicians',           'Certified solar engineers with 5+ years of experience. Background-verified, GPS-tracked on-site.'],
                ['📊', 'Real-time Tracking',           'Track every request from pending to completion. Live status updates and technician location.'],
                ['⚡', 'Power Generation Monitoring', 'Track daily, monthly, and annual energy production. See your exact savings and CO₂ reduction.'],
                ['🛡️', 'Warranty Management',        'All installations come with 10-year product warranty and 5-year performance guarantee.'],
                ['🔧', 'Maintenance Services',         'Regular cleaning, repair, battery replacement, and annual maintenance packages available.'],
                ['📱', 'Service Reminders',            'Automated reminders for scheduled maintenance, warranty renewals, and service appointments.'],
                ['📈', 'ROI Reports',                  'Detailed reports on energy savings, payback period, and lifetime return on investment.'],
            ];
            foreach ($features as [$icon, $title, $desc]):
            ?>
            <div class="feature-card">
                <div class="feature-icon"><?= $icon ?></div>
                <h4><?= $title ?></h4>
                <p><?= $desc ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== PACKAGES ===== -->
<section class="packages-section" id="packages">
    <div class="container">
        <div class="section-header">
            <div class="section-tag">☀️ Our Plans</div>
            <h2>Solar Packages for Every Need</h2>
            <p>Whether you're a homeowner or a large commercial business, we have the right solar package for you.</p>
        </div>
        <div class="packages-grid">
            <?php if ($packages): foreach ($packages as $i => $pkg):
                $features_list = json_decode($pkg['features'] ?? '[]', true) ?: ['High-efficiency panels','Professional installation','Performance monitoring','10-year warranty'];
            ?>
            <div class="package-card <?= $i === 1 ? 'featured' : '' ?>">
                <div class="package-header">
                    <div class="package-type"><?= ucfirst($pkg['type']) ?></div>
                    <div class="package-name"><?= htmlspecialchars($pkg['name']) ?></div>
                    <div class="package-cap">⚡ <?= $pkg['capacity_kw'] ?> kW System — <?= $pkg['panel_count'] ?? ceil($pkg['capacity_kw']*1000/350) ?> Panels</div>
                </div>
                <div class="package-price">
                    <div class="price-amount"><span class="currency">₹</span><?= number_format($pkg['price']) ?></div>
                    <div class="price-period">Complete installation cost</div>
                </div>
                <ul class="package-features">
                    <?php foreach ($features_list as $feat): ?>
                    <li><span class="check">✓</span> <?= htmlspecialchars($feat) ?></li>
                    <?php endforeach; ?>
                    <li><span class="check">✓</span> <?= $pkg['warranty_years'] ?>-year warranty</li>
                    <li><span class="check">✓</span> ~<?= number_format($pkg['monthly_generation_kwh'] ?? $pkg['capacity_kw']*130) ?> kWh/month</li>
                    <?php if (!empty($pkg['annual_savings'])): ?>
                    <li><span class="check">✓</span> ₹<?= number_format($pkg['annual_savings']) ?>/year savings</li>
                    <?php endif; ?>
                </ul>
                <div class="package-footer">
                    <a href="<?= APP_URL ?>/customer/booking.php?pkg=<?= $pkg['id'] ?>" class="btn <?= $i === 1 ? 'btn-primary' : 'btn-outline' ?> btn-block">
                        📅 Book Now
                    </a>
                </div>
            </div>
            <?php endforeach;
            else: // No packages in DB yet, show static ?>
            <?php
            $static_pkgs = [
                ['Starter Home', 'residential', '3', '1,80,000', '390', '21', '10', 9, ['3kW system for 1-2 BHK','8-10 units/day generation','Bill reduction up to 70%','MNRE approved panels'], false],
                ['Family Home', 'residential', '5', '2,95,000', '650', '34', '10', 15, ['5kW system for 3-4 BHK','15-18 units/day generation','Bill reduction up to 90%','Smart monitoring app'], true],
                ['Premium Home', 'residential', '10', '5,60,000', '1300', '65', '10', 29, ['10kW system, zero electricity bill','25-30 units/day generation','Battery backup option','Priority support'], false],
                ['Commercial', 'commercial', '25', '12,00,000', '3250', '162', '15', 71, ['25kW for offices/factories','75+ units/day generation','GST subsidy eligible','Dedicated account manager'], false],
            ];
            foreach ($static_pkgs as $i => [$name, $type, $kw, $price, $monthly_kwh, $monthly_sav, $warranty, $panels, $feats, $featured]):
            ?>
            <div class="package-card <?= $featured ? 'featured' : '' ?>">
                <div class="package-header">
                    <div class="package-type"><?= ucfirst($type) ?></div>
                    <div class="package-name"><?= $name ?></div>
                    <div class="package-cap">⚡ <?= $kw ?> kW System — <?= $panels ?> Panels</div>
                </div>
                <div class="package-price">
                    <div class="price-amount"><span class="currency">₹</span><?= $price ?></div>
                    <div class="price-period">Complete installation cost</div>
                </div>
                <ul class="package-features">
                    <?php foreach ($feats as $feat): ?>
                    <li><span class="check">✓</span> <?= $feat ?></li>
                    <?php endforeach; ?>
                    <li><span class="check">✓</span> <?= $warranty ?>-year warranty</li>
                    <li><span class="check">✓</span> ~<?= $monthly_kwh ?> kWh/month</li>
                    <li><span class="check">✓</span> Save ~₹<?= $monthly_sav ?>/month</li>
                </ul>
                <div class="package-footer">
                    <a href="<?= APP_URL ?>/auth/register.php" class="btn <?= $featured ? 'btn-primary' : 'btn-outline' ?> btn-block">
                        📅 Book Now
                    </a>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
        <div style="text-align:center;margin-top:36px;">
            <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:16px;">Need a custom solution? We cater to all sizes.</p>
            <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-secondary btn-lg">Get Custom Quote →</a>
        </div>
    </div>
</section>

<!-- ===== HOW IT WORKS ===== -->
<section class="how-section" id="how">
    <div class="container">
        <div class="section-header">
            <div class="section-tag">🔄 Process</div>
            <h2>How It Works</h2>
            <p>From registration to installation — our streamlined process makes going solar effortless.</p>
        </div>
        <div class="steps-grid">
            <?php
            $steps = [
                ['1', '📝', 'Register & Calculate',   'Create your account and use our solar calculator to find the right system for your needs.'],
                ['2', '📅', 'Book Installation',        'Choose your package, preferred date, and provide site details. Upload photos for inspection.'],
                ['3', '👷', 'Expert Installation',      'Our certified technicians install your system professionally with all safety standards.'],
                ['4', '⚡', 'Monitor & Save',           'Track energy generation, monitor savings, and enjoy 24/7 support with warranty coverage.'],
            ];
            foreach ($steps as [$num, $icon, $title, $desc]):
            ?>
            <div class="step-card fade-in">
                <div class="step-num"><?= $icon ?></div>
                <h4><?= $title ?></h4>
                <p><?= $desc ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== CALCULATOR ===== -->
<section class="calc-section" id="calculator">
    <div class="container">
        <div class="section-header">
            <div class="section-tag" style="background:rgba(245,158,11,.15);border-color:rgba(245,158,11,.3);">🧮 Calculator</div>
            <h2 style="color:#fff;">Calculate Your Solar Savings</h2>
            <p>Get an instant estimate of how much you could save by switching to solar energy.</p>
        </div>

        <div class="calc-preview">
            <h3>⚡ Solar Savings Estimator</h3>
            <form id="calcForm">
                <div class="calc-inputs" style="margin-bottom:16px;">
                    <div>
                        <label style="color:rgba(255,255,255,.7);font-size:0.82rem;display:block;margin-bottom:6px;">Monthly Electricity Bill (₹)</label>
                        <input type="number" id="monthly_bill" class="form-control" placeholder="e.g. 3000" min="500" max="100000" required style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">
                    </div>
                    <div>
                        <label style="color:rgba(255,255,255,.7);font-size:0.82rem;display:block;margin-bottom:6px;">Available Roof Area (sq ft)</label>
                        <input type="number" id="roof_area" class="form-control" placeholder="e.g. 500" min="50" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">
                    </div>
                    <div>
                        <label style="color:rgba(255,255,255,.7);font-size:0.82rem;display:block;margin-bottom:6px;">Your Location (Sunlight)</label>
                        <select id="location" class="form-select" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">
                            <option value="high">High Sunlight (Rajasthan, Gujarat)</option>
                            <option value="average" selected>Average (Maharashtra, AP)</option>
                            <option value="low">Low (Northeast, Hills)</option>
                        </select>
                    </div>
                    <div style="display:flex;align-items:flex-end;">
                        <button type="submit" class="btn btn-primary btn-block btn-lg">
                            🧮 Calculate Now
                        </button>
                    </div>
                </div>
            </form>
            <div id="calcResults" style="display:none;"></div>
        </div>

        <div style="text-align:center;margin-top:28px;">
            <a href="<?= APP_URL ?>/customer/calculator.php" style="color:rgba(255,255,255,.6);font-size:0.875rem;">
                Get detailed calculation with full report →
            </a>
        </div>
    </div>
</section>

<!-- ===== TESTIMONIALS ===== -->
<section style="background:#fff;padding:80px 0;">
    <div class="container">
        <div class="section-header">
            <div class="section-tag">⭐ Testimonials</div>
            <h2>What Our Customers Say</h2>
        </div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:24px;">
            <?php
            $testimonials = [
                ['Rajesh Kumar',    'Mumbai',    5, 'Excellent service! Our electricity bill went from ₹8,000 to just ₹600 after installation. The technician was professional and completed the job in 2 days.'],
                ['Priya Sharma',    'Bangalore', 5, 'The solar calculator was spot-on. We got exactly the system they recommended and now generate more than we consume. Exporting power back to the grid!'],
                ['Amit Patel',      'Ahmedabad', 5, 'From booking to installation, everything was seamless. The tracking system kept us updated at every step. Highly recommended!'],
            ];
            foreach ($testimonials as [$name, $city, $rating, $review]):
            ?>
            <div class="card" style="border-radius:16px;padding:0;overflow:hidden;">
                <div style="padding:28px;">
                    <div style="font-size:1.3rem;color:#f59e0b;margin-bottom:12px;"><?= str_repeat('★', $rating) ?></div>
                    <p style="font-size:0.9rem;color:#374151;line-height:1.7;margin-bottom:20px;font-style:italic;">"<?= $review ?>"</p>
                    <div style="display:flex;align-items:center;gap:12px;padding-top:16px;border-top:1px solid #e5e7eb;">
                        <div style="width:44px;height:44px;background:linear-gradient(135deg,#f59e0b,#f97316);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;color:#fff;font-size:1rem;"><?= $name[0] ?></div>
                        <div>
                            <div style="font-weight:700;font-size:0.9rem;color:#0f172a;"><?= $name ?></div>
                            <div style="font-size:0.78rem;color:#94a3b8;">📍 <?= $city ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== CTA ===== -->
<section style="background:linear-gradient(135deg,#0f2d4a 0%,#1e4976 100%);padding:80px 0;">
    <div class="container" style="text-align:center;">
        <div style="font-size:3rem;margin-bottom:20px;">☀️</div>
        <h2 style="color:#fff;font-size:2.2rem;margin-bottom:16px;">Ready to Go Solar?</h2>
        <p style="color:rgba(255,255,255,.65);font-size:1.05rem;max-width:500px;margin:0 auto 36px;">Join 5,000+ satisfied customers who have made the switch to clean, affordable solar energy.</p>
        <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap;">
            <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary btn-xl">
                ☀️ Get Started Free
            </a>
            <a href="tel:+919876543210" class="btn btn-xl" style="background:rgba(255,255,255,.1);color:#fff;border-color:rgba(255,255,255,.25);">
                📞 Call: +91 98765 43210
            </a>
        </div>
        <p style="color:rgba(255,255,255,.4);font-size:0.8rem;margin-top:24px;">✓ Free consultation &nbsp; ✓ No commitment &nbsp; ✓ Expert advice</p>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
