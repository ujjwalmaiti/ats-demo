<?php
/**
 * Team Lead Dashboard
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['teamlead', 'admin']);

$GLOBALS['page_title'] = 'Team Lead Dashboard';
$GLOBALS['breadcrumb'] = 'Team Lead » Dashboard';

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();
$dept_id = (int) ($_SESSION['dept_id'] ?? 0);

// Stats (Only Open Jobs)
$stmt = $db->prepare("
    SELECT COUNT(DISTINCT ja.job_id) 
    FROM job_assignments ja 
    JOIN jobs j ON j.id = ja.job_id
    WHERE ja.teamlead_id=? AND ja.status='active' AND j.status='open'
");
$stmt->execute([$uid]);
$my_jobs = $stmt->fetchColumn();

$stmt = $db->prepare("
    SELECT COUNT(DISTINCT ja.recruiter_id) 
    FROM job_assignments ja 
    JOIN jobs j ON j.id = ja.job_id
    WHERE ja.teamlead_id=? AND ja.status='active' AND j.status='open'
");
$stmt->execute([$uid]);
$my_recruiters = $stmt->fetchColumn();

$stmt = $db->prepare("
    SELECT COUNT(DISTINCT c.id) 
    FROM candidates c 
    JOIN job_assignments ja ON ja.job_id=c.job_id AND ja.recruiter_id=c.recruiter_id 
    JOIN jobs j ON j.id = c.job_id
    WHERE ja.teamlead_id=? AND c.overall_status='active' AND j.status='open'
");
$stmt->execute([$uid]);
$total_candidates = $stmt->fetchColumn();

$stmt = $db->prepare("
    SELECT COUNT(DISTINCT c.id) 
    FROM candidates c 
    JOIN job_assignments ja ON ja.job_id=c.job_id AND ja.recruiter_id=c.recruiter_id 
    JOIN jobs j ON j.id = c.job_id
    WHERE ja.teamlead_id=? AND c.overall_status='joined' AND j.status='open'
");
$stmt->execute([$uid]);
$joined = $stmt->fetchColumn();

// Jobs assigned to this TL
$jobs_stmt = $db->prepare("
    SELECT j.*, cl.company_name,
        ja.recruiter_id,
        u.name as recruiter_name,
        COUNT(DISTINCT can.id) as candidate_count,
        SUM(can.overall_status='joined') as joined_count
    FROM job_assignments ja
    JOIN jobs j ON j.id=ja.job_id
    JOIN clients cl ON cl.id=j.client_id
    LEFT JOIN users u ON u.id=ja.recruiter_id
    LEFT JOIN candidates can ON can.job_id=j.id AND can.recruiter_id=ja.recruiter_id
    WHERE ja.teamlead_id=? AND ja.status='active'
    GROUP BY j.id, ja.recruiter_id
    ORDER BY j.priority DESC
");
$jobs_stmt->execute([$uid]);
$tl_jobs = $jobs_stmt->fetchAll();

// My recruiters with their activity
$rec_stmt = $db->prepare("
    SELECT u.*, COUNT(DISTINCT ja.job_id) as job_count, COUNT(DISTINCT can.id) as cand_count
    FROM users u
    JOIN job_assignments ja ON ja.recruiter_id=u.id AND ja.teamlead_id=? AND ja.status='active'
    LEFT JOIN candidates can ON can.recruiter_id=u.id AND can.overall_status='active'
    WHERE u.role='recruiter' AND u.is_active=1
    GROUP BY u.id
");
$rec_stmt->execute([$uid]);
$my_recruiters_list = $rec_stmt->fetchAll();

// 1. Unassigned Requirements in this department (or shared with it)
$unassigned_query = "
    SELECT j.*, cl.company_name
    FROM jobs j
    JOIN clients cl ON cl.id=j.client_id
    WHERE j.status='open'
    AND NOT EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id=j.id AND ja.status='active')
";

if ($role !== 'admin') {
    $unassigned_query .= " AND (j.department_id=? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id=j.id AND jc.department_id=?))";
}

$unassigned_query .= " ORDER BY j.priority DESC, j.created_at DESC LIMIT 5";

$unassigned_stmt = $db->prepare($unassigned_query);
if ($role !== 'admin') {
    $unassigned_stmt->execute([$dept_id, $dept_id]);
} else {
    $unassigned_stmt->execute();
}
$unassigned_jobs = $unassigned_stmt->fetchAll();

// Pending TL Review (candidates in stage 8 - Internal Review, submitted by recruiters)
$pending_review_stmt = $db->prepare("
    SELECT c.*, j.title as job_title, u.name as recruiter_name, ps.name as stage_name, ps.color as stage_color
    FROM candidates c
    JOIN jobs j ON j.id = c.job_id
    JOIN users u ON u.id = c.recruiter_id
    JOIN pipeline_stages ps ON ps.id = c.current_stage_id
    WHERE c.current_stage_id = 8
    AND c.overall_status = 'active'
    AND EXISTS (
        SELECT 1 FROM job_assignments ja
        WHERE ja.job_id = c.job_id AND ja.recruiter_id = c.recruiter_id
        AND ja.teamlead_id = ? AND ja.status = 'active'
    )
    ORDER BY c.updated_at DESC
    LIMIT 10
");
$pending_review_stmt->execute([$uid]);
$pending_review = $pending_review_stmt->fetchAll();

// 2. Recent Candidate Submissions by my team
$recent_stmt = $db->prepare("
    SELECT c.*, j.title as job_title, u.name as recruiter_name, ps.name as stage_name, ps.color as stage_color
    FROM candidates c
    JOIN jobs j ON j.id=c.job_id
    JOIN users u ON u.id=c.recruiter_id
    JOIN pipeline_stages ps ON ps.id=c.current_stage_id
    WHERE EXISTS (
        SELECT 1 FROM job_assignments ja 
        WHERE ja.job_id=c.job_id 
        AND ja.recruiter_id=c.recruiter_id 
        AND ja.teamlead_id=? 
        AND ja.status='active'
    )
    ORDER BY c.created_at DESC
    LIMIT 6
");
$recent_stmt->execute([$uid]);
$recent_submissions = $recent_stmt->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Team Overview 👥</div>
        <div class="page-header-sub">Recruitment progress, interview status & hiring updates auto-refresh. No manual communication needed.</div>
    </div>
    <a href="<?= BASE_URL ?>/pages/candidates.php" class="btn btn-primary"><i class="bi bi-people"></i> All
        Candidates</a>
</div>

<div class="dashboard-stats"
    style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:20px; margin-bottom:24px;">
    <div class="stat-card" style="--stat-color:#4f46e5;--stat-light:#e0e7ff;">
        <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
        <div class="stat-info">
            <div class="stat-value" id="stat-jobs">
                <?= $my_jobs ?>
            </div>
            <div class="stat-label">Jobs Assigned</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#8b5cf6;--stat-light:#ede9fe;">
        <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
        <div class="stat-info">
            <div class="stat-value" id="stat-recruiters">
                <?= $my_recruiters ?>
            </div>
            <div class="stat-label">My Recruiters</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#f59e0b;--stat-light:#fef3c7;">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value" id="stat-candidates">
                <?= $total_candidates ?>
            </div>
            <div class="stat-label">Active Candidates</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#10b981;--stat-light:#d1fae5;">
        <div class="stat-icon"><i class="fas fa-check-double"></i></div>
        <div class="stat-info">
            <div class="stat-value" id="stat-joined">
                <?= $joined ?>
            </div>
            <div class="stat-label">Successfully Joined</div>
        </div>
    </div>
</div>

<!-- Candidates Pending TL Review (Review submitted candidates) -->
<?php if (!empty($pending_review)): ?>
<div class="card" style="margin-bottom:24px; border-left:4px solid var(--primary);">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h3 class="card-title"><i class="bi bi-clipboard-check-fill" style="color:var(--primary);"></i> Candidates Pending Your Review</h3>
        <a href="<?= BASE_URL ?>/pages/candidates.php?stage=8" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="card-body" style="padding:0;">
        <div style="max-height:220px;overflow-y:auto;">
            <?php foreach ($pending_review as $pr): ?>
                <div style="padding:12px 16px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;justify-content:space-between;gap:12px;">
                    <div style="display:flex;align-items:center;gap:12px;flex:1;">
                        <div class="avatar avatar-sm" style="background:var(--primary-light);color:var(--primary);">
                            <?= strtoupper(substr($pr['full_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <div style="font-weight:600;font-size:12.5px;"><?= sanitize($pr['full_name']) ?></div>
                            <div style="font-size:10.5px;color:var(--text-muted);">
                                By <?= sanitize($pr['recruiter_name']) ?> · <?= sanitize($pr['job_title']) ?>
                            </div>
                        </div>
                    </div>
                    <a href="<?= BASE_URL ?>/pages/candidate-detail.php?id=<?= $pr['id'] ?>" class="btn btn-sm btn-primary">
                        <i class="bi bi-arrow-right-short"></i> Review
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="grid-2" style="margin-bottom:24px;">
    <!-- Unassigned Requirements (Receive job requirements through ATS) -->
    <div class="card" style="border-left:4px solid var(--warning);">
        <div class="card-header">
            <div>
                <h3 class="card-title"><i class="bi bi-bell-fill" style="color:var(--warning);"></i> New Job Requirements</h3>
                <div style="font-size:11px;color:var(--text-muted);">Receive → Analyze → Allocate recruiters</div>
            </div>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($unassigned_jobs)): ?>
                <div style="padding:24px;text-align:center;color:var(--text-muted);">
                    <i class="bi bi-check-circle" style="font-size:24px;display:block;margin-bottom:8px;"></i>
                    All departmental jobs are assigned!
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Requirement</th>
                            <th>Priority</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($unassigned_jobs as $uj): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600;font-size:13px;"><?= sanitize($uj['title']) ?></div>
                                    <div style="font-size:11px;color:var(--text-muted);"><?= sanitize($uj['company_name']) ?>
                                    </div>
                                </td>
                                <td><?= get_priority_badge($uj['priority']) ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/pages/jobs.php?assign=<?= (int)$uj['id'] ?>"
                                        class="btn btn-sm btn-primary"><i class="bi bi-person-check"></i> Assign</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Team Activity / Candidate Progress -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-activity" style="color:var(--primary);"></i> Candidate Progress</h3>
            <small style="color:var(--text-muted);font-size:11px;">Auto-updated</small>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($recent_submissions)): ?>
                <div style="padding:24px;text-align:center;color:var(--text-muted);">No recent candidate activity.</div>
            <?php else: ?>
                <div style="max-height:300px;overflow-y:auto;">
                    <?php foreach ($recent_submissions as $rs): ?>
                        <div
                            style="padding:12px 16px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;gap:12px;">
                            <div class="avatar avatar-sm" style="background:var(--primary-light);color:var(--primary);">
                                <?= strtoupper(substr($rs['full_name'], 0, 1)) ?>
                            </div>
                            <div style="flex:1;">
                                <div style="font-weight:600;font-size:12.5px;"><?= sanitize($rs['full_name']) ?></div>
                                <div style="font-size:10.5px;color:var(--text-muted);">
                                    By <?= sanitize($rs['recruiter_name']) ?> for <?= sanitize($rs['job_title']) ?>
                                </div>
                            </div>
                            <span class="badge"
                                style="background:<?= $rs['stage_color'] ?>20;color:<?= $rs['stage_color'] ?>;border:1px solid <?= $rs['stage_color'] ?>40;">
                                <?= $rs['stage_name'] ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Interview Status & Hiring Updates (automatic ATS updates) -->
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-calendar-check" style="color:var(--info);"></i> Interview Status</h3>
            <small style="color:var(--text-muted);font-size:11px;">Upcoming</small>
        </div>
        <div class="card-body" style="padding:0;" id="tlInterviewStatus">
            <?php
            $upcoming_int = $db->prepare("
                SELECT i.id, i.interview_date, i.type, c.full_name, j.title as job_title
                FROM interviews i
                JOIN candidates c ON c.id = i.candidate_id
                JOIN jobs j ON j.id = i.job_id
                WHERE i.status = 'scheduled' AND i.interview_date >= NOW()
                AND EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id = i.job_id AND ja.teamlead_id = ? AND ja.status = 'active')
                ORDER BY i.interview_date ASC LIMIT 5
            ");
            $upcoming_int->execute([$uid]);
            $upcoming_interviews = $upcoming_int->fetchAll();
            ?>
            <?php if (empty($upcoming_interviews)): ?>
                <div style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px;">No upcoming interviews.</div>
            <?php else: ?>
                <div style="max-height:200px;overflow-y:auto;">
                    <?php foreach ($upcoming_interviews as $ui): ?>
                        <div style="padding:10px 16px;border-bottom:1px solid var(--border-color);">
                            <div style="font-weight:600;font-size:12.5px;"><?= sanitize($ui['full_name']) ?></div>
                            <div style="font-size:11px;color:var(--text-muted);"><?= sanitize($ui['job_title']) ?> · <?= sanitize($ui['type']) ?></div>
                            <div style="font-size:11px;color:var(--primary);margin-top:2px;"><?= date('M d, h:i A', strtotime($ui['interview_date'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-trophy" style="color:var(--success);"></i> Hiring Updates</h3>
            <small style="color:var(--text-muted);font-size:11px;">Recent joins & offers</small>
        </div>
        <div class="card-body" style="padding:0;" id="tlHiringUpdates">
            <?php
            $hiring_stmt = $db->prepare("
                SELECT c.id, c.full_name, j.title as job_title, c.overall_status, c.updated_at
                FROM candidates c
                JOIN jobs j ON j.id = c.job_id
                JOIN pipeline_stages ps ON ps.id = c.current_stage_id
                WHERE EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id = c.job_id AND ja.recruiter_id = c.recruiter_id AND ja.teamlead_id = ? AND ja.status = 'active')
                AND (c.overall_status = 'joined' OR ps.name IN ('Offer', 'Client Review'))
                ORDER BY c.updated_at DESC LIMIT 5
            ");
            $hiring_stmt->execute([$uid]);
            $hiring_updates = $hiring_stmt->fetchAll();
            ?>
            <?php if (empty($hiring_updates)): ?>
                <div style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px;">No recent hiring updates.</div>
            <?php else: ?>
                <div style="max-height:200px;overflow-y:auto;">
                    <?php foreach ($hiring_updates as $hu): ?>
                        <div style="padding:10px 16px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
                            <div>
                                <div style="font-weight:600;font-size:12.5px;"><?= sanitize($hu['full_name']) ?></div>
                                <div style="font-size:11px;color:var(--text-muted);"><?= sanitize($hu['job_title']) ?></div>
                            </div>
                            <span class="badge bg-<?= $hu['overall_status'] === 'joined' ? 'success' : 'info' ?>"><?= ucfirst($hu['overall_status']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Jobs -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-briefcase" style="color:var(--primary);"></i> Jobs & Assignments</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Job</th>
                        <th>Client</th>
                        <th>Recruiter</th>
                        <th>Candidates</th>
                        <th>Priority</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tl_jobs as $j): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL ?>/pages/candidates.php?job_id=<?= (int)$j['id'] ?>" style="font-weight:600;font-size:13px;color:inherit;text-decoration:none;">
                                    <?= sanitize($j['title']) ?>
                                </a>
                            </td>
                            <td style="font-size:12px;">
                                <?= sanitize($j['company_name']) ?>
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:6px;font-size:12.5px;">
                                    <div class="avatar avatar-sm"
                                        style="background:linear-gradient(135deg,var(--teal),var(--primary));">
                                        <?= strtoupper(substr($j['recruiter_name'] ?? '?', 0, 1)) ?>
                                    </div>
                                    <?= sanitize($j['recruiter_name'] ?? 'Unassigned') ?>
                                </div>
                            </td>
                            <td>
                                <a href="<?= BASE_URL ?>/pages/candidates.php?job_id=<?= (int)$j['id'] ?>" class="badge bg-info" style="text-decoration:none;">
                                    <?= $j['candidate_count'] ?> candidates
                                </a>
                            </td>
                            <td>
                                <?= get_priority_badge($j['priority']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recruiters -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-person-badge" style="color:var(--purple);"></i> My Recruiters</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <?php foreach ($my_recruiters_list as $r): ?>
                <div
                    style="padding:14px 16px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;gap:12px;">
                    <div class="avatar avatar-md" style="background:linear-gradient(135deg,var(--primary),var(--teal));">
                        <?= strtoupper(substr($r['name'], 0, 1)) ?>
                    </div>
                    <div style="flex:1;">
                        <div style="font-weight:600;font-size:13.5px;">
                            <?= sanitize($r['name']) ?>
                        </div>
                        <div style="font-size:12px;color:var(--text-muted);">
                            <?= sanitize($r['email']) ?>
                        </div>
                    </div>
                    <div style="text-align:right;display:flex;gap:8px;">
                        <div style="text-align:center;">
                            <div style="font-size:15px;font-weight:800;color:var(--primary);">
                                <?= $r['job_count'] ?>
                            </div>
                            <div style="font-size:10px;color:var(--text-muted);">Jobs</div>
                        </div>
                        <div style="text-align:center;">
                            <div style="font-size:15px;font-weight:800;color:var(--success);">
                                <?= $r['cand_count'] ?>
                            </div>
                            <div style="font-size:10px;color:var(--text-muted);">Active</div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
    async function refreshTLStats() {
        try {
            const res = await fetch('<?= BASE_URL ?>/modules/dashboard_stats.php').then(r => r.json());
            if (res.success && res.data) {
                const d = res.data;
                if (document.getElementById('stat-jobs')) document.getElementById('stat-jobs').textContent = d.assigned_jobs ?? 0;
                if (document.getElementById('stat-candidates')) document.getElementById('stat-candidates').textContent = d.active_candidates ?? 0;
                if (d.joined !== undefined && document.getElementById('stat-joined')) document.getElementById('stat-joined').textContent = d.joined;

                // Interview Status - real-time update
                if (d.interview_status && d.interview_status.length > 0 && document.getElementById('tlInterviewStatus')) {
                    document.getElementById('tlInterviewStatus').innerHTML = d.interview_status.map(iv => `
                        <div style="padding:10px 16px;border-bottom:1px solid var(--border-color);">
                            <div style="font-weight:600;font-size:12.5px;">${iv.full_name}</div>
                            <div style="font-size:11px;color:var(--text-muted);">${iv.job_title} · ${iv.type}</div>
                            <div style="font-size:11px;color:var(--primary);margin-top:2px;">${new Date(iv.interview_date).toLocaleString('en-IN', {month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'})}</div>
                        </div>
                    `).join('');
                }
                // Hiring Updates - real-time update
                if (d.hiring_updates && d.hiring_updates.length > 0 && document.getElementById('tlHiringUpdates')) {
                    document.getElementById('tlHiringUpdates').innerHTML = d.hiring_updates.map(hu => `
                        <div style="padding:10px 16px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
                            <div><div style="font-weight:600;font-size:12.5px;">${hu.full_name}</div>
                            <div style="font-size:11px;color:var(--text-muted);">${hu.job_title}</div></div>
                            <span class="badge bg-${hu.overall_status === 'joined' ? 'success' : 'info'}">${hu.overall_status}</span>
                        </div>
                    `).join('');
                } else if (d.hiring_updates && d.hiring_updates.length === 0 && document.getElementById('tlHiringUpdates')) {
                    document.getElementById('tlHiringUpdates').innerHTML = '<div style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px;">No recent hiring updates.</div>';
                }
            }
        } catch (e) { }
    }
    refreshTLStats();
    setInterval(refreshTLStats, 15000);
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>