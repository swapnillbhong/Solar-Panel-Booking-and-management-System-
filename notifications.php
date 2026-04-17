<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$page_title   = 'Notifications';
$current_page = 'notifications';
$layout       = 'dashboard';

$user_id = $_SESSION['user_id'];

// --- Actions ---
// Mark single notification as read (AJAX or direct)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_all_read') {
        $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$user_id]);
        setFlash('success', 'All notifications marked as read.');
        redirect(APP_URL . '/notifications.php');
    } elseif ($action === 'mark_read' && !empty($_POST['notif_id'])) {
        $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([(int)$_POST['notif_id'], $user_id]);
        redirect(APP_URL . '/notifications.php?' . http_build_query(array_filter(['type' => $_GET['type'] ?? '', 'page' => $_GET['page'] ?? ''])));
    } elseif ($action === 'delete' && !empty($_POST['notif_id'])) {
        $pdo->prepare("DELETE FROM notifications WHERE id=? AND user_id=?")->execute([(int)$_POST['notif_id'], $user_id]);
        setFlash('success', 'Notification deleted.');
        redirect(APP_URL . '/notifications.php?' . http_build_query(array_filter(['type' => $_GET['type'] ?? '', 'page' => $_GET['page'] ?? ''])));
    } elseif ($action === 'delete_all_read') {
        $pdo->prepare("DELETE FROM notifications WHERE user_id=? AND is_read=1")->execute([$user_id]);
        setFlash('success', 'Read notifications cleared.');
        redirect(APP_URL . '/notifications.php');
    }
}

