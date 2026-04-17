<?php
// includes/header.php
// Variables expected: $page_title, $layout ('public'|'dashboard'), $current_page
$layout       = $layout ?? 'dashboard';
$page_title   = $page_title ?? APP_NAME;
$current_page = $current_page ?? '';
$user_role    = $_SESSION['role'] ?? 'visitor';
$unread_count = isLoggedIn() ? getUnreadCount($pdo, $_SESSION['user_id']) : 0;
$full_title   = $page_title . ' — ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($full_title) ?></title>
    <meta name="description" content="SolarTech Solutions - Solar Panel Booking & Service Management">

    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>☀️</text></svg>">

    <!-- CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">

    <!-- Chart.js (loaded for dashboard pages) -->
    <?php if ($layout === 'dashboard'): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <?php endif; ?>

    <script>window.APP_URL = '<?= APP_URL ?>';</script>
</head>
<body>

<?php if ($layout === 'public'): ?>
<!-- ===== PUBLIC NAVBAR ===== -->
<nav class="navbar">
    <div class="container">
        <a href="<?= APP_URL ?>/index.php" class="navbar-brand">
            <div class="logo-icon">☀️</div>
            <div class="brand-text">
                <span class="brand-name">SolarTech</span>
                <span class="brand-tag">Solutions</span>
            </div>
        </a>

        <ul class="navbar-nav" id="navbarMenu">
            <li><a href="<?= APP_URL ?>/index.php#features" class="nav-link">Features</a></li>
            <li><a href="<?= APP_URL ?>/index.php#packages" class="nav-link">Packages</a></li>
            <li><a href="<?= APP_URL ?>/index.php#calculator" class="nav-link">Calculator</a></li>
            <li><a href="<?= APP_URL ?>/index.php#contact" class="nav-link">Contact</a></li>
        </ul>

        <div class="navbar-actions">
            <?php if (isLoggedIn()): ?>
                <?php
                $dash = match($_SESSION['role']) {
                    'admin'      => APP_URL . '/admin/dashboard.php',
                    'technician' => APP_URL . '/technician/dashboard.php',
                    default      => APP_URL . '/customer/dashboard.php',
                };
                ?>
                <a href="<?= $dash ?>" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,.3);">Dashboard</a>
                <a href="<?= APP_URL ?>/auth/logout.php" class="btn btn-primary btn-sm">Logout</a>
            <?php else: ?>
                <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,.3);">Login</a>
                <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Get Started</a>
            <?php endif; ?>
            <button id="mobileMenuBtn" class="btn btn-light btn-sm" style="display:none;">☰</button>
        </div>
    </div>
</nav>

