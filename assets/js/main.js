// =============================================
// SolarTech Solutions - Main JavaScript
// =============================================

document.addEventListener('DOMContentLoaded', function () {

    // ========== SIDEBAR TOGGLE ==========
    const sidebar   = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            if (sidebarOverlay) sidebarOverlay.classList.toggle('show');
        });
    }
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', () => {
            if (sidebar) sidebar.classList.remove('open');
            sidebarOverlay.classList.remove('show');
        });
    }

    // ========== NOTIFICATION DROPDOWN ==========
    const notifBtn      = document.getElementById('notifBtn');
    const notifDropdown = document.getElementById('notifDropdown');

    if (notifBtn && notifDropdown) {
        notifBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifDropdown.classList.toggle('show');
        });
        document.addEventListener('click', () => {
            notifDropdown.classList.remove('show');
        });
        notifDropdown.addEventListener('click', (e) => e.stopPropagation());
    }

    // ========== ALERT AUTO DISMISS ==========
    document.querySelectorAll('.alert-dismissible').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s, transform 0.5s';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });

    // ========== SOLAR CALCULATOR ==========
    const calcForm = document.getElementById('calcForm');
    if (calcForm) {
        calcForm.addEventListener('submit', function (e) {
            e.preventDefault();
            calculateSolar();
        });

        // Range inputs
        document.querySelectorAll('input[type="range"]').forEach(range => {
            const display = document.getElementById(range.id + '_display');
            if (display) {
                display.textContent = formatNumber(range.value);
                range.addEventListener('input', () => {
                    display.textContent = formatNumber(range.value);
                });
            }
        });
    }

    // ========== FILE UPLOAD PREVIEW ==========
    document.querySelectorAll('.file-upload-zone').forEach(zone => {
        const input   = zone.querySelector('input[type="file"]');
        const preview = document.getElementById(zone.dataset.preview);

        if (!input) return;

        zone.addEventListener('click', () => input.click());
        zone.addEventListener('dragover', (e) => {
            e.preventDefault();
            zone.classList.add('dragging');
        });
        zone.addEventListener('dragleave', () => zone.classList.remove('dragging'));
        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            zone.classList.remove('dragging');
            input.files = e.dataTransfer.files;
            handleFilePreview(input, preview);
        });
        input.addEventListener('change', () => handleFilePreview(input, preview));
    });

    // ========== MULTI-STEP FORM ==========
    const multiForm = document.getElementById('multiStepForm');
    if (multiForm) {
        initMultiStep(multiForm);
    }

    // ========== CONFIRM DIALOGS ==========
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    // ========== AUTO-SUBMIT SELECT ==========
    document.querySelectorAll('select[data-autosubmit]').forEach(sel => {
        sel.addEventListener('change', () => sel.closest('form').submit());
    });

    // ========== MOBILE NAVBAR ==========
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const navbarMenu    = document.getElementById('navbarMenu');
    if (mobileMenuBtn && navbarMenu) {
        mobileMenuBtn.addEventListener('click', () => {
            navbarMenu.classList.toggle('open');
        });
    }

    // ========== SMOOTH SCROLLING ==========
    document.querySelectorAll('a[href^="#"]').forEach(link => {
        link.addEventListener('click', function (e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // ========== INIT CHARTS ==========
    if (typeof Chart !== 'undefined') {
        initCharts();
    }

    // ========== PACKAGE SELECTION ==========
    document.querySelectorAll('.package-select-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const pkgId   = this.dataset.pkg;
            const pkgName = this.dataset.name;
            const pkgInput = document.getElementById('selected_package_id');
            const pkgDisplay = document.getElementById('selected_package_name');
            if (pkgInput) pkgInput.value = pkgId;
            if (pkgDisplay) pkgDisplay.textContent = pkgName;

            document.querySelectorAll('.package-select-btn').forEach(b => {
                b.classList.remove('btn-secondary');
                b.classList.add('btn-outline');
                b.textContent = 'Select';
            });
            this.classList.remove('btn-outline');
            this.classList.add('btn-secondary');
            this.textContent = '✓ Selected';
        });
    });

    // ========== COUNTER ANIMATION ==========
    animateCounters();
});

