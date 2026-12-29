<?php
/**
 * Unified Recruitment Pipeline
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$role = get_session_role();
$uid = get_session_user_id();
$dept_id = $_SESSION['dept_id'] ?? 0;

$GLOBALS['page_title'] = 'Recruitment Pipeline';
$GLOBALS['breadcrumb'] = 'Recruitment » Pipeline';

$db = Database::get();

// 1. Build Query based on Role
$where = ["c.overall_status = 'active'"];
$params = [];

if ($role === 'admin') {
    // Sees everything
} elseif ($role === 'bde') {
    // Sees candidates for jobs belong to their clients
    $where[] = "EXISTS (SELECT 1 FROM clients cl WHERE cl.id = j.client_id AND cl.bde_id = ?)";
    $params[] = $uid;
} elseif (in_array($role, ['department', 'seniortl'])) {
    // Sees all in department
    $where[] = "j.department_id = ?";
    $params[] = $dept_id;
} elseif ($role === 'teamlead') {
    // Sees jobs where assigned as TL
    $where[] = "EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id = j.id AND ja.teamlead_id = ? AND ja.status = 'active')";
    $params[] = $uid;
} elseif ($role === 'recruiter') {
    // Sees candidates assigned to them
    $where[] = "c.recruiter_id = ?";
    $params[] = $uid;
} else {
    // Other roles (Candidate, etc.) - restrict access
    die("Access Denied");
}

$whereClause = implode(" AND ", $where);

// Candidates grouped by stage
$stages_stmt = $db->query("SELECT * FROM pipeline_stages ORDER BY sort_order");
$stages = $stages_stmt->fetchAll();

// All active candidates with stages filtered by role
$query = "
    SELECT c.*, ps.name as stage_name, ps.color as stage_color, j.title as job_title, j.id as job_id, cl.company_name
    FROM candidates c
    JOIN pipeline_stages ps ON ps.id = c.current_stage_id
    JOIN jobs j ON j.id = c.job_id
    JOIN clients cl ON cl.id = j.client_id
    WHERE $whereClause
    ORDER BY c.updated_at DESC
";
$cands_stmt = $db->prepare($query);
$cands_stmt->execute($params);
$allCandsRaw = $cands_stmt->fetchAll();

// Group by stage
$candsByStage = [];
foreach ($allCandsRaw as $cand) {
    $candsByStage[$cand['current_stage_id']][] = $cand;
}

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Unified Pipeline View 🎯</div>
        <div class="page-header-sub">
            <?php if ($role === 'admin'): ?> Showing all candidates across the organization.
            <?php elseif ($role === 'seniortl' || $role === 'department'): ?> Showing candidates for your department.
            <?php else: ?> Showing candidates in your current scope.
            <?php endif; ?>
        </div>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= BASE_URL ?>/pages/candidates.php" class="btn btn-outline"><i class="bi bi-list-ul"></i> View
            List</a>
        <?php if ($role === 'admin' || $role === 'recruiter'): ?>
            <a href="<?= BASE_URL ?>/pages/candidates.php?add=1" class="btn btn-primary"><i class="bi bi-person-plus"></i>
                Add Candidate</a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="pipeline-grid" style="align-items: flex-start;">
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

                    <div class="pipeline-cards-container" style="min-height: 100px;" ondragover="handleDragOver(event)"
                        ondragleave="handleDragLeave(event)" ondrop="handleDrop(event, <?= $stage['id'] ?>)">
                        <?php if (!empty($candsByStage[$stage['id']])): ?>
                            <?php foreach ($candsByStage[$stage['id']] as $cand): ?>
                                <div class="candidate-card" draggable="true"
                                    ondragstart="handleDragStart(event, <?= $cand['id'] ?>)"
                                    onclick="window.location='<?= BASE_URL ?>/pages/candidate-detail.php?id=<?= $cand['id'] ?>';">
                                    <div class="c-name">
                                        <?= sanitize($cand['full_name']) ?>
                                    </div>
                                    <div class="c-job">
                                        <?= sanitize($cand['job_title']) ?>
                                    </div>
                                    <div style="font-size:10px; color:var(--text-muted); margin-bottom:4px;">
                                        <i class="bi bi-building"></i>
                                        <?= sanitize($cand['company_name']) ?>
                                    </div>
                                    <div
                                        style="display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:10px;color:var(--text-muted);">
                                        <span><i class="bi bi-clock"></i>
                                            <?= time_ago($cand['updated_at']) ?>
                                        </span>
                                        <?php if ($role === 'admin'): ?>
                                            <span style="font-weight:600; color:var(--primary);">
                                                <?= sanitize($cand['location']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align:center;padding:30px;color:var(--text-muted);font-size:12px;opacity:0.6;">
                                <i class="bi bi-inbox" style="font-size:18px; display:block; margin-bottom:5px;"></i>
                                No Candidates
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
    .pipeline-cards-container {
        padding: 10px 5px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .candidate-card {
        background: var(--bg);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 12px;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
    }

    .candidate-card:hover {
        transform: translateY(-3px);
        border-color: var(--primary);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    .c-name {
        font-weight: 700;
        font-size: 13.5px;
        color: var(--dark);
        margin-bottom: 4px;
    }

    .c-job {
        font-size: 11.5px;
        color: var(--primary);
        margin-bottom: 6px;
        font-weight: 600;
    }

    .pipeline-cards-container.drag-over {
        border: 2px dashed var(--primary);
        background: var(--primary-light);
        border-radius: 8px;
        transition: all 0.2s ease;
    }
</style>

<script>
    let draggedCandidateId = null;

    function handleDragStart(e, candidateId) {
        draggedCandidateId = candidateId;
        e.dataTransfer.setData('text/plain', candidateId);
        e.currentTarget.style.opacity = '0.4';
    }

    document.addEventListener('dragend', function (e) {
        if (e.target.classList.contains('candidate-card')) {
            e.target.style.opacity = '1';
        }
    });

    function handleDragOver(e) {
        e.preventDefault();
        e.currentTarget.classList.add('drag-over');
    }

    function handleDragLeave(e) {
        e.currentTarget.classList.remove('drag-over');
    }

    async function handleDrop(e, stageId) {
        e.preventDefault();
        const container = e.currentTarget;
        container.classList.remove('drag-over');

        if (!draggedCandidateId) return;

        const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', {
            action: 'update_stage',
            candidate_id: draggedCandidateId,
            stage_id: stageId,
            comment: 'System: Moved via drag-and-drop'
        });

        if (res.success) {
            showToast('Candidate moved successfully!', 'success');
            // Smooth reload to update all columns and counts
            setTimeout(() => window.location.reload(), 500);
        } else {
            showToast(res.message || 'Failed to move candidate.', 'danger');
        }
        draggedCandidateId = null;
    }
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>