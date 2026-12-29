<?php
/**
 * Rejected Candidates Management Page
 * Comprehensive solution for managing and tracking rejected candidates
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$GLOBALS['page_title'] = 'Rejected Candidates';
$GLOBALS['breadcrumb'] = 'Recruitment » Rejected Candidates';

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();

// Filters
$filter_job = (int) ($_GET['job_id'] ?? 0);
$filter_stage = (int) ($_GET['stage'] ?? 0);
$filter_reason = $_GET['reason'] ?? '';
$search = trim($_GET['q'] ?? '');
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$page = (int) ($_GET['page'] ?? 1);
$per_page = 20;

// Build query - only rejected candidates
$where = ["c.overall_status = 'rejected'"];
$params = [];

// Role-based access
if ($role === 'bde' || $role === 'admin') {
    // Admins and BDEs can see all rejected candidates
} elseif (in_array($role, ['department', 'seniortl', 'teamlead'])) {
    $dept_id = (int) ($_SESSION['dept_id'] ?? 0);
    $where[] = 'j.department_id = ?';
    $params[] = $dept_id;
} elseif ($role === 'recruiter') {
    $where[] = 'c.recruiter_id = ?';
    $params[] = $uid;
}

if ($filter_job) {
    $where[] = 'c.job_id = ?';
    $params[] = $filter_job;
}

if ($filter_stage) {
    $where[] = 'c.current_stage_id = ?';
    $params[] = $filter_stage;
}

if ($search) {
    $where[] = '(c.full_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR c.skills LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($date_from) {
    $where[] = 'DATE(c.updated_at) >= ?';
    $params[] = $date_from;
}

if ($date_to) {
    $where[] = 'DATE(c.updated_at) <= ?';
    $params[] = $date_to;
}

$where_sql = implode(' AND ', $where);

// Get rejection reasons from pipeline history
$rejection_reasons = [];
if ($filter_reason) {
    $where[] = 'cp.comment LIKE ?';
    $params[] = "%$filter_reason%";
}

// Count total
$count_sql = "SELECT COUNT(DISTINCT c.id) FROM candidates c 
              JOIN jobs j ON j.id = c.job_id 
              JOIN clients cl ON cl.id = j.client_id
              LEFT JOIN candidate_pipeline cp ON cp.candidate_id = c.id AND cp.stage_id IN (SELECT id FROM pipeline_stages WHERE name IN ('Rejected', 'Not Interested'))
              WHERE $where_sql";
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($params);
$total_items = (int) $count_stmt->fetchColumn();

$pagination = paginate($total_items, $per_page, $page);

// Main query with rejection details
$sql = "SELECT DISTINCT c.*, 
               ps.name as stage_name, ps.color as stage_color,
               j.title as job_title, j.id as job_id,
               u.name as recruiter_name, 
               cl.company_name,
               (SELECT comment FROM candidate_pipeline 
                WHERE candidate_id = c.id 
                AND stage_id IN (SELECT id FROM pipeline_stages WHERE name IN ('Rejected', 'Not Interested'))
                ORDER BY moved_at DESC LIMIT 1) as rejection_reason,
               (SELECT moved_at FROM candidate_pipeline 
                WHERE candidate_id = c.id 
                AND stage_id IN (SELECT id FROM pipeline_stages WHERE name IN ('Rejected', 'Not Interested'))
                ORDER BY moved_at DESC LIMIT 1) as rejected_at,
               (SELECT moved_by FROM candidate_pipeline 
                WHERE candidate_id = c.id 
                AND stage_id IN (SELECT id FROM pipeline_stages WHERE name IN ('Rejected', 'Not Interested'))
                ORDER BY moved_at DESC LIMIT 1) as rejected_by_id,
               (SELECT name FROM users WHERE id = rejected_by_id) as rejected_by_name
        FROM candidates c
        JOIN pipeline_stages ps ON ps.id = c.current_stage_id
        JOIN jobs j ON j.id = c.job_id
        JOIN clients cl ON cl.id = j.client_id
        JOIN users u ON u.id = c.recruiter_id
        WHERE $where_sql
        ORDER BY c.updated_at DESC
        LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$candidates = $stmt->fetchAll();

// Get filter options
$stages = $db->query("SELECT * FROM pipeline_stages WHERE name IN ('Rejected', 'Not Interested') ORDER BY sort_order")->fetchAll();

if ($role === 'recruiter') {
    $jobs_stmt = $db->prepare("SELECT j.id, j.title FROM jobs j JOIN job_assignments ja ON ja.job_id=j.id WHERE ja.recruiter_id=? AND j.status IN ('open','closed') ORDER BY j.title");
    $jobs_stmt->execute([$uid]);
    $jobs = $jobs_stmt->fetchAll();
} elseif ($role === 'teamlead') {
    $jobs_stmt = $db->prepare("SELECT DISTINCT j.id, j.title FROM jobs j JOIN job_assignments ja ON ja.job_id=j.id WHERE ja.teamlead_id=? AND j.status IN ('open','closed') ORDER BY j.title");
    $jobs_stmt->execute([$uid]);
    $jobs = $jobs_stmt->fetchAll();
} else {
    $jobs = $db->query("SELECT id, title FROM jobs WHERE status IN ('open','closed') ORDER BY title")->fetchAll();
}

// Statistics
$stats = [
    'total_rejected' => $db->query("SELECT COUNT(*) FROM candidates WHERE overall_status='rejected'")->fetchColumn(),
    'rejected_this_month' => $db->query("SELECT COUNT(*) FROM candidates WHERE overall_status='rejected' AND MONTH(updated_at)=MONTH(NOW())")->fetchColumn(),
    'rejected_last_30_days' => $db->query("SELECT COUNT(*) FROM candidates WHERE overall_status='rejected' AND updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn(),
    'can_reactivate' => $db->query("SELECT COUNT(*) FROM candidates c JOIN jobs j ON j.id=c.job_id WHERE c.overall_status='rejected' AND j.status='open'")->fetchColumn(),
];

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Rejected Candidates Management</div>
        <div class="page-header-sub">Total: <strong><?= $total_items ?></strong> rejected candidates</div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="grid-4" style="margin-bottom: 24px;">
    <div class="stat-card" style="--stat-color:#ef4444;--stat-light:#fee2e2;">
        <div class="stat-icon"><i class="fas fa-user-times"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_rejected'] ?></div>
            <div class="stat-label">Total Rejected</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#f59e0b;--stat-light:#fef3c7;">
        <div class="stat-icon"><i class="fas fa-calendar-times"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['rejected_this_month'] ?></div>
            <div class="stat-label">This Month</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#3b82f6;--stat-light:#dbeafe;">
        <div class="stat-icon"><i class="fas fa-history"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['rejected_last_30_days'] ?></div>
            <div class="stat-label">Last 30 Days</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#10b981;--stat-light:#d1fae5;">
        <div class="stat-icon"><i class="fas fa-user-check"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['can_reactivate'] ?></div>
            <div class="stat-label">Can Reactivate</div>
        </div>
    </div>
</div>

<div class="card">
    <!-- Filters -->
    <div class="filter-bar">
        <form method="GET" style="display:contents;">
            <div class="search-input-wrap">
                <i class="bi bi-search search-icon"></i>
                <input type="text" name="q" class="form-control" placeholder="Search name, email, skills…"
                    value="<?= sanitize($search) ?>">
            </div>
            <select name="stage" class="form-control form-select" style="width:160px;">
                <option value="">All Stages</option>
                <?php foreach ($stages as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $filter_stage == $s['id'] ? 'selected' : '' ?>>
                        <?= sanitize($s['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="job_id" class="form-control form-select" style="width:200px;">
                <option value="">All Jobs</option>
                <?php foreach ($jobs as $j): ?>
                    <option value="<?= $j['id'] ?>" <?= $filter_job == $j['id'] ? 'selected' : '' ?>>
                        <?= sanitize($j['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="date_from" class="form-control" style="width:150px;" value="<?= $date_from ?>"
                placeholder="From Date">
            <input type="date" name="date_to" class="form-control" style="width:150px;" value="<?= $date_to ?>"
                placeholder="To Date">
            <button type="submit" class="btn btn-primary"><i class="bi bi-filter"></i> Filter</button>
            <a href="rejected-candidates.php" class="btn btn-outline"><i class="bi bi-x"></i> Clear</a>
        </form>
    </div>

    <!-- Table -->
    <div class="table-wrapper">
        <?php if (empty($candidates)): ?>
            <div class="empty-state">
                <div class="empty-icon">📋</div>
                <h4>No rejected candidates found</h4>
                <p>Try adjusting your filters or check back later.</p>
            </div>
        <?php else: ?>
            <table class="data-table" id="rejectedCandidatesTable">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll"></th>
                        <th>Candidate</th>
                        <th>Job</th>
                        <th>Company</th>
                        <th>Experience</th>
                        <th>Skills</th>
                        <th>Rejection Reason</th>
                        <th>Rejected By</th>
                        <th>Rejected Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($candidates as $i => $c): ?>
                        <tr>
                            <td>
                                <input type="checkbox" class="candidate-checkbox" value="<?= $c['id'] ?>">
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <div class="avatar avatar-sm" style="background:linear-gradient(135deg,#ef4444,#dc2626);">
                                        <?= strtoupper(substr($c['full_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div style="font-weight:600;"><?= sanitize($c['full_name']) ?></div>
                                        <div style="font-size:11px;color:var(--text-muted);">
                                            <?= sanitize($c['email']) ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td style="font-size:12.5px;">
                                <span class="text-truncate" style="display:block;">
                                    <?= sanitize($c['job_title']) ?>
                                </span>
                            </td>
                            <td style="font-size:12px;"><?= sanitize($c['company_name']) ?></td>
                            <td style="font-size:12.5px;"><?= $c['experience_years'] ?> yrs</td>
                            <td style="font-size:11.5px;max-width:150px;">
                                <span class="text-truncate" style="display:block;" title="<?= sanitize($c['skills']) ?>">
                                    <?= sanitize($c['skills'] ?: 'N/A') ?>
                                </span>
                            </td>
                            <td style="font-size:12px;max-width:200px;">
                                <span class="text-truncate" style="display:block;"
                                    title="<?= sanitize($c['rejection_reason'] ?: 'No reason provided') ?>">
                                    <?= sanitize($c['rejection_reason'] ?: 'No reason provided') ?>
                                </span>
                            </td>
                            <td style="font-size:11.5px;color:var(--text-muted);">
                                <?= sanitize($c['rejected_by_name'] ?: 'System') ?>
                            </td>
                            <td style="font-size:11.5px;color:var(--text-muted);">
                                <?= $c['rejected_at'] ? date('M d, Y', strtotime($c['rejected_at'])) : 'N/A' ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:4px;">
                                    <a href="candidate-detail.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-primary"
                                        title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if (in_array($role, ['admin', 'recruiter', 'teamlead', 'bde'])): ?>
                                        <button class="btn btn-sm btn-success"
                                            onclick="reactivateCandidate(<?= $c['id'] ?>, '<?= addslashes($c['full_name']) ?>')"
                                            title="Reactivate">
                                            <i class="bi bi-arrow-clockwise"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Bulk Actions -->
            <div
                style="padding: 16px; background: var(--bg); border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <span style="font-size: 13px; color: var(--text-muted);">
                        <span id="selectedCount">0</span> selected
                    </span>
                </div>
                <div style="display: flex; gap: 8px;">
                    <?php if (in_array($role, ['admin', 'recruiter', 'teamlead', 'bde'])): ?>
                        <button class="btn btn-sm btn-success" onclick="bulkReactivate()" id="bulkReactivateBtn" disabled>
                            <i class="bi bi-arrow-clockwise"></i> Reactivate Selected
                        </button>
                    <?php endif; ?>
                    <button class="btn btn-sm btn-outline" onclick="exportRejected()">
                        <i class="bi bi-download"></i> Export
                    </button>
                </div>
            </div>

            <!-- Pagination -->
            <?= render_pagination($pagination['total_pages'], $pagination['page'], $_GET) ?>
        <?php endif; ?>
    </div>
</div>

<!-- Reactivate Candidate Modal -->
<div class="modal-overlay" id="reactivateModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-arrow-clockwise" style="color:var(--success);"></i> Reactivate
                Candidate</h3>
            <button class="btn-close" onclick="closeModal('reactivateModal')">✕</button>
        </div>
        <form id="reactivateForm">
            <input type="hidden" name="action" value="reactivate">
            <input type="hidden" name="candidate_id" id="reactivateCandidateId">
            <div class="modal-body">
                <div class="alert alert-info">
                    <span>ℹ️</span>
                    <span>This will reactivate the candidate and move them to "Resume Screening" stage for the selected
                        job.</span>
                </div>
                <div class="form-group">
                    <label class="form-label">Candidate Name</label>
                    <input type="text" class="form-control" id="reactivateCandidateName" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Select Job <span style="color:red;">*</span></label>
                    <select name="job_id" class="form-control form-select" id="reactivateJobId" required>
                        <option value="">— Select Job —</option>
                        <?php
                        $open_jobs = $db->query("SELECT id, title FROM jobs WHERE status='open' ORDER BY title")->fetchAll();
                        foreach ($open_jobs as $j):
                            ?>
                            <option value="<?= $j['id'] ?>"><?= sanitize($j['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes (Optional)</label>
                    <textarea name="notes" class="form-control" rows="3"
                        placeholder="Add notes about reactivation..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('reactivateModal')">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check2"></i> Reactivate</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Select All checkbox
    document.getElementById('selectAll')?.addEventListener('change', function () {
        const checkboxes = document.querySelectorAll('.candidate-checkbox');
        checkboxes.forEach(cb => cb.checked = this.checked);
        updateSelectedCount();
    });

    // Update selected count
    document.querySelectorAll('.candidate-checkbox').forEach(cb => {
        cb.addEventListener('change', updateSelectedCount);
    });

    function updateSelectedCount() {
        const selected = document.querySelectorAll('.candidate-checkbox:checked').length;
        document.getElementById('selectedCount').textContent = selected;
        document.getElementById('bulkReactivateBtn').disabled = selected === 0;
    }

    // Reactivate single candidate
    function reactivateCandidate(id, name) {
        document.getElementById('reactivateCandidateId').value = id;
        document.getElementById('reactivateCandidateName').value = name;
        openModal('reactivateModal');
    }

    // Bulk reactivate
    async function bulkReactivate() {
        const selected = Array.from(document.querySelectorAll('.candidate-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) {
            showToast('Please select at least one candidate', 'warning');
            return;
        }

        const confirmed = await showConfirm({
            title: 'Bulk Reactivate',
            message: `Are you sure you want to reactivate ${selected.length} candidate(s)?`,
            type: 'success',
            okText: 'Reactivate'
        });
        if (!confirmed) return;

        // For bulk, we'll use the first job or prompt for job selection
        const jobId = prompt('Enter Job ID to reactivate candidates for:');
        if (!jobId) return;

        const fd = new FormData();
        fd.append('action', 'bulk_reactivate');
        fd.append('candidate_ids', JSON.stringify(selected));
        fd.append('job_id', jobId);

        fetch('<?= BASE_URL ?>/modules/candidates.php', {
            method: 'POST',
            body: fd
        })
            .then(r => r.json())
            .then(json => {
                if (json.success) {
                    showToast(`Successfully reactivated ${selected.length} candidate(s)`, 'success');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    showToast(json.message || 'Failed to reactivate candidates', 'danger');
                }
            });
    }

    // Reactivate form submission
    document.getElementById('reactivateForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        const btn = this.querySelector('[type=submit]');
        btn.innerHTML = '<span class="spinner"></span> Reactivating…';
        btn.disabled = true;

        const res = await fetch('<?= BASE_URL ?>/modules/candidates.php', {
            method: 'POST',
            body: fd
        });
        const json = await res.json();

        if (json.success) {
            showToast('Candidate reactivated successfully!', 'success');
            setTimeout(() => window.location.reload(), 1200);
        } else {
            showToast(json.message || 'Failed to reactivate candidate', 'danger');
            btn.innerHTML = '<i class="bi bi-check2"></i> Reactivate';
            btn.disabled = false;
        }
    });

    // Export rejected candidates
    function exportRejected() {
        const params = new URLSearchParams(window.location.search);
        params.append('export', '1');
        window.location.href = 'rejected-candidates.php?' + params.toString();
    }
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>