// ----------------------------------------
// SOLAR CALCULATOR
// ----------------------------------------
function calculateSolar() {
    const bill     = parseFloat(document.getElementById('monthly_bill')?.value || 0);
    const roof     = parseFloat(document.getElementById('roof_area')?.value || 0);
    const location = document.getElementById('location')?.value || 'average';

    if (!bill || bill <= 0) {
        showToast('Please enter your monthly electricity bill', 'warning');
        return;
    }

    const rate       = 7; // ₹7 per unit
    const sunHours   = { high: 6.5, average: 5.5, low: 4.5 }[location] || 5.5;
    const monthlyKwh = bill / rate;
    const annualKwh  = monthlyKwh * 12;
    const requiredKw = Math.ceil((annualKwh / (sunHours * 365 * 0.80)) * 2) / 2;
    const panelCount = Math.ceil(requiredKw * 1000 / 350);
    const cost       = requiredKw * 60000;
    const annualSav  = annualKwh * rate;
    const payback    = (cost / annualSav).toFixed(1);
    const monthlySav = (annualSav / 12).toFixed(0);
    const co2        = (annualKwh * 0.82).toFixed(0);

    const results = document.getElementById('calcResults');
    if (!results) return;

    results.innerHTML = `
        <div class="calc-results fade-in">
            <h3 style="color:#fff;margin-bottom:8px;font-size:1.2rem;">Your Solar Recommendation</h3>
            <p style="color:rgba(255,255,255,0.6);font-size:0.85rem;margin-bottom:28px;">Based on your monthly bill of ₹${bill.toLocaleString()}</p>
            <div class="calc-result-grid">
                <div class="calc-result-item">
                    <div class="r-unit">Recommended Capacity</div>
                    <div class="r-val">${requiredKw}</div>
                    <div class="r-lbl">kW System</div>
                </div>
                <div class="calc-result-item">
                    <div class="r-unit">Estimated Cost</div>
                    <div class="r-val">₹${(cost/100000).toFixed(1)}L</div>
                    <div class="r-lbl">Installation Cost</div>
                </div>
                <div class="calc-result-item">
                    <div class="r-unit">Monthly Savings</div>
                    <div class="r-val">₹${Number(monthlySav).toLocaleString()}</div>
                    <div class="r-lbl">From Electricity Bill</div>
                </div>
                <div class="calc-result-item">
                    <div class="r-unit">Payback Period</div>
                    <div class="r-val">${payback}</div>
                    <div class="r-lbl">Years</div>
                </div>
                <div class="calc-result-item">
                    <div class="r-unit">Solar Panels</div>
                    <div class="r-val">${panelCount}</div>
                    <div class="r-lbl">350W Panels</div>
                </div>
                <div class="calc-result-item">
                    <div class="r-unit">CO₂ Reduction</div>
                    <div class="r-val">${Number(co2).toLocaleString()}</div>
                    <div class="r-lbl">kg/year</div>
                </div>
            </div>
            <div style="text-align:center;margin-top:28px;display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="../customer/booking.php" class="btn btn-primary btn-lg">
                    ☀️ Book Installation
                </a>
                <button onclick="window.print()" class="btn btn-light btn-lg">
                    🖨️ Print Report
                </button>
            </div>
        </div>`;
    results.style.display = 'block';
    results.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// ----------------------------------------
// FILE PREVIEW
// ----------------------------------------
function handleFilePreview(input, preview) {
    if (!preview || !input.files.length) return;
    preview.innerHTML = '';
    Array.from(input.files).forEach(file => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.style.cssText = 'width:80px;height:80px;object-fit:cover;border-radius:8px;border:2px solid #e2e8f0;';
            preview.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
}

// ----------------------------------------
// MULTI-STEP FORM
// ----------------------------------------
function initMultiStep(form) {
    const steps  = form.querySelectorAll('.form-step');
    const nextBtns = form.querySelectorAll('[data-next]');
    const prevBtns = form.querySelectorAll('[data-prev]');
    let current = 0;

    function showStep(n) {
        steps.forEach((s, i) => s.classList.toggle('d-block', i === n));
        steps.forEach((s, i) => s.classList.toggle('d-none', i !== n));
        updateStepNav(n);
    }

    function updateStepNav(n) {
        document.querySelectorAll('.booking-step-btn').forEach((btn, i) => {
            btn.classList.remove('active', 'done');
            if (i < n) btn.classList.add('done');
            if (i === n) btn.classList.add('active');
        });
    }

    nextBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            if (current < steps.length - 1) { current++; showStep(current); }
        });
    });
    prevBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            if (current > 0) { current--; showStep(current); }
        });
    });

    showStep(0);
}

