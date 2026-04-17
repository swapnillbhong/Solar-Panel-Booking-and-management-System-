<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$page_title   = 'My Profile';
$current_page = 'profile';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];
$user         = getCurrentUser($pdo);
$role         = $_SESSION['role'];

// Technician profile
$tech_profile = null;
if ($role === 'technician') {
    $tStmt = $pdo->prepare("SELECT * FROM technician_profiles WHERE user_id=?");
    $tStmt->execute([$uid]);
    $tech_profile = $tStmt->fetch();
}

$errors  = [];
$success = false;

// --- Handle profile update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name    = sanitize($_POST['name']);
    $phone   = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $city    = sanitize($_POST['city']);
    $state   = sanitize($_POST['state']);

    if (empty($name))  $errors[] = 'Name is required.';
    if (empty($phone)) $errors[] = 'Phone is required.';

    // Profile image upload
    $profile_image = $user['profile_image'];
    if (!empty($_FILES['profile_image']['name'])) {
        $uploaded = uploadFile($_FILES['profile_image'], UPLOAD_PATH, ['jpg','jpeg','png','gif','webp']);
        if (is_array($uploaded) && isset($uploaded['error'])) {
            $errors[] = $uploaded['error'];
        } elseif ($uploaded) {
            $profile_image = $uploaded;
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("UPDATE users SET name=?, phone=?, address=?, city=?, state=?, profile_image=? WHERE id=?");
        $upd->execute([$name, $phone, $address, $city, $state, $profile_image, $uid]);

        // Update technician profile if applicable
        if ($role === 'technician') {
            $spec   = sanitize($_POST['specialization'] ?? '');
            $exp    = (int)$_POST['experience_years'];
            $cert   = sanitize($_POST['certifications'] ?? '');
            $bio    = sanitize($_POST['bio'] ?? '');
            $avail  = sanitize($_POST['availability'] ?? 'available');

            if ($tech_profile) {
                $tUpd = $pdo->prepare("UPDATE technician_profiles SET specialization=?, experience_years=?, certifications=?, bio=?, availability=? WHERE user_id=?");
                $tUpd->execute([$spec, $exp, $cert, $bio, $avail, $uid]);
            } else {
                $tIns = $pdo->prepare("INSERT INTO technician_profiles (user_id, specialization, experience_years, certifications, bio, availability) VALUES (?,?,?,?,?,?)");
                $tIns->execute([$uid, $spec, $exp, $cert, $bio, $avail]);
            }
        }

        $_SESSION['name'] = $name;
        setFlash('success', 'Profile updated successfully!');
        redirect(APP_URL . '/profile.php');
    }
}

// --- Handle password change ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current  = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm  = $_POST['confirm_password'];

    if (!password_verify($current, $user['password'])) {
        $errors[] = 'Current password is incorrect.';
    } elseif (strlen($new_pass) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    } elseif ($new_pass !== $confirm) {
        $errors[] = 'New passwords do not match.';
    }

    if (empty($errors)) {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hashed, $uid]);
        setFlash('success', 'Password changed successfully!');
        redirect(APP_URL . '/profile.php');
    }
}

// Reload user data
$user = getCurrentUser($pdo);

include __DIR__ . '/includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>My Profile</h2>
        <p>Manage your personal information and account settings</p>
    </div>
</div>