<?php else: ?>
<!-- ===== DASHBOARD LAYOUT START ===== -->
<div class="app-layout">

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">☀️</div>
        <div>
            <div class="brand-name">SolarTech</div>
            <div class="brand-tag">Solutions</div>
        </div>
    </div>

    <?php $user = getCurrentUser($pdo); ?>
    <div class="sidebar-user">
        <div class="user-avatar">
            <?php if (!empty($user['profile_image'])): ?>
                <img src="<?= UPLOAD_URL . htmlspecialchars($user['profile_image']) ?>" alt="">
            <?php else: ?>
                <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
            <?php endif; ?>
        </div>
        <div class="user-info">
            <div class="user-name"><?= htmlspecialchars($user['name'] ?? '') ?></div>
            <div class="user-role"><?= ucfirst($_SESSION['role'] ?? '') ?></div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($user_role === 'customer'): ?>
            <div class="nav-section-label">Main</div>
            <a href="<?= APP_URL ?>/customer/dashboard.php" class="<?= $current_page === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">🏠</span> Dashboard
            </a>
            <a href="<?= APP_URL ?>/customer/calculator.php" class="<?= $current_page === 'calculator' ? 'active' : '' ?>">
                <span class="nav-icon">🧮</span> Solar Calculator
            </a>
            <div class="nav-section-label">Services</div>
            <a href="<?= APP_URL ?>/customer/booking.php" class="<?= $current_page === 'booking' ? 'active' : '' ?>">
                <span class="nav-icon">📅</span> Book Installation
            </a>
            <a href="<?= APP_URL ?>/customer/service_request.php" class="<?= $current_page === 'service' ? 'active' : '' ?>">
                <span class="nav-icon">🔧</span> Request Service
            </a>
            <a href="<?= APP_URL ?>/customer/tracking.php" class="<?= $current_page === 'tracking' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span> Track Requests
            </a>
            <a href="<?= APP_URL ?>/customer/history.php" class="<?= $current_page === 'history' ? 'active' : '' ?>">
                <span class="nav-icon">📋</span> Service History
            </a>
            <a href="<?= APP_URL ?>/customer/power_dashboard.php" class="<?= $current_page === 'power' ? 'active' : '' ?>">
                <span class="nav-icon">⚡</span> Power Dashboard
            </a>

        <?php elseif ($user_role === 'technician'): ?>
            <div class="nav-section-label">Main</div>
            <a href="<?= APP_URL ?>/technician/dashboard.php" class="<?= $current_page === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">🏠</span> Dashboard
            </a>
            <div class="nav-section-label">Work</div>
            <a href="<?= APP_URL ?>/technician/assignments.php" class="<?= $current_page === 'assignments' ? 'active' : '' ?>">
                <span class="nav-icon">📋</span> My Assignments
                <?php $pc = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE assigned_technician=? AND status='assigned'"); $pc->execute([$_SESSION['user_id']]); $cnt = $pc->fetchColumn(); ?>
                <?php if ($cnt > 0): ?><span class="nav-badge"><?= $cnt ?></span><?php endif; ?>
            </a>
            <a href="<?= APP_URL ?>/technician/service_jobs.php" class="<?= $current_page === 'service_jobs' ? 'active' : '' ?>">
                <span class="nav-icon">🔧</span> Service Jobs
            </a>
            <a href="<?= APP_URL ?>/technician/schedule.php" class="<?= $current_page === 'schedule' ? 'active' : '' ?>">
                <span class="nav-icon">📅</span> My Schedule
            </a>

        <?php elseif ($user_role === 'admin'): ?>
            <div class="nav-section-label">Overview</div>
            <a href="<?= APP_URL ?>/admin/dashboard.php" class="<?= $current_page === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">🏠</span> Dashboard
            </a>
            <div class="nav-section-label">Management</div>
            <a href="<?= APP_URL ?>/admin/requests.php" class="<?= $current_page === 'requests' ? 'active' : '' ?>">
                <span class="nav-icon">📋</span> Installation Requests
                <?php $pc = $pdo->prepare("SELECT COUNT(*) FROM installation_requests WHERE status='pending'"); $pc->execute(); $cnt = $pc->fetchColumn(); ?>
                <?php if ($cnt > 0): ?><span class="nav-badge"><?= $cnt ?></span><?php endif; ?>
            </a>
            <a href="<?= APP_URL ?>/admin/service_requests.php" class="<?= $current_page === 'service_requests' ? 'active' : '' ?>">
                <span class="nav-icon">🔧</span> Service Requests
                <?php $pc = $pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE status='pending'"); $pc->execute(); $cnt = $pc->fetchColumn(); ?>
                <?php if ($cnt > 0): ?><span class="nav-badge"><?= $cnt ?></span><?php endif; ?>
            </a>
            <a href="<?= APP_URL ?>/admin/assign_technician.php" class="<?= $current_page === 'assign' ? 'active' : '' ?>">
                <span class="nav-icon">👷</span> Assign Technicians
            </a>
            <div class="nav-section-label">Catalog</div>
            <a href="<?= APP_URL ?>/admin/packages.php" class="<?= $current_page === 'packages' ? 'active' : '' ?>">
                <span class="nav-icon">☀️</span> Packages
            </a>
            <div class="nav-section-label">Users</div>
            <a href="<?= APP_URL ?>/admin/users.php" class="<?= $current_page === 'users' ? 'active' : '' ?>">
                <span class="nav-icon">👥</span> Manage Users
            </a>
            <div class="nav-section-label">Analytics</div>
            <a href="<?= APP_URL ?>/admin/reports.php" class="<?= $current_page === 'reports' ? 'active' : '' ?>">
                <span class="nav-icon">📈</span> Reports
            </a>
        <?php endif; ?>

        <div class="nav-section-label" style="margin-top:16px;">Account</div>
        <a href="<?= APP_URL ?>/profile.php" class="<?= $current_page === 'profile' ? 'active' : '' ?>">
            <span class="nav-icon">👤</span> Profile
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= APP_URL ?>/index.php">
            <span>🌐</span> View Website
        </a>
        <a href="<?= APP_URL ?>/auth/logout.php">
            <span>🚪</span> Logout
        </a>
    </div>
</aside>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- Topbar -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="topbar-icon-btn" id="sidebarToggle" title="Toggle Sidebar">☰</button>
            <div class="page-title">
                <h4><?= htmlspecialchars($page_title) ?></h4>
            </div>
        </div>
        <div class="topbar-right">
            <!-- Notifications -->
            <div style="position:relative;">
                <button class="topbar-icon-btn" id="notifBtn" title="Notifications">
                    🔔
                    <?php if ($unread_count > 0): ?>
                    <span class="notif-count"><?= $unread_count > 9 ? '9+' : $unread_count ?></span>
                    <?php endif; ?>
                </button>
                <div class="notif-dropdown" id="notifDropdown">
                    <div class="notif-header">
                        <h6>Notifications</h6>
                        <?php if ($unread_count > 0): ?>
                        <a href="<?= APP_URL ?>/notifications.php" style="font-size:0.78rem;color:var(--primary);">Mark all read</a>
                        <?php endif; ?>
                    </div>
                    <?php
                    $nStmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8");
                    $nStmt->execute([$_SESSION['user_id']]);
                    $notifs = $nStmt->fetchAll();
                    if ($notifs):
                        foreach ($notifs as $n): ?>
                    <div class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>" data-id="<?= $n['id'] ?>" onclick="markNotifRead(<?= $n['id'] ?>)">
                        <div class="notif-title"><?= htmlspecialchars($n['title']) ?></div>
                        <div class="notif-msg"><?= htmlspecialchars(substr($n['message'],0,80)) ?>…</div>
                        <div class="notif-time"><?= timeAgo($n['created_at']) ?></div>
                    </div>
                    <?php endforeach; else: ?>
                    <div style="padding:32px;text-align:center;color:var(--text-muted);font-size:0.875rem;">
                        <div style="font-size:2rem;margin-bottom:8px;">🔕</div>
                        No notifications yet
                    </div>
                    <?php endif; ?>
                    <div style="padding:12px 18px;text-align:center;border-top:1px solid var(--border);">
                        <a href="<?= APP_URL ?>/notifications.php" style="font-size:0.8rem;color:var(--primary);font-weight:600;">View All</a>
                    </div>
                </div>
            </div>

            <!-- User Menu -->
            <a href="<?= APP_URL ?>/profile.php" class="topbar-icon-btn" title="Profile">
                <span style="font-weight:700;font-size:0.85rem;"><?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?></span>
            </a>
        </div>
    </header>

    <!-- Page content starts -->
    <div class="page-content">
<?php endif; ?>
