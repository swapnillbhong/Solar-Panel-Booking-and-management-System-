<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$page_title   = 'Assign Technicians';
$current_page = 'assign';
$layout       = 'dashboard';

// Handle assignment POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign'])) {
    $type      = sanitize($_POST['type']);
    $req_id    = (int)$_POST['request_id'];
    $tech_id   = (int)$_POST['technician_id'];
    $notes     = sanitize($_POST['notes'] ?? '');

    if ($req_id > 0 && $tech_id > 0) {
        if ($type === 'installation') {
            $old = $pdo->prepare("SELECT status, customer_id, request_number FROM installation_requests WHERE id=?");
            $old->execute([$req_id]);
            $row = $old->fetch();
            $pdo->prepare("UPDATE installation_requests SET assigned_technician=?, status='assigned', admin_notes=?, updated_at=NOW() WHERE id=?")->execute([$tech_id, $notes, $req_id]);
            logStatusChange($pdo, 'installation', $req_id, $row['status'], 'assigned', $_SESSION['user_id'], "Assigned technician. $notes");
            createNotification($pdo, $row['customer_id'], 'Technician Assigned', "A technician has been assigned to your installation request {$row['request_number']}.", 'success', APP_URL.'/customer/tracking.php?id='.$req_id);
            createNotification($pdo, $tech_id, 'New Assignment', "You have been assigned installation request {$row['request_number']}.", 'info', APP_URL.'/technician/assignments.php');
        } else {
            $old = $pdo->prepare("SELECT status, customer_id, request_number FROM service_requests WHERE id=?");
            $old->execute([$req_id]);
            $row = $old->fetch();
            $pdo->prepare("UPDATE service_requests SET assigned_technician=?, status='assigned', updated_at=NOW() WHERE id=?")->execute([$tech_id, $req_id]);
            logStatusChange($pdo, 'service', $req_id, $row['status'], 'assigned', $_SESSION['user_id'], "Assigned technician. $notes");
            createNotification($pdo, $row['customer_id'], 'Technician Assigned', "A technician has been assigned to your service request {$row['request_number']}.", 'success', APP_URL.'/customer/tracking.php?type=service&id='.$req_id);
            createNotification($pdo, $tech_id, 'New Service Job', "You have been assigned service request {$row['request_number']}.", 'info', APP_URL.'/technician/service_jobs.php');
        }
        setFlash('success', 'Technician assigned successfully!');
    }
    redirect(APP_URL . '/admin/assign_technician.php');
}

// Get unassigned installation requests
$unassigned_inst = $pdo->query("SELECT ir.*, u.name as customer_name, p.name as pkg_name FROM installation_requests ir JOIN users u ON ir.customer_id=u.id LEFT JOIN packages p ON ir.package_id=p.id WHERE ir.status IN ('pending','reviewing') ORDER BY ir.created_at ASC")->fetchAll();

// Get unassigned service requests
$unassigned_svc = $pdo->query("SELECT sr.*, u.name as customer_name FROM service_requests sr JOIN users u ON sr.customer_id=u.id WHERE sr.status='pending' ORDER BY FIELD(sr.urgency,'emergency','high','medium','low'), sr.created_at ASC")->fetchAll();

// Available technicians
$technicians = $pdo->query("SELECT u.id, u.name, u.phone, tp.specialization, tp.availability, tp.rating, tp.total_jobs, (SELECT COUNT(*) FROM installation_requests WHERE assigned_technician=u.id AND status IN ('assigned','in_progress')) + (SELECT COUNT(*) FROM service_requests WHERE assigned_technician=u.id AND status IN ('assigned','in_progress')) as active_jobs FROM users u JOIN technician_profiles tp ON u.id=tp.user_id WHERE u.status='active' ORDER BY tp.availability='available' DESC, tp.rating DESC")->fetchAll();

// Pre-select from URL params
$pre_inst_id = isset($_GET['id'])      ? (int)$_GET['id']      : 0;
$pre_svc_id  = isset($_GET['svc_id'])  ? (int)$_GET['svc_id']  : 0;

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Assign Technicians</h2>
        <p>Assign technicians to pending installation and service requests</p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= APP_URL ?>/admin/requests.php?status=pending" class="btn btn-outline btn-sm">Pending Installs (<?= count($unassigned_inst) ?>)</a>
        <a href="<?= APP_URL ?>/admin/service_requests.php?status=pending" class="btn btn-outline btn-sm">Pending Services (<?= count($unassigned_svc) ?>)</a>
    </div>
</div>

<?php showFlash(); ?>

