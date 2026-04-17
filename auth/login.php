<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $dash = match($_SESSION['role']) {
        'admin'      => APP_URL . '/admin/dashboard.php',
        'technician' => APP_URL . '/technician/dashboard.php',
        default      => APP_URL . '/customer/dashboard.php',
    };
    redirect($dash);
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = 'Email and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Login success
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];

            // Redirect
            $redirect = $_SESSION['redirect_after_login'] ?? null;
            unset($_SESSION['redirect_after_login']);

            if (!$redirect) {
                $redirect = match($user['role']) {
                    'admin'      => APP_URL . '/admin/dashboard.php',
                    'technician' => APP_URL . '/technician/dashboard.php',
                    default      => APP_URL . '/customer/dashboard.php',
                };
            }
            redirect($redirect);
        } else {
            $errors[] = 'Invalid email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>☀️</text></svg>">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <script>window.APP_URL = '<?= APP_URL ?>';</script>
</head>
<body>
<div class="auth-page">
    <!-- Left Panel -->
    <div class="auth-left">
        <div class="auth-logo">
            <div class="logo-icon">☀️</div>
            <div>
                <div class="brand-name">SolarTech Solutions</div>
                <div class="brand-tag">Clean Energy Platform</div>
            </div>
        </div>
        <h2>Welcome Back to <span>Solar</span> Management</h2>
        <p>Access your dashboard, track installations, monitor energy generation, and manage all your solar services in one place.</p>
        <div class="auth-features">
            <div class="auth-feature">
                <div class="af-icon">📊</div>
                <span class="af-text">Track your solar installation requests in real-time</span>
            </div>
            <div class="auth-feature">
                <div class="af-icon">⚡</div>
                <span class="af-text">Monitor daily power generation & savings</span>
            </div>
            <div class="auth-feature">
                <div class="af-icon">🔧</div>
                <span class="af-text">Book maintenance & repair services instantly</span>
            </div>
            <div class="auth-feature">
                <div class="af-icon">🛡️</div>
                <span class="af-text">Manage warranty & service reminders</span>
            </div>
        </div>
    </div>

    <!-- Right Panel: Form -->
    <div class="auth-right">
        <div class="auth-form-box">
            <div class="auth-title">Sign In</div>
            <div class="auth-subtitle">Enter your credentials to access your account</div>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible">
                <span>⚠️ <?= implode('<br>', $errors) ?></span>
                <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success alert-dismissible">
                <span>✓ Account created! Please login below.</span>
                <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['logout'])): ?>
            <div class="alert alert-info alert-dismissible">
                <span>👋 You have been logged out successfully.</span>
                <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="your@email.com"
                           value="<?= htmlspecialchars($email) ?>" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="••••••••" required>
                        <span class="input-group-append" style="cursor:pointer;" onclick="togglePwd()">👁</span>
                    </div>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
                    <label style="display:flex;align-items:center;gap:8px;font-weight:500;cursor:pointer;margin:0;">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="#" style="font-size:0.85rem;color:var(--primary);">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    🔐 Sign In to Dashboard
                </button>
            </form>

            <div class="divider" style="text-align:center;position:relative;margin:24px 0;">
                <span style="background:var(--bg);padding:0 12px;font-size:0.8rem;color:var(--text-muted);position:relative;z-index:1;">Demo Credentials</span>
            </div>

            <!-- Demo login cards -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:24px;">
                <?php
                $demos = [
                    ['Admin',      'admin@solar.com',    'admin123',    '🛡️', 'var(--secondary)'],
                    ['Customer',   'customer@solar.com', 'customer123', '👤', 'var(--primary)'],
                    ['Technician', 'tech@solar.com',     'tech123',     '👷', 'var(--accent)'],
                ];
                foreach ($demos as [$role, $email_d, $pwd, $icon, $color]):
                ?>
                <div onclick="fillDemo('<?= $email_d ?>','<?= $pwd ?>')"
                     style="padding:10px 12px;border:1.5px solid var(--border);border-radius:var(--radius);cursor:pointer;transition:all 0.2s;display:flex;align-items:center;gap:8px;"
                     onmouseover="this.style.borderColor='var(--primary)';this.style.background='var(--primary-light)'"
                     onmouseout="this.style.borderColor='var(--border)';this.style.background='#fff'">
                    <span style="font-size:1.2rem;"><?= $icon ?></span>
                    <div>
                        <div style="font-size:0.8rem;font-weight:700;color:var(--text);"><?= $role ?></div>
                        <div style="font-size:0.72rem;color:var(--text-muted);"><?= $pwd ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <p style="text-align:center;font-size:0.875rem;color:var(--text-muted);margin:0;">
                Don't have an account?
                <a href="<?= APP_URL ?>/auth/register.php" style="font-weight:700;color:var(--primary);">Create Account →</a>
            </p>

            <p style="text-align:center;margin-top:24px;">
                <a href="<?= APP_URL ?>/index.php" style="font-size:0.8rem;color:var(--text-muted);">← Back to Website</a>
            </p>
        </div>
    </div>
</div>

<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script>
function togglePwd() {
    const i = document.getElementById('password');
    i.type = i.type === 'password' ? 'text' : 'password';
}
function fillDemo(email, pwd) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = pwd;
    showToast('Demo credentials filled. Click Sign In!', 'info');
}
</script>
</body>
</html>
