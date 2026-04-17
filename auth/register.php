<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) redirect(APP_URL . '/customer/dashboard.php');

$errors = [];
$form   = ['name'=>'','email'=>'','phone'=>'','city'=>'','state'=>'','role'=>'customer'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'name'     => sanitize($_POST['name'] ?? ''),
        'email'    => sanitize($_POST['email'] ?? ''),
        'phone'    => sanitize($_POST['phone'] ?? ''),
        'city'     => sanitize($_POST['city'] ?? ''),
        'state'    => sanitize($_POST['state'] ?? ''),
        'role'     => in_array($_POST['role'] ?? '', ['customer','technician']) ? $_POST['role'] : 'customer',
        'address'  => sanitize($_POST['address'] ?? ''),
    ];
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($form['name']))                       $errors[] = 'Full name is required.';
    if (strlen($form['name']) < 3)                  $errors[] = 'Name must be at least 3 characters.';
    if (empty($form['email']))                      $errors[] = 'Email is required.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (strlen($password) < 6)                      $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)                     $errors[] = 'Passwords do not match.';
    if (empty($form['phone']))                      $errors[] = 'Phone number is required.';

    if (empty($errors)) {
        // Check duplicate email
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$form['email']]);
        if ($check->fetch()) {
            $errors[] = 'This email is already registered. Please login.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt   = $pdo->prepare("INSERT INTO users (name, email, password, phone, address, city, state, role) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$form['name'], $form['email'], $hashed, $form['phone'], $form['address'], $form['city'], $form['state'], $form['role']]);
            $new_id = $pdo->lastInsertId();

            // Create technician profile if registering as technician
            if ($form['role'] === 'technician') {
                $tp = $pdo->prepare("INSERT INTO technician_profiles (user_id, specialization) VALUES (?,?)");
                $tp->execute([$new_id, sanitize($_POST['specialization'] ?? 'General Solar')]);
            }

            // Welcome notification
            createNotification($pdo, $new_id, 'Welcome to SolarTech!', 'Your account has been created. Start by using the Solar Calculator to estimate your requirements.', 'success');

            redirect(APP_URL . '/auth/login.php?registered=1');
        }
    }
}

