<?php
// includes/mark_notif.php
// AJAX endpoint: mark one or all notifications as read
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$uid    = $_SESSION['user_id'];
$action = $_POST['action'] ?? 'single';
$id     = (int)($_POST['id'] ?? 0);

if ($action === 'all') {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?");
    $stmt->execute([$uid]);
    echo json_encode(['success' => true, 'unread' => 0]);
} elseif ($id > 0) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?");
    $stmt->execute([$id, $uid]);
    $unread = getUnreadCount($pdo, $uid);
    echo json_encode(['success' => true, 'unread' => $unread]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
