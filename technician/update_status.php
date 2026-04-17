<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin('technician');

$page_title   = 'Update Status';
$current_page = 'assignments';
$layout       = 'dashboard';
$uid          = $_SESSION['user_id'];

$type = sanitize($_GET['type'] ?? 'installation');
$id   = (int)($_GET['id'] ?? 0);

if (!in_array($type, ['installation', 'service']) || $id <= 0) {
    setFlash('danger', 'Invalid request.');
    redirect(APP_URL . '/technician/dashboard.php');
}

// Fetch the job (must be assigned to this technician)
if ($type === 'installation') {
    $stmt = $pdo->prepare("SELECT ir.*, u.name as customer_name, u.phone as customer_phone, p.name as pkg_name FROM installation_requests ir JOIN users u ON ir.customer_id=u.id LEFT JOIN packages p ON ir.package_id=p.id WHERE ir.id=? AND ir.assigned_technician=?");
} else {
    $stmt = $pdo->prepare("SELECT sr.*, u.name as customer_name, u.phone as customer_phone, ir.request_number as inst_number FROM service_requests sr JOIN users u ON sr.customer_id=u.id LEFT JOIN installation_requests ir ON sr.installation_id=ir.id WHERE sr.id=? AND sr.assigned_technician=?");
}
$stmt->execute([$id, $uid]);
$job = $stmt->fetch();

if (!$job) {
    setFlash('danger', 'Job not found or not assigned to you.');
    redirect(APP_URL . '/technician/dashboard.php');
}

// Allowed next statuses
if ($type === 'installation') {
    $status_flow = ['assigned' => ['in_progress'], 'in_progress' => ['completed']];
} else {
    $status_flow = ['assigned' => ['in_progress'], 'in_progress' => ['completed']];
}
$allowed_next = $status_flow[$job['status']] ?? [];

// Handle form submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = sanitize($_POST['new_status']);
    $notes      = sanitize($_POST['notes'] ?? '');
    $actual_cost = isset($_POST['actual_cost']) ? (float)$_POST['actual_cost'] : null;
    $comp_date  = sanitize($_POST['completion_date'] ?? '');

    if (!in_array($new_status, $allowed_next)) {
        $errors[] = 'Invalid status transition.';
    }

    if (empty($errors)) {
        $old_status = $job['status'];

        if ($type === 'installation') {
            if ($new_status === 'completed') {
                $upd = $pdo->prepare("UPDATE installation_requests SET status=?, admin_notes=CONCAT(COALESCE(admin_notes,''),' | Tech: ', ?), actual_cost=?, completion_date=?, updated_at=NOW() WHERE id=?");
                $upd->execute([$new_status, $notes, $actual_cost ?: $job['estimated_cost'], $comp_date ?: date('Y-m-d'), $id]);
            } else {
                $upd = $pdo->prepare("UPDATE installation_requests SET status=?, updated_at=NOW() WHERE id=?");
                $upd->execute([$new_status, $id]);
            }
        } else {
            if ($new_status === 'completed') {
                $upd = $pdo->prepare("UPDATE service_requests SET status=?, technician_notes=?, cost=?, completion_date=?, updated_at=NOW() WHERE id=?");
                $upd->execute([$new_status, $notes, $actual_cost, $comp_date ?: date('Y-m-d'), $id]);
            } else {
                $upd = $pdo->prepare("UPDATE service_requests SET status=?, technician_notes=?, updated_at=NOW() WHERE id=?");
                $upd->execute([$new_status, $notes, $id]);
            }
        }

        // Log status change
        logStatusChange($pdo, $type, $id, $old_status, $new_status, $uid, $notes);

        // Notify customer
        $notif_title = $new_status === 'completed'
            ? ucfirst($type) . ' Job Completed!'
            : ucfirst($type) . ' Job In Progress';
        $notif_msg = $new_status === 'completed'
            ? "Your {$type} request #{$job['request_number']} has been completed by our technician."
            : "Work has started on your {$type} request #{$job['request_number']}.";
        $notif_type = $new_status === 'completed' ? 'success' : 'info';
        $notif_link = $type === 'installation'
            ? APP_URL . '/customer/tracking.php?id=' . $id
            : APP_URL . '/customer/tracking.php?type=service&id=' . $id;
        createNotification($pdo, $job['customer_id'], $notif_title, $notif_msg, $notif_type, $notif_link);

        setFlash('success', 'Status updated to "' . ucfirst(str_replace('_',' ',$new_status)) . '" successfully!');
        redirect(APP_URL . '/technician/' . ($type === 'installation' ? 'assignments' : 'service_jobs') . '.php');
    }
}

