<?php
/**
 * Sidebar Layout — Role-Aware
 */
$user_name = $_SESSION['user_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'recruiter';
$user_initial = strtoupper(substr($user_name, 0, 1));
$base = BASE_URL;
$current_file = basename($_SERVER['PHP_SELF']);

// Simple active link helper
// Simple active link helper
function is_active_link(string $page): string
{
    $current_file = basename($_SERVER['PHP_SELF'], '.php');
    $uri = $_SERVER['REQUEST_URI'];
    
    // Exact match for the page name
    if ($current_file === $page) return 'active';
    
    // Special case for dashboard - match any file inside /dashboard/ directory
    if ($page === 'dashboard' && strpos($uri, '/dashboard/') !== false) return 'active';
    
    return '';
}
?>
<aside class="app-sidebar">
    <!-- Brand -->
    <a href="<?= $base ?>/index.php" class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-layer-group"></i></div>
        <div>
            <div class="brand-name">ATS Pro</div>
            <div class="brand-sub">Recruitment Platform</div>
        </div>
    </a>

    <!-- User -->
    <div class="sidebar-user">
        <div class="user-avatar">
            <?= htmlspecialchars($user_initial) ?>
        </div>
        <div class="user-info">
            <div class="user-name">
                <?= htmlspecialchars($user_name) ?>
            </div>
            <div class="user-role">
                <?= ROLE_NAMES[$user_role] ?? ucfirst($user_role) ?>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">

        <!-- Always visible -->
        <div class="nav-section-label">Overview</div>
        <div class="nav-item">
            <a href="<?= $base ?>/index.php" class="nav-link-item <?= is_active_link('dashboard') ?>">
                <i class="nav-icon fas fa-th-large"></i> Dashboard
            </a>
        </div>
        <?php if ($user_role === 'candidate'): ?>
            <div class="nav-section-label">My Application</div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/candidate-portal.php" class="nav-link-item <?= is_active_link('candidate-portal') ?>">
                    <i class="nav-icon fas fa-user-circle"></i> My Portal
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/calendar.php" class="nav-link-item <?= is_active_link('calendar') ?>">
                    <i class="nav-icon fas fa-calendar-alt"></i> My Calendar
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/interviews.php" class="nav-link-item <?= is_active_link('interviews') ?>">
                    <i class="nav-icon fas fa-video"></i> My Interviews
                </a>
            </div>
        <?php endif; ?>

        <?php if (in_array($user_role, ['client', 'admin', 'bde'])): ?>
            <div class="nav-section-label">Portal</div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/client-requirements.php"
                    class="nav-link-item <?= is_active_link('client-requirements') ?>">
                    <i class="nav-icon fas fa-clipboard-list"></i> My Requirements
                </a>
            </div>
        <?php endif; ?>
        <div class="nav-item">
            <a href="<?= $base ?>/pages/notifications.php" class="nav-link-item">
                <i class="nav-icon fas fa-bell"></i> Notifications
                <?php $uc = get_unread_count((int) $_SESSION['user_id']);
                if ($uc > 0): ?>
                    <span class="nav-badge">
                        <?= $uc ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>

        <?php if (in_array($user_role, ['admin', 'bde'])): ?>
            <!-- BDE / Admin -->
            <div class="nav-section-label">Business</div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/clients.php" class="nav-link-item <?= is_active_link('clients') ?>">
                    <i class="nav-icon fas fa-building"></i> Clients
                </a>
            </div>
            <?php if ($user_role === 'bde'): ?>
                <div class="nav-item">
                    <a href="<?= $base ?>/pages/users.php" class="nav-link-item <?= is_active_link('users') ?>">
                        <i class="nav-icon fas fa-user-check"></i> Client Users
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (in_array($user_role, ['admin', 'bde', 'department', 'seniortl', 'teamlead', 'recruiter'])): ?>
            <!-- Recruitment -->
            <div class="nav-section-label">Recruitment</div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/jobs.php" class="nav-link-item <?= is_active_link('jobs') ?>">
                    <i class="nav-icon fas fa-briefcase"></i> Jobs
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/pipeline.php" class="nav-link-item <?= is_active_link('pipeline') ?>">
                    <i class="nav-icon fas fa-columns"></i> Pipeline
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/calendar.php" class="nav-link-item <?= is_active_link('calendar') ?>">
                    <i class="nav-icon fas fa-calendar-alt"></i> Interview Calendar
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/interviews.php" class="nav-link-item <?= is_active_link('interviews') ?>">
                    <i class="nav-icon fas fa-video"></i> Interviews
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/candidates.php" class="nav-link-item <?= is_active_link('candidates') ?>">
                    <i class="nav-icon fas fa-users"></i> Candidates
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/rejected-candidates.php"
                    class="nav-link-item <?= is_active_link('rejected-candidates') ?>">
                    <i class="nav-icon fas fa-user-times"></i> Rejected Candidates
                </a>
            </div>
        <?php endif; ?>

        <?php if ($user_role === 'admin'): ?>
            <!-- Admin Zone -->
            <div class="nav-section-label">Administration</div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/users.php" class="nav-link-item <?= is_active_link('users') ?>">
                    <i class="nav-icon fas fa-user-shield"></i> Users
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/departments.php" class="nav-link-item <?= is_active_link('departments') ?>">
                    <i class="nav-icon fas fa-sitemap"></i> Departments
                </a>
            </div>
        <?php endif; ?>

        <?php if (in_array($user_role, ['admin', 'bde', 'department', 'seniortl', 'teamlead', 'recruiter'])): ?>
            <div class="nav-section-label">Analytics</div>
            <div class="nav-item">
                <a href="<?= $base ?>/pages/reports.php" class="nav-link-item <?= is_active_link('reports') ?>">
                    <i class="nav-icon fas fa-chart-bar"></i> Reports
                </a>
            </div>
        <?php endif; ?>


        <div class="nav-section-label">Account</div>
        <div class="nav-item">
            <a href="<?= $base ?>/pages/profile.php" class="nav-link-item <?= is_active_link('profile') ?>">
                <i class="nav-icon fas fa-user-circle"></i> My Profile
            </a>
        </div>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <a href="<?= $base ?>/logout.php" class="nav-link-item" style="color:rgba(255,100,100,0.75);">
            <i class="nav-icon fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>