// ----------------------------------------
// CHARTS INITIALIZATION
// ----------------------------------------
function initCharts() {
    // Power Generation Chart
    const pgCtx = document.getElementById('powerChart');
    if (pgCtx) {
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        const generated = pgCtx.dataset.generated ? JSON.parse(pgCtx.dataset.generated) : [120,135,160,185,210,230,220,195,175,150,130,118];
        const saved     = pgCtx.dataset.saved     ? JSON.parse(pgCtx.dataset.saved)     : [840,945,1120,1295,1470,1610,1540,1365,1225,1050,910,826];

        new Chart(pgCtx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Units Generated (kWh)',
                    data: generated,
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245,158,11,0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    borderWidth: 2.5,
                }, {
                    label: 'Monthly Savings (₹)',
                    data: saved,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16,185,129,0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    borderWidth: 2.5,
                    yAxisID: 'y2',
                }]
            },
            options: {
                responsive: true,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'top' } },
                scales: {
                    y:  { title: { display: true, text: 'kWh' }, grid: { color: 'rgba(0,0,0,0.05)' } },
                    y2: { title: { display: true, text: '₹ Savings' }, position: 'right', grid: { display: false } }
                }
            }
        });
    }

    // Admin: Request Status Doughnut
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        const labels = statusCtx.dataset.labels ? JSON.parse(statusCtx.dataset.labels) : ['Pending','Assigned','In Progress','Completed','Cancelled'];
        const data   = statusCtx.dataset.values ? JSON.parse(statusCtx.dataset.values) : [12, 8, 15, 45, 5];
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data,
                    backgroundColor: ['#f59e0b','#3b82f6','#f97316','#10b981','#ef4444'],
                    borderWidth: 2,
                    borderColor: '#fff',
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true,
                cutout: '65%',
                plugins: { legend: { position: 'bottom', labels: { padding: 16, font: { size: 12 } } } }
            }
        });
    }

    // Revenue chart
    const revenueCtx = document.getElementById('revenueChart');
    if (revenueCtx) {
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        const revenue = revenueCtx.dataset.values ? JSON.parse(revenueCtx.dataset.values) : [320000,450000,380000,520000,610000,480000,590000,720000,650000,580000,490000,760000];
        new Chart(revenueCtx, {
            type: 'bar',
            data: {
                labels: months,
                datasets: [{
                    label: 'Revenue (₹)',
                    data: revenue,
                    backgroundColor: 'rgba(245,158,11,0.8)',
                    borderColor: '#f59e0b',
                    borderWidth: 1,
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        ticks: { callback: v => '₹' + (v/1000) + 'K' }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // Weekly services chart
    const weekCtx = document.getElementById('weeklyChart');
    if (weekCtx) {
        new Chart(weekCtx, {
            type: 'bar',
            data: {
                labels: ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],
                datasets: [{
                    label: 'Installations',
                    data: [3,5,2,8,4,6,1],
                    backgroundColor: 'rgba(245,158,11,0.8)',
                    borderRadius: 6,
                }, {
                    label: 'Services',
                    data: [6,4,7,3,9,2,4],
                    backgroundColor: 'rgba(16,185,129,0.7)',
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
    }
}

// ----------------------------------------
// COUNTER ANIMATION
// ----------------------------------------
function animateCounters() {
    const counters = document.querySelectorAll('[data-counter]');
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el     = entry.target;
                const target = parseInt(el.dataset.counter);
                const duration = 1800;
                const step   = Math.ceil(target / (duration / 16));
                let current  = 0;
                const timer  = setInterval(() => {
                    current += step;
                    if (current >= target) { current = target; clearInterval(timer); }
                    el.textContent = current.toLocaleString();
                }, 16);
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.5 });
    counters.forEach(c => observer.observe(c));
}

// ----------------------------------------
// TOAST NOTIFICATIONS
// ----------------------------------------
function showToast(message, type = 'info', duration = 3500) {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:10px;';
        document.body.appendChild(container);
    }

    const colors = { success: '#10b981', danger: '#ef4444', warning: '#f59e0b', info: '#3b82f6' };
    const icons  = { success: '✓', danger: '✕', warning: '⚠', info: 'ℹ' };

    const toast = document.createElement('div');
    toast.style.cssText = `background:#fff;border-left:4px solid ${colors[type]||colors.info};padding:14px 18px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.15);min-width:280px;max-width:360px;display:flex;gap:12px;align-items:flex-start;animation:slideIn 0.3s ease;font-size:0.875rem;color:#1f2937;`;
    toast.innerHTML = `<span style="color:${colors[type]};font-weight:700;font-size:1rem;">${icons[type]||icons.info}</span><span style="flex:1">${message}</span><button onclick="this.closest('div').remove()" style="background:none;border:none;cursor:pointer;font-size:1.1rem;color:#94a3b8;padding:0;line-height:1;">×</button>`;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease forwards';
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

// Add slideIn/Out keyframes
if (!document.getElementById('toastStyles')) {
    const s = document.createElement('style');
    s.id = 'toastStyles';
    s.textContent = `
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
        .file-upload-zone.dragging { border-color: #f59e0b; background: #fef3c7; }
        .sidebar-overlay { position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:899;display:none; }
        .sidebar-overlay.show { display:block; }
    `;
    document.head.appendChild(s);
}

// ----------------------------------------
// UTILITY FUNCTIONS
// ----------------------------------------
function formatNumber(n) { return Number(n).toLocaleString(); }

function confirmDelete(msg) {
    return confirm(msg || 'Are you sure you want to delete this? This action cannot be undone.');
}

function toggleSection(id) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('d-none');
}

// Mark notification as read via AJAX
function markNotifRead(id) {
    fetch(`${window.APP_URL || ''}/includes/mark_notif.php?id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const item = document.querySelector(`.notif-item[data-id="${id}"]`);
                if (item) item.classList.remove('unread');
                const count = document.querySelector('.notif-count');
                if (count) {
                    const n = parseInt(count.textContent) - 1;
                    if (n <= 0) count.style.display = 'none';
                    else count.textContent = n;
                }
            }
        }).catch(() => {});
}
