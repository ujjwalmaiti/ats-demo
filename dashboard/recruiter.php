<?php
/**
 * Recruiter Dashboard
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['recruiter', 'teamlead', 'admin']);

$GLOBALS['page_title'] = 'Recruiter Dashboard';
$GLOBALS['breadcrumb'] = 'Recruiter » My Pipeline';

$db = Database::get();
$uid = get_session_user_id();

// Stats
$stmt = $db->prepare("SELECT COUNT(*) FROM candidates WHERE recruiter_id=? AND overall_status='active'");
$stmt->execute([$uid]);
$active = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM candidates WHERE recruiter_id=? AND overall_status='joined'");
$stmt->execute([$uid]);
$joined = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM candidates WHERE recruiter_id=? AND overall_status='rejected'");
$stmt->execute([$uid]);
$rejected = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(DISTINCT job_id) FROM candidates WHERE recruiter_id=?");
$stmt->execute([$uid]);
$jobs_working = $stmt->fetchColumn();

// Candidates grouped by stage
$stages_stmt = $db->query("SELECT * FROM pipeline_stages ORDER BY sort_order");
$stages = $stages_stmt->fetchAll();

// All my active candidates with stages
$cands_stmt = $db->prepare("
    SELECT c.*, ps.name as stage_name, ps.color as stage_color, j.title as job_title, j.id as job_id
    FROM candidates c
    JOIN pipeline_stages ps ON ps.id=c.current_stage_id
    JOIN jobs j ON j.id=c.job_id
    WHERE c.recruiter_id=? AND c.overall_status='active'
    ORDER BY c.updated_at DESC
");
$cands_stmt->execute([$uid]);
$myCandsRaw = $cands_stmt->fetchAll();

// Group by stage
$candsByStage = [];
foreach ($myCandsRaw as $cand) {
    $candsByStage[$cand['current_stage_id']][] = $cand;
}

// My assigned jobs
$my_jobs = $db->prepare("
    SELECT j.*, cl.company_name, COUNT(cn.id) as candidate_count
    FROM job_assignments ja
    JOIN jobs j ON j.id=ja.job_id
    JOIN clients cl ON cl.id=j.client_id
    LEFT JOIN candidates cn ON cn.job_id=j.id AND cn.recruiter_id=ja.recruiter_id
    WHERE ja.recruiter_id=? AND ja.status='active'
    GROUP BY j.id ORDER BY j.priority DESC
");
$my_jobs->execute([$uid]);
$my_jobs = $my_jobs->fetchAll();

// Upcoming Interviews
$interviews = $db->prepare("
    SELECT cp.interview_date, cp.comment, c.full_name, c.id as candidate_id, j.title as job_title
    FROM candidate_pipeline cp
    JOIN candidates c ON c.id=cp.candidate_id
    JOIN jobs j ON j.id=c.job_id
    WHERE c.recruiter_id=? AND cp.interview_date >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    AND cp.status='scheduled'
    ORDER BY cp.interview_date ASC LIMIT 5
");
$interviews->execute([$uid]);
$upcoming_interviews = $interviews->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">My Recruitment Pipeline 🚀</div>
        <div class="page-header-sub">Manage your candidates through the recruitment stages.</div>
    </div>
    <a href="<?= BASE_URL ?>/pages/candidates.php?add=1" class="btn btn-primary"><i class="bi bi-person-plus"></i> Add
        Candidate</a>
</div>

<!-- Stats -->
<div class="grid-4" style="margin-bottom:24px;">
    <div class="stat-card" style="--stat-color:#0ea5e9;--stat-light:#e0f2fe;">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $active ?>
            </div>
            <div class="stat-label">Active Candidates</div>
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
    <div class="stat-card" style="--stat-color:#ef4444;--stat-light:#fee2e2;">
        <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $rejected ?>
            </div>
            <div class="stat-label">Rejected</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#f59e0b;--stat-light:#fef3c7;">
        <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $jobs_working ?>
            </div>
            <div class="stat-label">Jobs Working On</div>
        </div>
    </div>
</div>

<!-- Upcoming Interviews -->
<?php if (!empty($upcoming_interviews)): ?>
    <div class="card" style="margin-bottom:24px; border-left: 4px solid var(--warning);">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-calendar-event" style="color:var(--warning);"></i> Upcoming Interviews
            </h3>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Candidate</th>
                        <th>Job Role</th>
                        <th>Date & Time</th>
                        <th>Notes</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($upcoming_interviews as $iv): ?>
                        <tr>
                            <td><strong><?= sanitize($iv['full_name']) ?></strong></td>
                            <td><?= sanitize($iv['job_title']) ?></td>
                            <td><span class="text-primary"><i class="bi bi-clock"></i>
                                    <?= format_date($iv['interview_date'], 'd M, h:i A') ?></span></td>
                            <td style="font-size:12px; color:var(--text-muted);"><?= sanitize($iv['comment']) ?: '—' ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/pages/candidate-detail.php?id=<?= $iv['candidate_id'] ?>"
                                    class="btn btn-sm btn-outline">View Profile</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Kanban Pipeline (active stages only: 1-5) -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-kanban" style="color:var(--primary);"></i> Active Pipeline</h3>
        <a href="<?= BASE_URL ?>/pages/pipeline.php" class="btn btn-sm btn-outline">Full Pipeline</a>
    </div>
    <div class="card-body">
        <div class="pipeline-grid">
            <?php foreach ($stages as $stage): ?>
                <?php if ($stage['is_final'])
                    continue; ?>
                <div class="pipeline-column">
                    <div class="pipeline-col-header">
                        <span class="pipeline-col-title">
                            <?= sanitize($stage['name']) ?>
                        </span>
                        <span class="badge" style="background:<?= $stage['color'] ?>;color:#fff;">
                            <?= count($candsByStage[$stage['id']] ?? []) ?>
                        </span>
                    </div>
                    <?php if (!empty($candsByStage[$stage['id']])): ?>
                        <?php foreach ($candsByStage[$stage['id']] as $cand): ?>
                            <div class="candidate-card"
                                onclick="window.location='<?= BASE_URL ?>/pages/candidate-detail.php?id=<?= $cand['id'] ?>';">
                                <div class="c-name">
                                    <?= sanitize($cand['full_name']) ?>
                                </div>
                                <div class="c-job">
                                    <?= sanitize($cand['job_title']) ?>
                                </div>
                                <div
                                    style="margin-top:6px;display:flex;align-items:center;gap:6px;font-size:11px;color:var(--text-muted);">
                                    <i class="bi bi-clock"></i>
                                    <?= time_ago($cand['updated_at']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align:center;padding:20px;color:var(--text-muted);font-size:12px;">Empty</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- My Jobs -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-briefcase" style="color:var(--warning);"></i> My Assigned Jobs</h3>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($my_jobs)): ?>
            <div class="empty-state">
                <div class="empty-icon">💼</div>
                <h4>No jobs assigned yet</h4>
                <p style="font-size:12px;">Contact your Team Lead to get assignments.</p>
            </div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Client</th>
                        <th>Type</th>
                        <th>Deadline</th>
                        <th>My Candidates</th>
                        <th>Priority</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($my_jobs as $j): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;">
                                    <?= sanitize($j['title']) ?>
                                </div>
                                <div style="font-size:11.5px;color:var(--text-muted);">
                                    <?= sanitize($j['location']) ?>
                                </div>
                            </td>
                            <td style="font-size:12.5px;">
                                <?= sanitize($j['company_name']) ?>
                            </td>
                            <td><span style="font-size:11.5px;text-transform:capitalize;">
                                    <?= sanitize($j['job_type']) ?>
                                </span></td>
                            <td style="font-size:12px;">
                                <?= $j['deadline'] ? format_date($j['deadline']) : 'N/A' ?>
                            </td>
                            <td><span class="badge bg-info">
                                    <?= $j['candidate_count'] ?>
                                </span></td>
                            <td>
                                <?= get_priority_badge($j['priority']) ?>
                            </td>
                            <td>
                                <a href="<?= BASE_URL ?>/pages/candidates.php?job_id=<?= $j['id'] ?>"
                                    class="btn btn-sm btn-outline">
                                    <i class="bi bi-people"></i> Candidates
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>