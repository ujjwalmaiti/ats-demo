<?php
/**
 * Department Head Dashboard
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['department', 'admin']);

$GLOBALS['page_title'] = 'Department Dashboard';
$GLOBALS['breadcrumb'] = 'Department » Dashboard';

$db = Database::get();
$uid = get_session_user_id();
$dept_id = (int) ($_SESSION['dept_id'] ?? 0);

$open_jobs_stmt = $db->prepare("SELECT COUNT(*) FROM jobs j WHERE (j.department_id=? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id=j.id AND jc.department_id=?)) AND j.status='open'");
$open_jobs_stmt->execute([$dept_id, $dept_id]);
$open_jobs = $open_jobs_stmt->fetchColumn();

$total_candidates_stmt = $db->prepare("SELECT COUNT(*) FROM candidates c JOIN jobs j ON j.id=c.job_id WHERE (j.department_id=? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id=j.id AND jc.department_id=?)) AND c.overall_status='active'");
$total_candidates_stmt->execute([$dept_id, $dept_id]);
$total_candidates = $total_candidates_stmt->fetchColumn();

$teamleads_stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE department_id=? AND role='teamlead' AND is_active=1");
$teamleads_stmt->execute([$dept_id]);
$teamleads = $teamleads_stmt->fetchColumn();

$joined_stmt = $db->prepare("SELECT COUNT(*) FROM candidates c JOIN jobs j ON j.id=c.job_id WHERE (j.department_id=? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id=j.id AND jc.department_id=?)) AND c.overall_status='joined'");
$joined_stmt->execute([$dept_id, $dept_id]);
$joined = $joined_stmt->fetchColumn();

// Jobs in this department OR shared with it
$jobs = $db->prepare("
    SELECT j.*, cl.company_name, 
           COUNT(DISTINCT ja.recruiter_id) as recruiters,
           COUNT(DISTINCT can.id) as candidates,
           (CASE WHEN j.department_id = ? THEN 0 ELSE 1 END) as is_shared
    FROM jobs j 
    JOIN clients cl ON cl.id=j.client_id 
    LEFT JOIN job_assignments ja ON ja.job_id=j.id AND ja.status='active'
    LEFT JOIN candidates can ON can.job_id=j.id AND can.overall_status='active'
    WHERE j.department_id=? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id=j.id AND jc.department_id=?)
    GROUP BY j.id ORDER BY j.priority DESC LIMIT 8
");
$jobs->execute([$dept_id, $dept_id, $dept_id]);
$jobs = $jobs->fetchAll();

// Team Leads
$tls = $db->prepare("
    SELECT u.*, COUNT(DISTINCT ja.job_id) as assigned_jobs, COUNT(DISTINCT r.id) as recruiters
    FROM users u
    LEFT JOIN job_assignments ja ON ja.teamlead_id=u.id AND ja.status='active'
    LEFT JOIN users r ON r.department_id=u.department_id AND r.role='recruiter'
    WHERE u.department_id=? AND u.role='teamlead' AND u.is_active=1
    GROUP BY u.id
");
$tls->execute([$dept_id]);
$tls = $tls->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Department Overview 🏢</div>
        <div class="page-header-sub">Monitor jobs, team leads, and candidate progress across your department.</div>
    </div>
    <a href="<?= BASE_URL ?>/pages/jobs.php" class="btn btn-primary"><i class="bi bi-briefcase"></i> View All Jobs</a>
</div>

<div class="grid-4" style="margin-bottom:24px;">
    <div class="stat-card" style="--stat-color:#4f46e5;--stat-light:#e0e7ff;">
        <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $open_jobs ?>
            </div>
            <div class="stat-label">Open Jobs</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#f59e0b;--stat-light:#fef3c7;">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_candidates ?>
            </div>
            <div class="stat-label">Active Candidates</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#8b5cf6;--stat-light:#ede9fe;">
        <div class="stat-icon"><i class="fas fa-users-cog"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $teamleads ?>
            </div>
            <div class="stat-label">Team Leads</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#10b981;--stat-light:#d1fae5;">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $joined ?>
            </div>
            <div class="stat-label">Candidates Joined</div>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Jobs Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-list-task" style="color:var(--primary);"></i> Jobs in Department</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Client</th>
                        <th>Priority</th>
                        <th>Recruiters</th>
                        <th>Candidates</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $j): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <div style="font-weight:600;">
                                        <?= sanitize($j['title']) ?>
                                    </div>
                                    <?php if ($j['is_shared']): ?>
                                        <span class="badge" style="background:var(--purple);font-size:10px;">SHARED</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="font-size:12px;">
                                <?= sanitize($j['company_name']) ?>
                            </td>
                            <td>
                                <?= get_priority_badge($j['priority']) ?>
                            </td>
                            <td><span class="badge bg-primary">
                                    <?= $j['recruiters'] ?>
                                </span></td>
                            <td><span class="badge bg-info">
                                    <?= $j['candidates'] ?>
                                </span></td>
                            <td>
                                <?= get_status_badge($j['status']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Team Leads -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-people" style="color:var(--purple);"></i> My Team Leads</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($tls)): ?>
                <div class="empty-state">
                    <div class="empty-icon">👥</div>
                    <h4>No team leads in department</h4>
                </div>
            <?php else: ?>
                <?php foreach ($tls as $tl): ?>
                    <div
                        style="padding:14px 16px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;gap:12px;">
                        <div class="avatar avatar-md" style="background:linear-gradient(135deg,var(--purple),var(--primary));">
                            <?= strtoupper(substr($tl['name'], 0, 1)) ?>
                        </div>
                        <div style="flex:1;">
                            <div style="font-weight:600;font-size:14px;">
                                <?= sanitize($tl['name']) ?>
                            </div>
                            <div style="font-size:12px;color:var(--text-muted);">
                                <?= sanitize($tl['email']) ?>
                            </div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-size:13px;font-weight:700;color:var(--primary);">
                                <?= $tl['assigned_jobs'] ?> jobs
                            </div>
                            <div style="font-size:11px;color:var(--text-muted);">assigned</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>