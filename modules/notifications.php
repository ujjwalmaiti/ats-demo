<?php
/**
 * Notifications AJAX Module
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();
header('Content-Type: application/json');

$db = Database::get();
$uid = get_session_user_id();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'mark_read') {
    $nid = (int) ($_POST['id'] ?? 0);
    if ($nid) {
        $stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?");
        $stmt->execute([$nid, $uid]);
    }
    json_response(true, 'Marked as read.');
}

if ($action === 'mark_all') {
    mark_all_read($uid);
    json_response(true, 'All notifications marked as read.');
}

if ($action === 'count') {
    json_response(true, '', ['count' => get_unread_count($uid)]);
}

if ($action === 'list') {
    $notifs = get_notifications($uid, 10);
    json_response(true, '', ['notifications' => $notifs]);
}

json_response(false, 'Invalid action.');