// Mark single notification as read when clicking it
if (!empty($_GET['read_id'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([(int)$_GET['read_id'], $user_id]);
    // Redirect to the link if provided
    $notif = $pdo->prepare("SELECT link FROM notifications WHERE id=? AND user_id=?");
    $notif->execute([(int)$_GET['read_id'], $user_id]);
    $row = $notif->fetch();
    if (!empty($row['link'])) {
        redirect(APP_URL . $row['link']);
    }
    redirect(APP_URL . '/notifications.php');
}

// --- Filters ---
$type_filter = $_GET['type'] ?? '';
$valid_types = ['info', 'success', 'warning', 'danger', 'reminder'];
if (!in_array($type_filter, $valid_types)) $type_filter = '';

$show_unread = isset($_GET['unread']) && $_GET['unread'] === '1';

// --- Pagination ---
$per_page    = 15;
$page_num    = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($page_num - 1) * $per_page;

// Build query
$where  = "WHERE user_id = ?";
$params = [$user_id];
if ($type_filter !== '') {
    $where  .= " AND type = ?";
    $params[] = $type_filter;
}
if ($show_unread) {
    $where .= " AND is_read = 0";
}

$total_count = $pdo->prepare("SELECT COUNT(*) FROM notifications $where");
$total_count->execute($params);
$total_count = (int)$total_count->fetchColumn();
$total_pages = max(1, (int)ceil($total_count / $per_page));

$stmt = $pdo->prepare("SELECT * FROM notifications $where ORDER BY created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$notifications = $stmt->fetchAll();

// Unread count for badge
$unread_total = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
$unread_total->execute([$user_id]);
$unread_total = (int)$unread_total->fetchColumn();

// Type icon / color map
function getNotifIcon($type) {
    $icons = [
        'info'     => ['color'=>'#3b82f6', 'icon'=>'ℹ'],
        'success'  => ['color'=>'#10b981', 'icon'=>'✓'],
        'warning'  => ['color'=>'#f59e0b', 'icon'=>'⚠'],
        'danger'   => ['color'=>'#ef4444', 'icon'=>'✕'],
        'reminder' => ['color'=>'#8b5cf6', 'icon'=>'⏰'],
    ];
    return $icons[$type] ?? $icons['info'];
}

include __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<div class="page-header-row">
    <div>
        <h2>Notifications
            <?php if ($unread_total > 0): ?>
            <span class="badge badge-danger" style="font-size:14px;vertical-align:middle;margin-left:8px;"><?= $unread_total ?></span>
            <?php endif; ?>
        </h2>
        <p>Your alerts, updates, and reminders</p>
    </div>
    <div style="display:flex;gap:10px;">
        <?php if ($unread_total > 0): ?>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn btn-outline btn-sm">Mark All Read</button>
        </form>
        <?php endif; ?>
        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete all read notifications?');">
            <input type="hidden" name="action" value="delete_all_read">
            <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#ef4444;border:1px solid #fca5a5;">Clear Read</button>
        </form>
    </div>
</div>

<?php showFlash(); ?>

<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <span style="font-size:13px;color:var(--text-muted);font-weight:500;">Filter:</span>
            <a href="<?= APP_URL ?>/notifications.php" class="btn btn-sm <?= $type_filter==='' && !$show_unread ? 'btn-primary' : 'btn-outline' ?>">All</a>
            <a href="<?= APP_URL ?>/notifications.php?unread=1" class="btn btn-sm <?= $show_unread ? 'btn-primary' : 'btn-outline' ?>">
                Unread <?php if($unread_total>0): ?><span class="badge badge-danger" style="font-size:10px;padding:1px 5px;"><?= $unread_total ?></span><?php endif; ?>
            </a>
            <?php foreach ($valid_types as $vt): ?>
            <?php $ni = getNotifIcon($vt); ?>
            <a href="<?= APP_URL ?>/notifications.php?type=<?= $vt ?>" class="btn btn-sm <?= $type_filter===$vt ? 'btn-primary' : 'btn-outline' ?>" style="<?= $type_filter===$vt ? '' : "color:{$ni['color']};border-color:{$ni['color']};" ?>">
                <?= $ni['icon'] ?> <?= ucfirst($vt) ?>
            </a>
            <?php endforeach; ?>
            <span style="margin-left:auto;font-size:12px;color:var(--text-muted);">
                <?= $total_count ?> notification<?= $total_count!=1?'s':'' ?>
            </span>
        </div>
    </div>
</div>

<!-- Notifications List -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <?php if (empty($notifications)): ?>
        <div class="empty-state" style="padding:60px 20px;">
            <div style="font-size:48px;margin-bottom:16px;">🔔</div>
            <h3>No notifications</h3>
            <p><?= $show_unread ? 'You have no unread notifications.' : ($type_filter ? "No '$type_filter' notifications found." : 'You\'re all caught up!') ?></p>
            <?php if ($type_filter || $show_unread): ?>
            <a href="<?= APP_URL ?>/notifications.php" class="btn btn-primary" style="margin-top:16px;">View All</a>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="notif-list">
            <?php foreach ($notifications as $n): ?>
            <?php $ni = getNotifIcon($n['type']); ?>
            <div class="notif-item <?= !$n['is_read'] ? 'notif-unread' : '' ?>" id="notif-<?= $n['id'] ?>">
                <!-- Icon -->
                <div class="notif-icon-wrap" style="background:<?= $ni['color'] ?>20;color:<?= $ni['color'] ?>;">
                    <?= $ni['icon'] ?>
                </div>
                <!-- Content -->
                <div class="notif-content">
                    <div class="notif-header-row">
                        <strong class="notif-title <?= !$n['is_read'] ? 'unread-title' : '' ?>"><?= sanitize($n['title']) ?></strong>
                        <span class="notif-time"><?= timeAgo($n['created_at']) ?></span>
                    </div>
                    <p class="notif-message"><?= sanitize($n['message']) ?></p>
                    <div class="notif-actions">
                        <span class="badge badge-<?= $n['type']==='danger'?'danger':($n['type']==='warning'?'warning':($n['type']==='success'?'success':($n['type']==='reminder'?'primary':'info'))) ?>" style="font-size:10px;"><?= ucfirst($n['type']) ?></span>
                        <?php if (!$n['is_read']): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="mark_read">
                            <input type="hidden" name="notif_id" value="<?= $n['id'] ?>">
                            <button type="submit" class="btn-link-sm">Mark as read</button>
                        </form>
                        <?php else: ?>
                        <span style="font-size:11px;color:var(--text-muted);">Read</span>
                        <?php endif; ?>
                        <?php if (!empty($n['link'])): ?>
                        <a href="<?= APP_URL ?>/notifications.php?read_id=<?= $n['id'] ?>" class="btn-link-sm" style="color:#3b82f6;">View &rarr;</a>
                        <?php endif; ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this notification?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="notif_id" value="<?= $n['id'] ?>">
                            <button type="submit" class="btn-link-sm" style="color:#ef4444;">Delete</button>
                        </form>
                    </div>
                </div>
                <!-- Unread dot -->
                <?php if (!$n['is_read']): ?>
                <div class="notif-dot"></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div style="padding:16px 20px;border-top:1px solid var(--border-color);display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:13px;color:var(--text-muted);">
                Showing <?= ($offset + 1) ?>–<?= min($offset + $per_page, $total_count) ?> of <?= $total_count ?>
            </span>
            <div style="display:flex;gap:6px;">
                <?php if ($page_num > 1): ?>
                <a href="?page=<?= $page_num-1 ?>&type=<?= urlencode($type_filter) ?><?= $show_unread?'&unread=1':'' ?>" class="btn btn-outline btn-sm">&laquo; Prev</a>
                <?php endif; ?>
                <?php for ($p = max(1, $page_num-2); $p <= min($total_pages, $page_num+2); $p++): ?>
                <a href="?page=<?= $p ?>&type=<?= urlencode($type_filter) ?><?= $show_unread?'&unread=1':'' ?>"
                   class="btn btn-sm <?= $p===$page_num ? 'btn-primary' : 'btn-outline' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($page_num < $total_pages): ?>
                <a href="?page=<?= $page_num+1 ?>&type=<?= urlencode($type_filter) ?><?= $show_unread?'&unread=1':'' ?>" class="btn btn-outline btn-sm">Next &raquo;</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div>
</div>

<style>
/* Notification list styles */
.notif-list { }
.notif-item {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    padding: 16px 20px;
    border-bottom: 1px solid var(--border-color);
    transition: background 0.15s;
    position: relative;
}
.notif-item:last-child { border-bottom: none; }
.notif-item:hover { background: var(--bg-light); }
.notif-unread { background: #fffbeb; }
.notif-unread:hover { background: #fef3c7; }

.notif-icon-wrap {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
    font-weight: 700;
}

.notif-content { flex: 1; min-width: 0; }
.notif-header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 4px;
}
.notif-title { font-size: 14px; color: var(--text-primary); }
.unread-title { color: var(--primary-dark); }
.notif-time { font-size: 12px; color: var(--text-muted); white-space: nowrap; }
.notif-message { font-size: 13px; color: var(--text-secondary); margin: 0 0 8px; line-height: 1.5; }
.notif-actions { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.btn-link-sm {
    background: none;
    border: none;
    font-size: 12px;
    color: var(--text-muted);
    cursor: pointer;
    padding: 0;
    text-decoration: underline;
    font-family: inherit;
}
.btn-link-sm:hover { color: var(--primary); }

.notif-dot {
    width: 9px;
    height: 9px;
    background: #f59e0b;
    border-radius: 50%;
    flex-shrink: 0;
    margin-top: 6px;
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
