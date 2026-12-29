<?php
/**
 * Candidates Page — full list with filters + Add modal
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$GLOBALS['page_title'] = 'Candidates';
$GLOBALS['breadcrumb'] = 'Recruitment » Candidates';

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();

$filter_job = (int) ($_GET['job_id'] ?? 0);
$filter_stage = (int) ($_GET['stage'] ?? 0);
$filter_status = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$page = (int) ($_GET['page'] ?? 1);
$per_page = 10;

// Build query based on role
$where = ['1=1'];
$params = [];

if ($role === 'bde' || $role === 'admin') {
    // Admins and BDEs can see all candidates
} elseif (in_array($role, ['department', 'seniortl', 'teamlead'])) {
    // Department-level access
    $dept_id = (int) ($_SESSION['dept_id'] ?? 0);
    $where[] = 'j.department_id = ?';
    $params[] = $dept_id;
} elseif ($role === 'recruiter') {
    // Recruiter-level access: Only assigned candidates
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
if ($filter_status) {
    $where[] = 'c.overall_status = ?';
    $params[] = $filter_status;
}
if ($search) {
    $where[] = '(CONCAT(c.first_name, " ", c.last_name) LIKE ? OR c.primary_email LIKE ? OR c.primary_phone LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = implode(' AND ', $where);

// Count total for pagination
$count_sql = "SELECT COUNT(*) FROM candidates c 
              JOIN jobs j ON j.id = c.job_id 
              JOIN clients cl ON cl.id = j.client_id
              WHERE $where_sql";
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($params);
$total_items = (int) $count_stmt->fetchColumn();

$pagination = paginate($total_items, $per_page, $page);

$sql = "SELECT c.*, ps.name as stage_name, ps.color as stage_color, 
               j.title as job_title, u.name as recruiter_name, cl.company_name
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

// Filter dropdowns
$stages = $db->query("SELECT * FROM pipeline_stages ORDER BY sort_order")->fetchAll();

if ($role === 'recruiter') {
    $jobs_stmt = $db->prepare("SELECT j.id, j.title FROM jobs j JOIN job_assignments ja ON ja.job_id=j.id WHERE ja.recruiter_id=? AND ja.status='active' AND j.status='open' ORDER BY j.title");
    $jobs_stmt->execute([$uid]);
    $jobs = $jobs_stmt->fetchAll();
} elseif ($role === 'teamlead') {
    $jobs_stmt = $db->prepare("SELECT DISTINCT j.id, j.title FROM jobs j JOIN job_assignments ja ON ja.job_id=j.id WHERE ja.teamlead_id=? AND ja.status='active' AND j.status='open' ORDER BY j.title");
    $jobs_stmt->execute([$uid]);
    $jobs = $jobs_stmt->fetchAll();
} else {
    $jobs = $db->query("SELECT id, title FROM jobs WHERE status='open' ORDER BY title")->fetchAll();
}

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Candidates</div>
        <div class="page-header-sub">Total: <strong>
                <?= $total_items ?>
            </strong> candidates</div>
    </div>
    <?php if (in_array($role, ['recruiter', 'teamlead', 'admin'])): ?>
        <button class="btn btn-primary" onclick="openModal('addCandidateModal')">
            <i class="bi bi-person-plus"></i> Add Candidate
        </button>
    <?php endif; ?>
</div>

<div class="card">
    <!-- Filters -->
    <div class="filter-bar">
        <form method="GET" style="display:contents;">
            <div class="search-input-wrap">
                <i class="bi bi-search search-icon"></i>
                <input type="text" name="q" class="form-control" placeholder="Search name, email, phone…"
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
            <select name="status" class="form-control form-select" style="width:150px;">
                <option value="">All Status</option>
                <option value="active" <?= $filter_status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="rejected" <?= $filter_status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                <option value="joined" <?= $filter_status === 'joined' ? 'selected' : '' ?>>Joined</option>
            </select>
            <select name="job_id" class="form-control form-select" style="width:200px;">
                <option value="">All Jobs</option>
                <?php foreach ($jobs as $j): ?>
                    <option value="<?= $j['id'] ?>" <?= $filter_job == $j['id'] ? 'selected' : '' ?>>
                        <?= sanitize($j['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary"><i class="bi bi-filter"></i> Filter</button>
            <a href="candidates.php" class="btn btn-outline"><i class="bi bi-x"></i> Clear</a>
        </form>
    </div>

    <!-- Table -->
    <div class="table-wrapper">
        <?php if (empty($candidates)): ?>
            <div class="empty-state">
                <div class="empty-icon">👤</div>
                <h4>No candidates found</h4>
            </div>
        <?php else: ?>
            <table class="data-table" id="candidatesTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Candidate</th>
                        <th>Job</th>
                        <th>Company</th>
                        <th>Experience</th>
                        <th>Source</th>
                        <th>Stage</th>
                        <th>Status</th>
                        <th>Added</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($candidates as $i => $c): ?>
                        <tr>
                            <td style="color:var(--text-muted);">
                                <?= $i + 1 ?>
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <div class="avatar avatar-sm"
                                        style="background:linear-gradient(135deg,var(--primary),var(--purple));">
                                        <?= strtoupper(substr($c['first_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div style="font-weight:600;">
                                            <?= sanitize($c['first_name'] . ' ' . $c['last_name']) ?>
                                        </div>
                                        <div style="font-size:11px;color:var(--text-muted);">
                                            <?= sanitize($c['primary_email']) ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td style="font-size:12.5px;max-width:160px;"><span class="text-truncate" style="display:block;">
                                    <?= sanitize($c['job_title']) ?>
                                </span></td>
                            <td style="font-size:12px;">
                                <?= sanitize($c['company_name']) ?>
                            </td>
                            <td style="font-size:12.5px;">
                                <?= $c['experience_years'] ?> yrs
                            </td>
                            <td><span style="font-size:11.5px;text-transform:capitalize;">
                                    <?= sanitize($c['source']) ?>
                                </span></td>
                            <td>
                                <span class="badge" style="background:<?= $c['stage_color'] ?>;color:#fff;">
                                    <?= sanitize($c['stage_name']) ?>
                                </span>
                            </td>
                            <td>
                                <?= get_status_badge($c['overall_status']) ?>
                            </td>
                            <td style="font-size:11.5px;color:var(--text-muted);">
                                <?= time_ago($c['created_at']) ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:4px;">
                                    <a href="candidate-detail.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-primary" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if (in_array($role, ['admin', 'recruiter', 'teamlead', 'seniortl', 'department'])): ?>
                                        <button class="btn btn-sm btn-outline" 
                                            onclick="editCandidateFromList(<?= htmlspecialchars(json_encode($c), ENT_QUOTES) ?>)"
                                            title="Edit Candidate">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Pagination UI -->
            <?= render_pagination($pagination['total_pages'], $pagination['page'], $_GET) ?>
        <?php endif; ?>
    </div>
</div>

<!-- Add Candidate Modal -->
<?php if (in_array($role, ['recruiter', 'teamlead', 'admin'])): ?>
    <?php
    $my_jobs_list = $db->prepare("
    SELECT j.id, j.title FROM job_assignments ja JOIN jobs j ON j.id=ja.job_id
    WHERE ja.recruiter_id=? AND ja.status='active' AND j.status='open'
");
    $my_jobs_list->execute([$uid]);
    $my_jobs_list = $my_jobs_list->fetchAll();
    if ($role === 'admin') {
        $my_jobs_list = $db->query("SELECT id, title FROM jobs WHERE status='open' ORDER BY title")->fetchAll();
    }
    ?>
    <div class="modal-overlay" id="addCandidateModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title"><i class="bi bi-person-plus" style="color:var(--primary);"></i> Add Candidate</h3>
                <button class="btn-close" onclick="closeModal('addCandidateModal')">✕</button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/modules/candidates.php" data-validate id="addCandidateForm">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">First Name <span style="color:red;">*</span></label>
                            <input type="text" name="first_name" class="form-control" required placeholder="e.g. John">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name <span style="color:red;">*</span></label>
                            <input type="text" name="last_name" class="form-control" required placeholder="e.g. Doe">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Primary Email</label>
                            <input type="email" name="primary_email" class="form-control" placeholder="john@email.com">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Email</label>
                            <input type="email" name="secondary_email" class="form-control" placeholder="john.alt@email.com">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Primary Phone</label>
                            <input type="text" name="primary_phone" class="form-control" placeholder="98XXXXXXXX">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Phone</label>
                            <input type="text" name="secondary_phone" class="form-control" placeholder="98XXXXXXXX">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Job <span style="color:red;">*</span></label>
                            <select name="job_id" class="form-control form-select" required>
                                <option value="">— Select Job —</option>
                                <?php foreach ($my_jobs_list as $j): ?>
                                    <option value="<?= $j['id'] ?>" <?= $filter_job == $j['id'] ? 'selected' : '' ?>>
                                        <?= sanitize($j['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Current Company</label>
                            <input type="text" name="current_company" class="form-control" placeholder="Company name">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Company Location</label>
                            <input type="text" name="current_company_location" class="form-control" placeholder="City">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Current Designation</label>
                            <input type="text" name="current_designation" class="form-control" placeholder="Job title">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Experience (Years)</label>
                            <input type="number" name="experience_years" class="form-control" step="0.5" min="0"
                                placeholder="e.g. 3.5">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Source</label>
                            <select name="source" class="form-control form-select">
                                <option value="direct">Direct</option>
                                <option value="linkedin">LinkedIn</option>
                                <option value="naukri">Naukri</option>
                                <option value="referral">Referral</option>
                                <option value="portal">Portal</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Current CTC (₹)</label>
                            <input type="number" name="current_ctc" class="form-control" placeholder="600000">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Expected CTC (₹)</label>
                            <input type="number" name="expected_ctc" class="form-control" placeholder="900000">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Permanent Location</label>
                            <input type="text" name="permanent_location" class="form-control" placeholder="City">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Current Location</label>
                            <input type="text" name="current_location" class="form-control" placeholder="City">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Notice Period (days)</label>
                            <input type="number" name="notice_period" class="form-control" placeholder="30">
                        </div>
                        <div class="form-group">
                            <label class="form-label">LinkedIn URL</label>
                            <input type="url" name="linkedin_url" class="form-control"
                                placeholder="https://linkedin.com/in/...">
                        </div>
                        <div class="form-group" style="grid-column:span 2;">
                            <label class="form-label">Resume Link (Google Drive/Dropbox)</label>
                            <input type="url" name="resume_url" class="form-control" placeholder="Link to resume file">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Skills</label>
                        <textarea name="skills" class="form-control" rows="2" placeholder="PHP, Laravel, MySQL…"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"
                            placeholder="Internal notes about this candidate"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addCandidateModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Save Candidate</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('addCandidateForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const fd = new FormData(this);
            const btn = this.querySelector('[type=submit]');
            btn.innerHTML = '<span class="spinner"></span> Saving…'; btn.disabled = true;
            const res = await fetch('<?= BASE_URL ?>/modules/candidates.php', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.success) {
                showToast('Candidate added successfully!', 'success');
                setTimeout(() => window.location.reload(), 1200);
            } else {
                showToast(json.message || 'Failed to save candidate.', 'danger');
                btn.innerHTML = '<i class="bi bi-check2"></i> Save Candidate'; btn.disabled = false;
            }
        });
    </script>
<?php endif; ?>

<script>
    function editCandidateFromList(candidate) {
        // Redirect to candidate detail page with edit flag
        window.location.href = 'candidate-detail.php?id=' + candidate.id + '#edit';
    }
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>