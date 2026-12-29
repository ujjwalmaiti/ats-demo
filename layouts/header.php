<?php
/**
 * Header Layout
 * ATS - Applicant Tracking System
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$user = current_user();
$user_name = $user['name'] ?? $_SESSION['user_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'recruiter';
$user_initial = strtoupper(substr($user_name, 0, 1));
$unread_count = get_unread_count((int) $_SESSION['user_id']);
$notifications = get_notifications((int) $_SESSION['user_id'], 6);
$role_names = ROLE_NAMES;

$page_title = $GLOBALS['page_title'] ?? 'Dashboard';
$breadcrumb = $GLOBALS['breadcrumb'] ?? ucfirst($user_role) . ' » ' . $page_title;
?><!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= sanitize($page_title) ?> —
        <?= APP_NAME ?>
    </title>
    <meta name="description" content="ATS Pro – Applicant Tracking System for streamlined recruitment.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>

<body>
    <div class="app-wrapper">

        <?php require_once dirname(__DIR__) . '/layouts/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main-content">

            <!-- Header -->
            <header class="app-header">
                <div class="header-left">
                    <button class="btn btn-icon btn-outline d-md-none" onclick="toggleSidebar()">
                        <i class="bi bi-list"></i>
                    </button>
                    <div>
                        <div class="page-title-header">
                            <?= sanitize($page_title) ?>
                        </div>
                        <div class="breadcrumb-header">
                            <?= sanitize($breadcrumb) ?>
                        </div>
                    </div>
                </div>

                <div class="header-right">
                    <!-- Notification Bell -->
                    <div style="position:relative;">
                        <button class="btn btn-icon btn-outline" id="notifBell" onclick="toggleNotifDropdown()">
                            <i class="bi bi-bell"></i>
                            <?php if ($unread_count > 0): ?>
                                <span class="notif-count-badge"
                                    style="position:absolute;top:-4px;right:-4px;background:var(--danger);color:#fff;font-size:10px;font-weight:700;padding:1px 5px;border-radius:10px;min-width:16px;text-align:center;">
                                    <?= $unread_count ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <div class="notif-dropdown" id="notifDropdown">
                            <div class="notif-header">
                                <span style="font-size:14px;font-weight:700;">Notifications</span>
                                <?php if ($unread_count > 0): ?>
                                    <a href="#" onclick="markAllNotifRead(); return false;"
                                        style="font-size:12px;color:var(--primary);text-decoration:none;font-weight:600;">Mark
                                        all read</a>
                                <?php endif; ?>
                            </div>
                            <?php if (empty($notifications)): ?>
                                <div style="padding:24px;text-align:center;color:var(--text-muted);font-size:13px;">
                                    <i class="bi bi-bell"
                                        style="font-size:28px;display:block;margin-bottom:8px;opacity:0.4;"></i>
                                    No notifications yet
                                </div>
                            <?php else: ?>
                                <?php foreach ($notifications as $n): ?>
                                    <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>"
                                        onclick="markNotifRead(<?= $n['id'] ?>, '<?= BASE_URL . '/' . ltrim($n['link'], '/') ?>')">
                                        <div class="notif-dot"></div>
                                        <div>
                                            <div class="notif-title">
                                                <?= sanitize($n['title']) ?>
                                            </div>
                                            <div class="notif-msg">
                                                <?= htmlspecialchars($n['message'], ENT_QUOTES) ?>
                                            </div>
                                            <div class="notif-time">
                                                <?= time_ago($n['created_at']) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <div style="padding:10px 16px;text-align:center;border-top:1px solid var(--border-color);">
                                    <a href="<?= BASE_URL ?>/pages/notifications.php"
                                        style="font-size:12.5px;color:var(--primary);text-decoration:none;font-weight:600;">View
                                        all notifications</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- User Menu -->
                    <div
                        style="display:flex;align-items:center;gap:10px;padding-left:12px;border-left:1px solid var(--border-color);">
                        <a href="<?= BASE_URL ?>/pages/profile.php"
                            style="display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit;">
                            <div class="avatar avatar-md"
                                style="background:linear-gradient(135deg,var(--primary),var(--purple));">
                                <?= $user_initial ?>
                            </div>
                            <div class="d-none d-sm-flex" style="flex-direction:column;">
                                <span style="font-size:13px;font-weight:600;color:var(--text-primary);">
                                    <?= sanitize($user_name) ?>
                                </span>
                                <span style="font-size:11px;color:var(--text-muted);">
                                    <?= $role_names[$user_role] ?? ucfirst($user_role) ?>
                                </span>
                            </div>
                        </a>
                    </div>

                    <!-- Logout -->
                    <a href="<?= BASE_URL ?>/logout.php" class="btn btn-sm btn-outline" title="Logout">
                        <i class="bi bi-box-arrow-right"></i>
                    </a>
                </div>
            </header>

            <!-- Page Content Start -->
            <div class="page-content">
                <div id="toastContainer" class="toast-container"></div>
                <script>
                    window.JS_BASE_URL = '<?= BASE_URL ?>';
                    console.log('ATS Debug: BASE_URL is "' + window.JS_BASE_URL + '"');
                    window.addEventListener('error', function(e) {
                        if (e.target.tagName === 'SCRIPT') {
                            console.error('ATS Debug: Failed to load script:', e.target.src);
                        }
                    }, true);
                </script>
                <!-- Select2 -->
                <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<!-- Global Confirm Modal -->
<div class="modal-overlay" id="globalConfirmModal">
    <div class="modal-box confirm-box">
        <div class="modal-body" style="padding: 30px 24px 10px;">
            <div id="confirmIcon" class="confirm-icon">
                <i class="bi bi-question-circle"></i>
            </div>
            <h3 id="confirmTitle" class="confirm-title">Confirm Action</h3>
            <p id="confirmMessage" class="confirm-msg">Are you sure you want to proceed?</p>
        </div>
        <div class="modal-footer confirm-footer">
            <button type="button" class="btn btn-outline" id="confirmCancelBtn">Cancel</button>
            <button type="button" class="btn btn-primary" id="confirmOkBtn">Confirm</button>
        </div>
    </div>
</div>