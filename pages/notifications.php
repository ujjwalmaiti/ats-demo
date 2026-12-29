<?php
/**
 * Notifications Page
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$GLOBALS['page_title'] = 'Notifications';
$GLOBALS['breadcrumb'] = 'Account » Notifications';

$db = Database::get();
$uid = get_session_user_id();

// Mark all read if requested
if (isset($_GET['mark_all'])) {
    mark_all_read($uid);
    header('Location: notifications.php');
    exit;
}

$all_notifs = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$all_notifs->execute([$uid]);
$all_notifs = $all_notifs->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Notifications</div>
        <div class="page-header-sub">
            <?= count($all_notifs) ?> total notifications
        </div>
    </div>
    <a href="?mark_all=1" class="btn btn-outline"><i class="bi bi-check2-all"></i> Mark All Read</a>
</div>

<div class="card">
    <div class="card-body" style="padding:0;">
        <?php if (empty($all_notifs)): ?>
            <div class="empty-state">
                <div class="empty-icon">🔔</div>
                <h4>No notifications yet</h4>
                <p style="font-size:13px;color:var(--text-muted);">You'll receive alerts when candidates move through
                    stages.</p>
            </div>
        <?php else: ?>
            <?php foreach ($all_notifs as $n): ?>
                <?php
                $icon_map = ['info' => 'bi-info-circle', 'success' => 'bi-check-circle', 'warning' => 'bi-exclamation-triangle', 'danger' => 'bi-x-circle'];
                $color_map = ['info' => 'var(--info)', 'success' => 'var(--success)', 'warning' => 'var(--warning)', 'danger' => 'var(--danger)'];
                $icon = $icon_map[$n['type']] ?? 'bi-bell';
                $color = $color_map[$n['type']] ?? 'var(--primary)';
                ?>
                <div class="notif-full-item <?= $n['is_read'] ? '' : 'notif-unread-full' ?>"
                    style="padding:16px 24px;border-bottom:1px solid var(--border-color);display:flex;gap:14px;transition:background .15s;<?= !$n['is_read'] ? 'background:#f0f4ff;' : '' ?>"
                    onclick="markAndGo(<?= $n['id'] ?>, '<?= $n['link'] ? BASE_URL . '/' . $n['link'] : '' ?>')">
                    <div
                        style="width:38px;height:38px;border-radius:50%;background:<?= $color ?>22;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi <?= $icon ?>" style="color:<?= $color ?>;font-size:16px;"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                            <div>
                                <div
                                    style="font-size:14px;font-weight:<?= $n['is_read'] ? '500' : '700' ?>;color:var(--text-primary);">
                                    <?= sanitize($n['title']) ?>
                                </div>
                                <div style="font-size:13px;color:var(--text-secondary);margin-top:3px;">
                                    <?= htmlspecialchars($n['message'], ENT_QUOTES) ?>
                                </div>
                            </div>
                            <div style="text-align:right;flex-shrink:0;">
                                <div style="font-size:11.5px;color:var(--text-muted);">
                                    <?= time_ago($n['created_at']) ?>
                                </div>
                                <?php if (!$n['is_read']): ?>
                                    <div
                                        style="width:8px;height:8px;background:var(--primary);border-radius:50%;margin:4px 0 0 auto;">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    async function markAndGo(id, link) {
        await atsRequest('<?= BASE_URL ?>/modules/notifications.php', { action: 'mark_read', id });
        if (link) window.location.href = link;
        else window.location.reload();
    }
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>