<?php showFlash(); ?>
<?php if ($errors): ?>
<div class="alert alert-danger alert-dismissible">
    <span><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></span>
    <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start;">

    <!-- Left: Avatar & Role Card -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="card">
            <div class="card-body" style="text-align:center;padding:32px 24px;">
                <!-- Avatar -->
                <div style="width:100px;height:100px;border-radius:50%;margin:0 auto 16px;overflow:hidden;background:linear-gradient(135deg,#f59e0b,#f97316);display:flex;align-items:center;justify-content:center;font-size:2.5rem;font-weight:800;color:#fff;box-shadow:0 4px 16px rgba(245,158,11,0.4);">
                    <?php if (!empty($user['profile_image'])): ?>
                        <img src="<?= UPLOAD_URL . htmlspecialchars($user['profile_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    <?php endif; ?>
                </div>
                <div style="font-size:1.2rem;font-weight:700;color:var(--text);margin-bottom:4px;"><?= htmlspecialchars($user['name']) ?></div>
                <div style="font-size:0.85rem;color:var(--text-muted);margin-bottom:12px;"><?= htmlspecialchars($user['email']) ?></div>
                <span class="badge <?= $role === 'admin' ? 'badge-danger' : ($role === 'technician' ? 'badge-info' : 'badge-success') ?>" style="font-size:0.8rem;padding:6px 14px;">
                    <?= ucfirst($role) ?>
                </span>
                <?php if ($role === 'technician' && $tech_profile): ?>
                <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);">
                    <div style="display:flex;justify-content:space-around;font-size:0.82rem;">
                        <div style="text-align:center;">
                            <div style="font-weight:700;color:var(--primary);font-size:1.1rem;"><?= $tech_profile['total_jobs'] ?></div>
                            <div style="color:var(--text-muted);">Jobs Done</div>
                        </div>
                        <div style="text-align:center;">
                            <div style="font-weight:700;color:var(--primary);font-size:1.1rem;"><?= number_format((float)$tech_profile['rating'],1) ?>⭐</div>
                            <div style="color:var(--text-muted);">Rating</div>
                        </div>
                        <div style="text-align:center;">
                            <div style="font-weight:700;color:var(--primary);font-size:1.1rem;"><?= $tech_profile['experience_years'] ?>yr</div>
                            <div style="color:var(--text-muted);">Exp.</div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Account Info -->
        <div class="card">
            <div class="card-header"><h5>Account Info</h5></div>
            <div class="card-body" style="padding:0;">
                <?php
                $info = [
                    ['📅', 'Member Since', date('d M Y', strtotime($user['created_at']))],
                    ['📧', 'Email',        $user['email']],
                    ['📞', 'Phone',        $user['phone'] ?: '—'],
                    ['📍', 'City',         ($user['city'] ? $user['city'].', '.$user['state'] : '—')],
                ];
                foreach ($info as [$icon, $label, $val]):
                ?>
                <div style="display:flex;align-items:center;gap:12px;padding:12px 18px;border-bottom:1px solid var(--border-light);">
                    <span style="font-size:1rem;width:24px;"><?= $icon ?></span>
                    <div style="flex:1;">
                        <div style="font-size:0.72rem;color:var(--text-muted);font-weight:600;text-transform:uppercase;"><?= $label ?></div>
                        <div style="font-size:0.875rem;color:var(--text);font-weight:500;"><?= htmlspecialchars($val) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Right: Edit Forms -->
    <div style="display:flex;flex-direction:column;gap:20px;">

        <!-- Profile Edit Form -->
        <div class="card">
            <div class="card-header"><h5>Edit Profile</h5></div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_profile" value="1">

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                        <div class="form-group">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone Number *</label>
                            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+91 98765 43210" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Address</label>
                        <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($user['address'] ?? '') ?>" placeholder="Street address">
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                        <div class="form-group">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($user['city'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">State</label>
                            <input type="text" name="state" class="form-control" value="<?= htmlspecialchars($user['state'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Profile Photo</label>
                        <div class="file-upload-area" id="profileUploadArea">
                            <input type="file" name="profile_image" id="profileImageInput" accept="image/*" style="display:none;" onchange="previewProfileImage(event)">
                            <div id="profileUploadPlaceholder">
                                <div style="font-size:2rem;margin-bottom:8px;">📸</div>
                                <div style="font-size:0.875rem;color:var(--text-muted);">Click to upload a new profile photo</div>
                                <div style="font-size:0.75rem;color:var(--text-muted);margin-top:4px;">JPG, PNG, GIF — max 5MB</div>
                                <button type="button" class="btn btn-outline btn-sm" style="margin-top:12px;" onclick="document.getElementById('profileImageInput').click()">Choose Photo</button>
                            </div>
                            <div id="profilePreview" style="display:none;text-align:center;">
                                <img id="profilePreviewImg" src="" style="width:80px;height:80px;border-radius:50%;object-fit:cover;margin-bottom:8px;">
                                <div style="font-size:0.8rem;color:var(--accent);">New photo selected</div>
                                <button type="button" onclick="clearProfileImage()" style="background:none;border:none;color:var(--danger);font-size:0.78rem;cursor:pointer;margin-top:4px;">Remove</button>
                            </div>
                        </div>
                    </div>

                    <?php if ($role === 'technician'): ?>
                    <hr style="border:none;border-top:1px solid var(--border);margin:20px 0;">
                    <div style="font-size:0.9rem;font-weight:700;color:var(--text);margin-bottom:16px;">Technician Details</div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                        <div class="form-group">
                            <label class="form-label">Specialization</label>
                            <input type="text" name="specialization" class="form-control" value="<?= htmlspecialchars($tech_profile['specialization'] ?? '') ?>" placeholder="e.g. Residential Solar">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Years of Experience</label>
                            <input type="number" name="experience_years" class="form-control" min="0" max="50" value="<?= $tech_profile['experience_years'] ?? 0 ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Availability</label>
                        <select name="availability" class="form-control">
                            <option value="available" <?= ($tech_profile['availability'] ?? '') === 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="busy"      <?= ($tech_profile['availability'] ?? '') === 'busy'      ? 'selected' : '' ?>>Busy</option>
                            <option value="off"       <?= ($tech_profile['availability'] ?? '') === 'off'       ? 'selected' : '' ?>>Off</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Certifications</label>
                        <input type="text" name="certifications" class="form-control" value="<?= htmlspecialchars($tech_profile['certifications'] ?? '') ?>" placeholder="e.g. MNRE Certified, NABCEP">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Bio</label>
                        <textarea name="bio" class="form-control" rows="3" placeholder="Brief professional bio..."><?= htmlspecialchars($tech_profile['bio'] ?? '') ?></textarea>
                    </div>
                    <?php endif; ?>

                    <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:8px;">
                        <button type="reset" class="btn btn-outline btn-sm">Reset</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card">
            <div class="card-header"><h5>Change Password</h5></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
                        </div>
                    </div>
                    <div style="display:flex;justify-content:flex-end;margin-top:8px;">
                        <button type="submit" class="btn btn-primary btn-sm">Update Password</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
function previewProfileImage(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profilePreviewImg').src = e.target.result;
            document.getElementById('profileUploadPlaceholder').style.display = 'none';
            document.getElementById('profilePreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
}
function clearProfileImage() {
    document.getElementById('profileImageInput').value = '';
    document.getElementById('profileUploadPlaceholder').style.display = 'block';
    document.getElementById('profilePreview').style.display = 'none';
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