$states = ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Delhi','Chandigarh','Ladakh','Jammu & Kashmir'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — <?= APP_NAME ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>☀️</text></svg>">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <script>window.APP_URL = '<?= APP_URL ?>';</script>
</head>
<body>
<div class="auth-page">
    <!-- Left -->
    <div class="auth-left">
        <div class="auth-logo">
            <div class="logo-icon">☀️</div>
            <div>
                <div class="brand-name">SolarTech Solutions</div>
                <div class="brand-tag">Clean Energy Platform</div>
            </div>
        </div>
        <h2>Start Your <span>Solar</span> Journey Today</h2>
        <p>Register now to get a personalised solar recommendation, book your installation, and start saving on electricity bills immediately.</p>
        <div class="auth-features">
            <div class="auth-feature">
                <div class="af-icon">🧮</div>
                <span class="af-text">Free solar savings calculator</span>
            </div>
            <div class="auth-feature">
                <div class="af-icon">📅</div>
                <span class="af-text">Book installation in 2 minutes</span>
            </div>
            <div class="auth-feature">
                <div class="af-icon">💰</div>
                <span class="af-text">Save up to 90% on electricity bills</span>
            </div>
            <div class="auth-feature">
                <div class="af-icon">🌿</div>
                <span class="af-text">Reduce your carbon footprint</span>
            </div>
        </div>
        <div style="margin-top:32px;background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.2);border-radius:12px;padding:16px;">
            <div style="color:rgba(255,255,255,.5);font-size:0.75rem;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;">Quick Stats</div>
            <div style="color:#fff;font-size:1rem;font-weight:600;">⚡ 5,000+ homes powered by our solar systems</div>
            <div style="color:rgba(255,255,255,.6);font-size:0.85rem;margin-top:4px;">Average annual savings: ₹42,000</div>
        </div>
    </div>

    <!-- Right: Form -->
    <div class="auth-right" style="padding:40px 60px;overflow-y:auto;">
        <div class="auth-form-box" style="max-width:500px;">
            <div class="auth-title">Create Account</div>
            <div class="auth-subtitle">Fill in your details to get started — it's free!</div>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible">
                <div>
                    <?php foreach ($errors as $e): ?>
                    <div>⚠️ <?= $e ?></div>
                    <?php endforeach; ?>
                </div>
                <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <!-- Account Type -->
                <div class="form-group">
                    <label>I am a <span class="required">*</span></label>
                    <div class="option-cards" style="grid-template-columns:1fr 1fr;">
                        <div class="option-card">
                            <input type="radio" name="role" id="role_customer" value="customer" <?= $form['role']==='customer' ? 'checked' : '' ?>>
                            <label for="role_customer">
                                <span class="option-icon">🏠</span>
                                Customer
                                <span style="font-size:0.72rem;color:var(--text-muted);font-weight:400;">Looking to install solar</span>
                            </label>
                        </div>
                        <div class="option-card">
                            <input type="radio" name="role" id="role_technician" value="technician" <?= $form['role']==='technician' ? 'checked' : '' ?>>
                            <label for="role_technician">
                                <span class="option-icon">👷</span>
                                Technician
                                <span style="font-size:0.72rem;color:var(--text-muted);font-weight:400;">Solar installer/engineer</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Full Name <span class="required">*</span></label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="Raj Kumar" value="<?= htmlspecialchars($form['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number <span class="required">*</span></label>
                        <input type="tel" id="phone" name="phone" class="form-control" placeholder="+91 98765 43210" value="<?= htmlspecialchars($form['phone']) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg_email">Email Address <span class="required">*</span></label>
                    <input type="email" id="reg_email" name="email" class="form-control" placeholder="your@email.com" value="<?= htmlspecialchars($form['email']) ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password <span class="required">*</span></label>
                        <input type="password" id="reg_password" name="password" class="form-control" placeholder="Min 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="city">City <span class="required">*</span></label>
                        <input type="text" id="city" name="city" class="form-control" placeholder="Mumbai" value="<?= htmlspecialchars($form['city']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="state">State <span class="required">*</span></label>
                        <select id="state" name="state" class="form-select" required>
                            <option value="">Select State</option>
                            <?php foreach ($states as $s): ?>
                            <option value="<?= $s ?>" <?= $form['state'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Technician field (shown conditionally) -->
                <div id="techField" class="form-group" style="display:<?= $form['role']==='technician' ? 'block' : 'none' ?>;">
                    <label for="specialization">Specialization</label>
                    <select id="specialization" name="specialization" class="form-select">
                        <option>Solar Panel Installation</option>
                        <option>Electrical & Wiring</option>
                        <option>Battery & Inverter Systems</option>
                        <option>Rooftop Assessment</option>
                        <option>General Maintenance</option>
                    </select>
                </div>

                <div class="form-group">
                    <label style="display:flex;align-items:flex-start;gap:8px;font-weight:500;cursor:pointer;margin:0;">
                        <input type="checkbox" name="agree" required style="margin-top:3px;">
                        <span style="font-size:0.85rem;color:var(--text-muted);">I agree to the <a href="#" style="color:var(--primary);">Terms of Service</a> and <a href="#" style="color:var(--primary);">Privacy Policy</a></span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    ☀️ Create My Account
                </button>
            </form>

            <p style="text-align:center;font-size:0.875rem;color:var(--text-muted);margin-top:24px;">
                Already have an account?
                <a href="<?= APP_URL ?>/auth/login.php" style="font-weight:700;color:var(--primary);">Sign In →</a>
            </p>
            <p style="text-align:center;margin-top:12px;">
                <a href="<?= APP_URL ?>/index.php" style="font-size:0.8rem;color:var(--text-muted);">← Back to Website</a>
            </p>
        </div>
    </div>
</div>

<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script>
// Show/hide tech field
document.querySelectorAll('input[name="role"]').forEach(r => {
    r.addEventListener('change', () => {
        document.getElementById('techField').style.display = r.value === 'technician' && r.checked ? 'block' : 'none';
    });
});
// Password strength
document.getElementById('reg_password').addEventListener('input', function() {
    const strength = this.value.length >= 8 ? 'Strong' : this.value.length >= 6 ? 'Medium' : 'Weak';
    const colors   = { Weak: '#ef4444', Medium: '#f59e0b', Strong: '#10b981' };
    let hint = document.getElementById('pwdHint');
    if (!hint) {
        hint = document.createElement('div');
        hint.id = 'pwdHint';
        hint.style.cssText = 'font-size:0.75rem;margin-top:4px;font-weight:600;';
        this.parentNode.appendChild(hint);
    }
    hint.style.color = colors[strength];
    hint.textContent = this.value ? `Password strength: ${strength}` : '';
});
</script>
</body>
</html>
