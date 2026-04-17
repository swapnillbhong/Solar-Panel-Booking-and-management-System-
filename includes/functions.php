<?php
// =============================================
// Helper Functions
// =============================================

/**
 * Sanitize input data
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Redirect to a URL
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Require login, optionally with role check
 */
function requireLogin($role = null) {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect(APP_URL . '/auth/login.php');
    }
    if ($role !== null) {
        if (is_array($role)) {
            if (!in_array($_SESSION['role'], $role)) {
                redirect(APP_URL . '/index.php?error=unauthorized');
            }
        } else {
            if ($_SESSION['role'] !== $role) {
                redirect(APP_URL . '/index.php?error=unauthorized');
            }
        }
    }
}

/**
 * Get current logged-in user data
 */
function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Generate unique request number
 */
function generateRequestNumber($prefix = 'SRV') {
    return strtoupper($prefix) . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status) {
    $map = [
        'pending'     => ['Pending',     'badge-warning'],
        'reviewing'   => ['Reviewing',   'badge-info'],
        'assigned'    => ['Assigned',    'badge-primary'],
        'in_progress' => ['In Progress', 'badge-orange'],
        'completed'   => ['Completed',   'badge-success'],
        'cancelled'   => ['Cancelled',   'badge-danger'],
        'active'      => ['Active',      'badge-success'],
        'expired'     => ['Expired',     'badge-danger'],
        'claimed'     => ['Claimed',     'badge-info'],
        'available'   => ['Available',   'badge-success'],
        'busy'        => ['Busy',        'badge-warning'],
        'off'         => ['Off',         'badge-secondary'],
    ];
    $s = strtolower($status);
    $label = $map[$s][0] ?? ucfirst(str_replace('_', ' ', $s));
    $cls   = $map[$s][1] ?? 'badge-secondary';
    return '<span class="badge ' . $cls . '">' . $label . '</span>';
}

/**
 * Get urgency badge HTML
 */
function getUrgencyBadge($urgency) {
    $map = [
        'low'       => ['Low',       'badge-success'],
        'medium'    => ['Medium',    'badge-info'],
        'high'      => ['High',      'badge-warning'],
        'emergency' => ['Emergency', 'badge-danger'],
    ];
    $u     = strtolower($urgency);
    $label = $map[$u][0] ?? ucfirst($u);
    $cls   = $map[$u][1] ?? 'badge-secondary';
    return '<span class="badge ' . $cls . '">' . $label . '</span>';
}

/**
 * Human-readable time ago
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60)        return 'Just now';
    if ($diff < 3600)      return floor($diff / 60) . ' min ago';
    if ($diff < 86400)     return floor($diff / 3600) . ' hr ago';
    if ($diff < 604800)    return floor($diff / 86400) . ' days ago';
    if ($diff < 2592000)   return floor($diff / 604800) . ' weeks ago';
    return date('d M Y', $time);
}

/**
 * Format currency
 */
function formatCurrency($amount, $symbol = '₹') {
    return $symbol . number_format((float)$amount, 2, '.', ',');
}

/**
 * Get unread notification count
 */
function getUnreadCount($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}

/**
 * Create a notification
 */
function createNotification($pdo, $user_id, $title, $message, $type = 'info', $link = '') {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?,?,?,?,?)");
    $stmt->execute([$user_id, $title, $message, $type, $link]);
}

/**
 * Log status change to history
 */
function logStatusChange($pdo, $type, $request_id, $old_status, $new_status, $changed_by, $notes = '') {
    $stmt = $pdo->prepare("INSERT INTO status_history (request_type, request_id, old_status, new_status, changed_by, notes) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$type, $request_id, $old_status, $new_status, $changed_by, $notes]);
}

/**
 * Upload file helper
 */
function uploadFile($file, $destination_dir, $allowed = ['jpg','jpeg','png','gif','pdf']) {
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) return false;
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > MAX_FILE_SIZE) return ['error' => 'File too large (max 5MB)'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return ['error' => 'Invalid file type'];
    $filename = uniqid('solar_') . '.' . $ext;
    $dest = rtrim($destination_dir, '/') . '/' . $filename;
    if (!is_dir($destination_dir)) mkdir($destination_dir, 0755, true);
    if (move_uploaded_file($file['tmp_name'], $dest)) return $filename;
    return false;
}