<!-- Technicians Overview -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header"><h5>Technician Availability</h5></div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead><tr><th>Technician</th><th>Specialization</th><th>Active Jobs</th><th>Rating</th><th>Status</th></tr></thead>
            <tbody>
                <?php if ($technicians): ?>
                <?php foreach ($technicians as $t): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($t['name']) ?></strong><br><small style="color:var(--text-muted);"><?= htmlspecialchars($t['phone'] ?? '') ?></small></td>
                    <td><?= htmlspecialchars($t['specialization'] ?? '—') ?></td>
                    <td><span class="badge <?= $t['active_jobs'] > 3 ? 'badge-warning' : 'badge-success' ?>"><?= $t['active_jobs'] ?> active</span></td>
                    <td>⭐ <?= number_format((float)$t['rating'], 1) ?> (<?= $t['total_jobs'] ?> jobs)</td>
                    <td><?= getStatusBadge($t['availability']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No technicians registered yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid-2" style="gap:24px;">
    <!-- Assign to Installation -->
    <div class="card">
        <div class="card-header">
            <h5>☀️ Unassigned Installations</h5>
            <span class="badge badge-warning"><?= count($unassigned_inst) ?> pending</span>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if ($unassigned_inst): ?>
            <?php foreach ($unassigned_inst as $req): ?>
            <div style="padding:16px 18px;border-bottom:1px solid var(--border-light);" id="inst-<?= $req['id'] ?>">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;">
                    <div>
                        <div style="font-size:0.9rem;font-weight:700;color:var(--text);"><?= htmlspecialchars($req['request_number'] ?? '#'.$req['id']) ?></div>
                        <div style="font-size:0.8rem;color:var(--text-muted);"><?= htmlspecialchars($req['customer_name']) ?> — <?= htmlspecialchars($req['city'] ?? '') ?></div>
                        <div style="font-size:0.78rem;color:var(--text-muted);"><?= htmlspecialchars($req['pkg_name'] ?? 'Custom') ?> • <?= $req['preferred_date'] ? date('d M Y', strtotime($req['preferred_date'])) : 'No date set' ?></div>
                    </div>
                    <?= getStatusBadge($req['status']) ?>
                </div>
                <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <input type="hidden" name="assign"      value="1">
                    <input type="hidden" name="type"        value="installation">
                    <input type="hidden" name="request_id"  value="<?= $req['id'] ?>">
                    <select name="technician_id" class="form-control" style="flex:1;min-width:160px;" required>
                        <option value="">-- Select Technician --</option>
                        <?php foreach ($technicians as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?> (<?= $t['availability'] ?>, <?= $t['active_jobs'] ?> active)</option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm" style="white-space:nowrap;">Assign</button>
                </form>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="empty-state" style="padding:32px;"><span class="empty-icon">✅</span><h4>All installations assigned</h4></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Assign to Service -->
    <div class="card">
        <div class="card-header">
            <h5>🔧 Unassigned Service Jobs</h5>
            <span class="badge badge-warning"><?= count($unassigned_svc) ?> pending</span>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if ($unassigned_svc): ?>
            <?php foreach ($unassigned_svc as $req): ?>
            <div style="padding:16px 18px;border-bottom:1px solid var(--border-light);" id="svc-<?= $req['id'] ?>">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;">
                    <div>
                        <div style="font-size:0.9rem;font-weight:700;color:var(--text);"><?= htmlspecialchars($req['request_number'] ?? '#'.$req['id']) ?></div>
                        <div style="font-size:0.8rem;color:var(--text-muted);"><?= htmlspecialchars($req['customer_name']) ?> — <?= getServiceTypeLabel($req['service_type']) ?></div>
                        <div style="font-size:0.78rem;color:var(--text-muted);"><?= $req['preferred_date'] ? date('d M Y', strtotime($req['preferred_date'])) : 'No date' ?></div>
                    </div>
                    <?= getUrgencyBadge($req['urgency']) ?>
                </div>
                <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <input type="hidden" name="assign"     value="1">
                    <input type="hidden" name="type"       value="service">
                    <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                    <select name="technician_id" class="form-control" style="flex:1;min-width:160px;" required>
                        <option value="">-- Select Technician --</option>
                        <?php foreach ($technicians as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?> (<?= $t['availability'] ?>, <?= $t['active_jobs'] ?> active)</option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm" style="white-space:nowrap;">Assign</button>
                </form>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="empty-state" style="padding:32px;"><span class="empty-icon">✅</span><h4>All service jobs assigned</h4></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