$current_page_title = 'Update Status';
include __DIR__ . '/../includes/header.php';

$statusLabels = ['assigned' => 'Assigned', 'in_progress' => 'In Progress', 'completed' => 'Completed'];
?>

<div class="page-header-row">
    <div>
        <h2>Update Job Status</h2>
        <p><?= $type === 'installation' ? 'Installation' : 'Service' ?> Request — <?= htmlspecialchars($job['request_number'] ?? '#'.$id) ?></p>
    </div>
    <a href="<?= APP_URL ?>/technician/<?= $type === 'installation' ? 'assignments' : 'service_jobs' ?>.php" class="btn btn-outline btn-sm">← Back</a>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger alert-dismissible"><span><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></span><button onclick="this.parentElement.remove()" class="alert-close">&times;</button></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start;">
    <!-- Form -->
    <div class="card">
        <div class="card-header">
            <h5>Update Status</h5>
            <span>Current: <?= getStatusBadge($job['status']) ?></span>
        </div>
        <div class="card-body">
            <?php if (empty($allowed_next)): ?>
            <div class="alert alert-info">
                <span>This job is <strong><?= $statusLabels[$job['status']] ?? $job['status'] ?></strong>. No further status update is possible from your end.</span>
            </div>
            <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">New Status *</label>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:4px;">
                        <?php foreach ($allowed_next as $s):
                            $statusIcons = ['in_progress' => '⚡', 'completed' => '✅'];
                            $statusColors = ['in_progress' => 'var(--primary)', 'completed' => 'var(--accent)'];
                        ?>
                        <label style="display:flex;align-items:center;gap:10px;padding:14px 20px;border:2px solid var(--border);border-radius:var(--radius);cursor:pointer;flex:1;min-width:140px;transition:all 0.2s;"
                               onclick="this.style.borderColor='<?= $statusColors[$s] ?? 'var(--primary)' ?>';this.style.background='<?= $statusColors[$s] ?? 'var(--primary)' ?>11'">
                            <input type="radio" name="new_status" value="<?= $s ?>" style="display:none;" onclick="document.getElementById('completionFields').style.display='<?= $s==='completed' ? 'block' : 'none' ?>'">
                            <span style="font-size:1.3rem;"><?= $statusIcons[$s] ?? '🔄' ?></span>
                            <span style="font-weight:600;color:var(--text);"><?= $statusLabels[$s] ?? ucfirst($s) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="completionFields" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div class="form-group">
                            <label class="form-label">Completion Date</label>
                            <input type="date" name="completion_date" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Actual Cost (₹)</label>
                            <input type="number" name="actual_cost" class="form-control" step="0.01" min="0" value="<?= $job['estimated_cost'] ?? '' ?>" placeholder="Enter final cost">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Notes / Remarks</label>
                    <textarea name="notes" class="form-control" rows="4" placeholder="Describe work done, issues found, parts used, etc...."><?= htmlspecialchars($type === 'service' ? ($job['technician_notes'] ?? '') : '') ?></textarea>
                </div>

                <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px;">
                    <a href="<?= APP_URL ?>/technician/<?= $type === 'installation' ? 'assignments' : 'service_jobs' ?>.php" class="btn btn-outline btn-sm">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Status Update</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Job Details Sidebar -->
    <div style="display:flex;flex-direction:column;gap:16px;">
        <div class="card">
            <div class="card-header"><h5>Job Details</h5></div>
            <div class="card-body" style="padding:0;">
                <?php
                $details = [];
                if ($type === 'installation') {
                    $details = [
                        ['Request #',    $job['request_number'] ?? '#'.$id],
                        ['Package',      $job['pkg_name'] ?? 'Custom'],
                        ['Customer',     $job['customer_name']],
                        ['Phone',        $job['customer_phone'] ?? '—'],
                        ['Address',      $job['installation_address'] ?? '—'],
                        ['City',         ($job['city'] ?? '—').', '.($job['state'] ?? '')],
                        ['Preferred Date', $job['preferred_date'] ? date('d M Y', strtotime($job['preferred_date'])) : '—'],
                        ['Est. Cost',    $job['estimated_cost'] ? '₹'.number_format($job['estimated_cost']) : '—'],
                    ];
                } else {
                    $details = [
                        ['Request #',    $job['request_number'] ?? '#'.$id],
                        ['Service Type', getServiceTypeLabel($job['service_type'])],
                        ['Customer',     $job['customer_name']],
                        ['Phone',        $job['customer_phone'] ?? '—'],
                        ['Urgency',      ucfirst($job['urgency'])],
                        ['Preferred Date', $job['preferred_date'] ? date('d M Y', strtotime($job['preferred_date'])) : '—'],
                        ['Installation Ref', $job['inst_number'] ?? '—'],
                    ];
                }
                foreach ($details as [$label, $value]):
                ?>
                <div style="display:flex;justify-content:space-between;align-items:flex-start;padding:10px 16px;border-bottom:1px solid var(--border-light);font-size:0.82rem;">
                    <span style="color:var(--text-muted);"><?= $label ?></span>
                    <span style="font-weight:600;color:var(--text);text-align:right;max-width:60%;"><?= htmlspecialchars($value) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($type === 'installation' && $job['special_notes']): ?>
        <div class="card" style="border-left:3px solid var(--primary);">
            <div class="card-body">
                <div style="font-size:0.78rem;font-weight:700;color:var(--primary);margin-bottom:8px;">CUSTOMER NOTES</div>
                <div style="font-size:0.875rem;color:var(--text);"><?= htmlspecialchars($job['special_notes']) ?></div>
            </div>
        </div>
        <?php elseif ($type === 'service' && $job['description']): ?>
        <div class="card" style="border-left:3px solid var(--primary);">
            <div class="card-body">
                <div style="font-size:0.78rem;font-weight:700;color:var(--primary);margin-bottom:8px;">ISSUE DESCRIPTION</div>
                <div style="font-size:0.875rem;color:var(--text);"><?= htmlspecialchars($job['description']) ?></div>
            </div>
        </div>
        <?php endif; ?>

        <?php
        // Status history
        $histStmt = $pdo->prepare("SELECT sh.*, u.name as changed_by_name FROM status_history sh LEFT JOIN users u ON sh.changed_by=u.id WHERE sh.request_type=? AND sh.request_id=? ORDER BY sh.created_at DESC LIMIT 5");
        $histStmt->execute([$type, $id]);
        $history = $histStmt->fetchAll();
        if ($history):
        ?>
        <div class="card">
            <div class="card-header"><h5>Status History</h5></div>
            <div class="card-body" style="padding:12px 0;">
                <?php foreach ($history as $h): ?>
                <div style="display:flex;gap:10px;padding:8px 16px;border-bottom:1px solid var(--border-light);font-size:0.8rem;">
                    <div style="flex:1;">
                        <span style="color:var(--text-muted);"><?= htmlspecialchars($h['old_status'] ?? 'New') ?></span>
                        <span style="color:var(--text-muted);padding:0 4px;">→</span>
                        <span style="font-weight:700;color:var(--text);"><?= ucfirst(str_replace('_',' ',$h['new_status'])) ?></span>
                        <?php if ($h['notes']): ?>
                        <div style="color:var(--text-muted);margin-top:2px;font-size:0.75rem;"><?= htmlspecialchars(substr($h['notes'],0,80)) ?></div>
                        <?php endif; ?>
                    </div>
                    <div style="color:var(--text-muted);white-space:nowrap;"><?= timeAgo($h['created_at']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-show completion fields if only one option exists and it's completed
document.addEventListener('DOMContentLoaded', function() {
    const radios = document.querySelectorAll('input[name="new_status"]');
    radios.forEach(r => {
        r.addEventListener('change', function() {
            document.getElementById('completionFields').style.display = this.value === 'completed' ? 'block' : 'none';
        });
    });
    if (radios.length === 1) {
        radios[0].checked = true;
        radios[0].dispatchEvent(new Event('change'));
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
