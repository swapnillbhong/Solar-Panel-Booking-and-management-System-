<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$page_title   = 'Manage Users';
$current_page = 'users';
$layout       = 'dashboard';

// Handle toggle status
if (isset($_GET['toggle']) && (int)$_GET['toggle'] > 0) {
    $uid = (int)$_GET['toggle'];
    if ($uid !== $_SESSION['user_id']) { // prevent self-deactivation
        $cur = $pdo->prepare("SELECT status FROM users WHERE id=?"); $cur->execute([$uid]); $cur_status = $cur->fetchColumn();
        $new_status = $cur_status === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE users SET status=? WHERE id=?")->execute([$new_status, $uid]);
        setFlash('success', 'User status updated to ' . $new_status . '.');
    }
    redirect(APP_URL . '/admin/users.php?role=' . ($_GET['role'] ?? 'all'));
}

// Filters
$role_filter   = $_GET['role']   ?? 'all';
$status_filter = $_GET['status'] ?? 'all';
$search        = sanitize($_GET['search'] ?? '');

$where = '1=1'; $params = [];
if ($role_filter !== 'all')   { $where .= " AND role=?";   $params[] = $role_filter; }
if ($status_filter !== 'all') { $where .= " AND status=?"; $params[] = $status_filter; }
if ($search) { $where .= " AND (name LIKE ? OR email LIKE ? OR city LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("SELECT * FROM users WHERE $where ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Counts
$total_customers  = $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$total_techs      = $pdo->query("SELECT COUNT(*) FROM users WHERE role='technician'")->fetchColumn();
$total_admins     = $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$inactive_count   = $pdo->query("SELECT COUNT(*) FROM users WHERE status='inactive'")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Manage Users</h2>
        <p>View and manage all registered users</p>
    </div>
    <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary btn-sm">+ Add User</a>
</div>

<?php showFlash(); ?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px;">
    <div class="stat-card stat-primary"><div class="stat-icon">👥</div><div class="stat-info-text"><div class="stat-number"><?= (int)$total_customers + (int)$total_techs + (int)$total_admins ?></div><div class="stat-label">Total Users</div></div></div>
    <div class="stat-card stat-success"><div class="stat-icon">🛒</div><div class="stat-info-text"><div class="stat-number"><?= $total_customers ?></div><div class="stat-label">Customers</div></div></div>
    <div class="stat-card stat-info"><div class="stat-icon">👷</div><div class="stat-info-text"><div class="stat-number"><?= $total_techs ?></div><div class="stat-label">Technicians</div></div></div>
    <div class="stat-card stat-warning"><div class="stat-icon">🚫</div><div class="stat-info-text"><div class="stat-number"><?= $inactive_count ?></div><div class="stat-label">Inactive</div></div></div>
</div>

<!-- Filters -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
    <?php foreach (['all'=>'All','customer'=>'Customers','technician'=>'Technicians','admin'=>'Admins'] as $v => $l):
        $active = $role_filter === $v; ?>
    <a href="?role=<?= $v ?>&status=<?= $status_filter ?><?= $search ? '&search='.urlencode($search) : '' ?>"
       style="padding:7px 16px;border-radius:20px;font-size:0.8rem;font-weight:600;text-decoration:none;border:1.5px solid <?= $active ? 'var(--primary)' : 'var(--border)' ?>;background:<?= $active ? 'var(--primary)' : '#fff' ?>;color:<?= $active ? '#fff' : 'var(--text-muted)' ?>;">
        <?= $l ?>
    </a>
    <?php endforeach; ?>
    <a href="?role=<?= $role_filter ?>&status=inactive<?= $search ? '&search='.urlencode($search) : '' ?>"
       style="padding:7px 16px;border-radius:20px;font-size:0.8rem;font-weight:600;text-decoration:none;border:1.5px solid <?= $status_filter==='inactive' ? '#ef4444' : 'var(--border)' ?>;background:<?= $status_filter==='inactive' ? '#ef4444' : '#fff' ?>;color:<?= $status_filter==='inactive' ? '#fff' : 'var(--text-muted)' ?>;">
        Inactive Only
    </a>
</div>

<form method="GET" style="display:flex;gap:10px;margin-bottom:20px;">
    <input type="hidden" name="role"   value="<?= htmlspecialchars($role_filter) ?>">
    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search by name, email, city..." style="max-width:380px;">
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($search): ?><a href="?role=<?= $role_filter ?>&status=<?= $status_filter ?>" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
</form>

<!-- Users Table -->
<?php if ($users): ?>
<div class="card">
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>City</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr style="<?= $u['status'] === 'inactive' ? 'opacity:0.6;' : '' ?>">
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:36px;height:36px;border-radius:50%;background:<?= $u['role']==='admin' ? '#ef4444' : ($u['role']==='technician' ? '#3b82f6' : 'var(--primary)') ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:0.85rem;flex-shrink:0;overflow:hidden;">
                                <?php if (!empty($u['profile_image'])): ?>
                                <img src="<?= UPLOAD_URL . htmlspecialchars($u['profile_image']) ?>" style="width:100%;height:100%;object-fit:cover;">
                                <?php else: ?>
                                <?= strtoupper(substr($u['name'],0,1)) ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div style="font-weight:600;font-size:0.875rem;color:var(--text);"><?= htmlspecialchars($u['name']) ?></div>
                                <div style="font-size:0.72rem;color:var(--text-muted);">#<?= $u['id'] ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="font-size:0.83rem;"><?= htmlspecialchars($u['email']) ?></td>
                    <td style="font-size:0.83rem;"><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
                    <td style="font-size:0.83rem;"><?= htmlspecialchars(($u['city'] ?? '—')) ?></td>
                    <td>
                        <span class="badge <?= $u['role']==='admin' ? 'badge-danger' : ($u['role']==='technician' ? 'badge-info' : 'badge-success') ?>">
                            <?= ucfirst($u['role']) ?>
                        </span>
                    </td>
                    <td><?= getStatusBadge($u['status']) ?></td>
                    <td style="font-size:0.8rem;color:var(--text-muted);"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                        <a href="?toggle=<?= $u['id'] ?>&role=<?= $role_filter ?>"
                           class="btn btn-sm" style="font-size:0.75rem;background:<?= $u['status']==='active' ? '#fef2f2' : 'rgba(16,185,129,0.08)' ?>;color:<?= $u['status']==='active' ? 'var(--danger)' : 'var(--accent)' ?>;border:1.5px solid <?= $u['status']==='active' ? '#fca5a5' : 'rgba(16,185,129,0.3)' ?>;"
                           onclick="return confirm('<?= $u['status']==='active' ? 'Deactivate' : 'Activate' ?> user <?= htmlspecialchars($u['name'], ENT_QUOTES) ?>?')">
                            <?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                        </a>
                        <?php else: ?>
                        <span style="font-size:0.75rem;color:var(--text-muted);">You</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card"><div class="card-body"><div class="empty-state"><span class="empty-icon">👥</span><h4>No users found</h4><p><?= $search ? 'No results match your search.' : 'No users registered yet.' ?></p><?php if ($search): ?><a href="?role=<?= $role_filter ?>" class="btn btn-primary btn-sm">Clear Filter</a><?php endif; ?></div></div></div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