/**
 * Solar calculator logic
 */
function calculateSolar($monthly_bill, $roof_area, $location = 'average') {
    // Average electricity rate ₹7/unit
    $rate_per_unit = 7;
    $monthly_units = $monthly_bill / $rate_per_unit;
    $annual_units  = $monthly_units * 12;

    // Sun hours by region
    $sun_hours = ['high' => 6.5, 'average' => 5.5, 'low' => 4.5];
    $daily_sun  = $sun_hours[$location] ?? 5.5;

    // Required capacity (kW) = annual units / (daily sun * 365 * efficiency)
    $efficiency    = 0.80; // 80% system efficiency
    $required_kw   = $annual_units / ($daily_sun * 365 * $efficiency);
    $required_kw   = ceil($required_kw * 2) / 2; // Round to nearest 0.5

    // Panel count (350W per panel)
    $panel_count = ceil($required_kw * 1000 / 350);

    // Roof area needed (100 sq ft per kW)
    $roof_needed = $required_kw * 100;

    // Cost estimate (₹60,000 per kW installed)
    $estimated_cost  = $required_kw * 60000;
    $annual_savings  = $annual_units * $rate_per_unit;
    $payback_years   = round($estimated_cost / $annual_savings, 1);
    $monthly_savings = $annual_savings / 12;

    // CO2 reduction (0.82 kg CO2 per kWh)
    $annual_co2_saved = round($annual_units * 0.82, 0);

    // 25-year savings
    $lifetime_savings = $annual_savings * 25 - $estimated_cost;

    return [
        'monthly_units'     => round($monthly_units),
        'annual_units'      => round($annual_units),
        'required_kw'       => $required_kw,
        'panel_count'       => $panel_count,
        'roof_needed'       => $roof_needed,
        'estimated_cost'    => $estimated_cost,
        'annual_savings'    => round($annual_savings),
        'monthly_savings'   => round($monthly_savings),
        'payback_years'     => $payback_years,
        'annual_co2_saved'  => $annual_co2_saved,
        'lifetime_savings'  => round($lifetime_savings),
        'feasible_roof'     => ($roof_area >= $roof_needed),
        'recommended_kw'    => $required_kw,
    ];
}

/**
 * Get service type label
 */
function getServiceTypeLabel($type) {
    $labels = [
        'cleaning'            => 'Panel Cleaning',
        'repair'              => 'Panel Repair',
        'battery_replacement' => 'Battery Replacement',
        'annual_maintenance'  => 'Annual Maintenance',
        'inspection'          => 'Site Inspection',
        'wiring'              => 'Wiring Service',
        'inverter_service'    => 'Inverter Service',
        'other'               => 'Other Service',
    ];
    return $labels[$type] ?? ucfirst(str_replace('_', ' ', $type));
}

/**
 * Get status step number (for timeline)
 */
function getStatusStep($status, $type = 'installation') {
    if ($type === 'installation') {
        $steps = ['pending' => 1, 'reviewing' => 2, 'assigned' => 3, 'in_progress' => 4, 'completed' => 5];
    } else {
        $steps = ['pending' => 1, 'assigned' => 2, 'in_progress' => 3, 'completed' => 4];
    }
    return $steps[$status] ?? 0;
}

/**
 * Flash message helper
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function showFlash() {
    $flash = getFlash();
    if ($flash) {
        echo '<div class="alert alert-' . $flash['type'] . ' alert-dismissible">';
        echo '<span>' . htmlspecialchars($flash['message']) . '</span>';
        echo '<button onclick="this.parentElement.remove()" class="alert-close">&times;</button>';
        echo '</div>';
    }
}
