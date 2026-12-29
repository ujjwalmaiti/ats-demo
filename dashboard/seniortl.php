<?php
/**
 * Senior Team Lead Dashboard - Consolidated Departmental Data
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['seniortl', 'admin']);

$GLOBALS['page_title'] = 'Senior TL Dashboard';
$GLOBALS['breadcrumb'] = 'Senior TL » Dashboard';

$db = Database::get();
$uid = get_session_user_id();
$dept_id = (int) ($_SESSION['dept_id'] ?? 0);

// Department Statistics
$stmt = $db->prepare("SELECT COUNT(*) FROM jobs j WHERE (j.department_id=? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id=j.id AND jc.department_id=?)) AND j.status='open'");
$stmt->execute([$dept_id, $dept_id]);
$dept_jobs = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE department_id=? AND role='recruiter' AND is_active=1");
$stmt->execute([$dept_id]);
$dept_recruiters = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(c.id) FROM candidates c JOIN jobs j ON j.id=c.job_id WHERE (j.department_id=? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id=j.id AND jc.department_id=?)) AND c.overall_status='active'");
$stmt->execute([$dept_id, $dept_id]);
$dept_candidates = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(c.id) FROM candidates c JOIN jobs j ON j.id=c.job_id WHERE (j.department_id=? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id=j.id AND jc.department_id=?)) AND c.overall_status='joined'");
$stmt->execute([$dept_id, $dept_id]);
$dept_joined = $stmt->fetchColumn();

// Verification Queue (Point 9)
$stmt = $db->prepare("
    SELECT c.*, j.title as job_title, u.name as recruiter_name
    FROM candidates c
    JOIN jobs j ON j.id = c.job_id
    JOIN users u ON u.id = c.recruiter_id
    WHERE (j.department_id = ? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id = j.id AND jc.department_id = ?))
    AND c.current_stage_id = 9
    ORDER BY c.updated_at DESC
");
$stmt->execute([$dept_id, $dept_id]);
$verification_queue = $stmt->fetchAll();

// Department Jobs
$jobs_stmt = $db->prepare("
    SELECT j.*, cl.company_name,
        COUNT(DISTINCT can.id) as candidate_count,
        SUM(can.overall_status='joined') as joined_count
    FROM jobs j
    JOIN clients cl ON cl.id=j.client_id
    LEFT JOIN candidates can ON can.job_id=j.id
    WHERE (j.department_id=? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id=j.id AND jc.department_id=?)) 
    AND j.status='open'
    GROUP BY j.id
    ORDER BY j.priority DESC, j.created_at DESC
    LIMIT 10
");
$jobs_stmt->execute([$dept_id, $dept_id]);
$all_dept_jobs = $jobs_stmt->fetchAll();

// Recruiters Performance in this Department
$rec_stmt = $db->prepare("
    SELECT u.*, 
        (SELECT COUNT(DISTINCT job_id) FROM job_assignments ja WHERE ja.recruiter_id=u.id AND ja.status='active') as job_count,
        (SELECT COUNT(*) FROM candidates c WHERE c.recruiter_id=u.id AND c.overall_status='active') as cand_count
    FROM users u
    WHERE u.department_id=? AND u.role='recruiter' AND u.is_active=1
    ORDER BY u.name ASC
");
$rec_stmt->execute([$dept_id]);
$dept_recruiters_list = $rec_stmt->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Department Consolidated View 🏢</div>
        <div class="page-header-sub">Overview of your department's recruitment pipeline and team performance.</div>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= BASE_URL ?>/pages/reports.php" class="btn btn-outline"><i class="bi bi-graph-up"></i> Department
            Analytics</a>
        <a href="<?= BASE_URL ?>/pages/jobs.php" class="btn btn-primary"><i class="bi bi-briefcase"></i> View All
            Requirements</a>
    </div>
</div>

<div class="grid-4" style="margin-bottom:24px;">
    <div class="stat-card" style="--stat-color:#4f46e5;--stat-light:#e0e7ff;">
        <div class="stat-icon"><i class="fas fa-building"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $dept_jobs ?></div>
            <div class="stat-label">Active Requirements</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#8b5cf6;--stat-light:#ede9fe;">
        <div class="stat-icon"><i class="fas fa-user-shield"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $dept_recruiters ?></div>
            <div class="stat-label">Dept. Recruiters</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#f59e0b;--stat-light:#fef3c7;">
        <div class="stat-icon"><i class="fas fa-user-clock"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $dept_candidates ?></div>
            <div class="stat-label">Active Pipeline</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#10b981;--stat-light:#d1fae5;">
        <div class="stat-icon"><i class="fas fa-trophy"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $dept_joined ?></div>
            <div class="stat-label">Total Selected</div>
        </div>
    </div>
</div>

<!-- Verification Queue (Point 9) -->
<div class="card" style="margin-bottom:24px; border-top:3px solid var(--warning);">
    <div class="card-header">
        <h3 class="card-title text-warning"><i class="bi bi-shield-check"></i> Profiles Pending Final Verification</h3>
        <span class="badge bg-warning"><?= count($verification_queue) ?></span>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($verification_queue)): ?>
            <div style="padding:30px; text-align:center; color:var(--text-muted);">
                Everything cleared! No profiles waiting for verification.
            </div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Candidate</th>
                        <th>Job Role</th>
                        <th>Recruiter</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($verification_queue as $vq): ?>
                        <tr>
                            <td>
                                <div style="font-weight:700;"><?= sanitize($vq['full_name']) ?></div>
                                <div style="font-size:11px;color:var(--text-muted);"><?= sanitize($vq['location']) ?> |
                                    <?= format_date($vq['updated_at']) ?>
                                </div>
                            </td>
                            <td><?= sanitize($vq['job_title']) ?></td>
                            <td><?= sanitize($vq['recruiter_name']) ?></td>
                            <td style="text-align:right;">
                                <div style="display:flex; gap:6px; justify-content:flex-end;">
                                    <a href="<?= BASE_URL ?>/pages/candidate-detail.php?id=<?= $vq['id'] ?>"
                                        class="btn btn-sm btn-outline">Review</a>
                                    <a href="<?= BASE_URL ?>/pages/candidate-detail.php?id=<?= $vq['id'] ?>&approve=1"
                                        class="btn btn-sm btn-primary"><i class="bi bi-check2-all"></i> Verify & Approve</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2">
    <!-- Department Jobs -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-list-check" style="color:var(--primary);"></i> Requirements Overview
            </h3>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Requirement</th>
                        <th>Client</th>
                        <th>Pipeline</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($all_dept_jobs)): ?>
                        <tr>
                            <td colspan="4" style="text-align:center;padding:20px;color:var(--text-muted);">No active
                                requirements in your department.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($all_dept_jobs as $j): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;font-size:13px;"><?= sanitize($j['title']) ?></div>
                                <div style="font-size:11px;color:var(--text-muted);">
                                    <?= get_priority_badge($j['priority']) ?>
                                </div>
                            </td>
                            <td style="font-size:12px;"><?= sanitize($j['company_name']) ?></td>
                            <td>
                                <div style="font-size:13px;font-weight:700;color:var(--primary);">
                                    <?= $j['candidate_count'] ?>
                                </div>
                                <div style="font-size:10px;color:var(--text-muted);">candidates</div>
                            </td>
                            <td><?= get_status_badge($j['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recruiter Performance -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-people-fill" style="color:var(--purple);"></i> Team Performance</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($dept_recruiters_list)): ?>
                <div style="padding:20px;text-align:center;color:var(--text-muted);">No recruiters assigned to your
                    department.</div>
            <?php endif; ?>
            <?php foreach ($dept_recruiters_list as $r): ?>
                <div
                    style="padding:14px 16px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;gap:12px;">
                    <div class="avatar avatar-md" style="background:linear-gradient(135deg,var(--primary),var(--teal));">
                        <?= strtoupper(substr($r['name'], 0, 1)) ?>
                    </div>
                    <div style="flex:1;">
                        <div style="font-weight:600;font-size:13.5px;"><?= sanitize($r['name']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted);"><?= sanitize($r['email']) ?></div>
                    </div>
                    <div style="text-align:right;display:flex;gap:15px;">
                        <div style="text-align:center;">
                            <div style="font-size:15px;font-weight:800;color:var(--primary);"><?= $r['job_count'] ?></div>
                            <div style="font-size:10px;color:var(--text-muted);">Jobs</div>
                        </div>
                        <div style="text-align:center;">
                            <div style="font-size:15px;font-weight:800;color:var(--success);"><?= $r['cand_count'] ?></div>
                            <div style="font-size:10px;color:var(--text-muted);">Active</div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>