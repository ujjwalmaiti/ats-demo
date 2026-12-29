<?php
/**
 * Jobs Page
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$GLOBALS['page_title'] = 'Jobs';
$GLOBALS['breadcrumb'] = 'Recruitment » Jobs';

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();

$search = trim($_GET['q'] ?? '');
$filter_status = $_GET['status'] ?? '';
$filter_priority = $_GET['priority'] ?? '';
$filter_client = (int) ($_GET['client_id'] ?? 0);
$page = (int) ($_GET['page'] ?? 1);
$per_page = 10;

$where = ['1=1'];
$params = [];

if ($role === 'bde' || $role === 'admin') {
    // Admins and BDEs can see all jobs (exclude requirements)
    $where[] = 'j.is_requirement = 0';
} elseif (in_array($role, ['department', 'seniortl', 'teamlead'])) {
    // Exclude requirements from job listings
    $where[] = 'j.is_requirement = 0';
    // Department heads, Senior TLs, and Team Leads see all jobs in their department OR shared with it
    // PLUS any job where they are explicitly assigned as TL
    $where[] = '(j.department_id = ? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id = j.id AND jc.department_id = ?) OR EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id = j.id AND ja.teamlead_id = ? AND ja.status = "active"))';
    $params[] = (int) $_SESSION['dept_id'];
    $params[] = (int) $_SESSION['dept_id'];
    $params[] = $uid;
} elseif ($role === 'recruiter') {
    // Recruiters see only jobs where they are actively assigned (exclude requirements)
    $where[] = 'j.is_requirement = 0';
    $where[] = 'EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id=j.id AND ja.recruiter_id=? AND ja.status="active")';
    $params[] = $uid;
}

if ($filter_client) {
    $where[] = 'j.client_id=?';
    $params[] = $filter_client;
}
if ($filter_status) {
    $where[] = 'j.status=?';
    $params[] = $filter_status;
}
if ($filter_priority) {
    $where[] = 'j.priority=?';
    $params[] = $filter_priority;
}
if ($search) {
    $where[] = '(j.title LIKE ? OR cl.company_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = implode(' AND ', $where);

// Count total
$count_sql = "SELECT COUNT(DISTINCT j.id) 
              FROM jobs j 
              JOIN clients cl ON cl.id=j.client_id 
              WHERE $where_sql";
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($params);
$total_items = (int) $count_stmt->fetchColumn();

$pagination = paginate($total_items, $per_page, $page);

$stmt = $db->prepare("
    SELECT j.*, cl.company_name, d.name as dept_name, u.name as created_by_name,
           COUNT(DISTINCT can.id) as candidate_count,
           COUNT(DISTINCT ja.recruiter_id) as recruiter_count,
           GROUP_CONCAT(DISTINCT d_all.name SEPARATOR ', ') as all_dept_names,
           GROUP_CONCAT(DISTINCT d_all.id) as all_dept_ids,
           GROUP_CONCAT(DISTINCT jc.department_id) as collaboration_dept_ids
    FROM jobs j
    JOIN clients cl ON cl.id=j.client_id
    JOIN departments d ON d.id=j.department_id
    JOIN users u ON u.id=j.created_by
    LEFT JOIN job_collaborations jc ON jc.job_id = j.id
    LEFT JOIN departments d_all ON d_all.id = jc.department_id OR d_all.id = j.department_id
    LEFT JOIN candidates can ON can.job_id=j.id AND can.overall_status='active'
    LEFT JOIN job_assignments ja ON ja.job_id=j.id AND ja.status='active'
    WHERE $where_sql
    GROUP BY j.id 
    ORDER BY j.created_at DESC, FIELD(j.priority,'urgent','high','medium','low')
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$clients = $db->query("SELECT id, company_name FROM clients WHERE status='active' ORDER BY company_name")->fetchAll();
$all_depts = $db->query("SELECT * FROM departments WHERE is_active=1")->fetchAll();

// For ?assign=job_id: fetch job to auto-open assign modal (Team Lead workflow)
$assign_job_id = (int) ($_GET['assign'] ?? 0);
$assign_job_data = null;
if ($assign_job_id && in_array($role, ['admin', 'department', 'seniortl', 'teamlead'])) {
    $aj = $db->prepare("SELECT j.id, j.title, j.department_id, 
        (SELECT GROUP_CONCAT(jc.department_id) FROM job_collaborations jc WHERE jc.job_id=j.id) as collab_dept_ids 
        FROM jobs j WHERE j.id=? AND j.is_requirement=0");
    $aj->execute([$assign_job_id]);
    $assign_job_data = $aj->fetch();
    if ($assign_job_data && $role === 'teamlead') {
        $user_dept = (int) ($_SESSION['dept_id'] ?? 0);
        $job_dept = (int) $assign_job_data['department_id'];
        $collab = $assign_job_data['collab_dept_ids'] ? array_map('intval', explode(',', $assign_job_data['collab_dept_ids'])) : [];
        if ($job_dept !== $user_dept && !in_array($user_dept, $collab)) {
            $assign_job_data = null; // TL can't assign jobs from other depts
        }
    }
}
$is_mgmt = in_array($role, ['department', 'seniortl', 'teamlead']);
$dept_id = $is_mgmt ? (int) ($_SESSION['dept_id'] ?? 0) : 0;
// Only restrict by department when dept_id is a valid positive value
$dept_where = ($is_mgmt && $dept_id > 0) ? " AND department_id = $dept_id" : "";

// Get all Team Leads and Recruiters (will be filtered by job department dynamically)
$tls_list = $db->query("SELECT id, name, department_id FROM users WHERE role='teamlead' AND is_active=1 ORDER BY name")->fetchAll();
$rec_list = $db->query("SELECT id, name, department_id FROM users WHERE role='recruiter' AND is_active=1 ORDER BY name")->fetchAll();

    require_once dirname(__DIR__) . '/layouts/header.php';
    ?>
    <style>
        .jobs-modal-tabs { display: flex; border-bottom: 2px solid #e2e8f0; margin-bottom: 20px; gap: 20px; }
        .jobs-modal-tab { padding: 10px 5px; cursor: pointer; font-weight: 600; color: #64748b; border-bottom: 2px solid transparent; transition: all 0.2s; }
        .jobs-modal-tab.active { color: var(--primary); border-bottom-color: var(--primary); }
        .jobs-tab-content { display: none; padding: 5px; }
        .jobs-tab-content.active { display: block; }
    </style>

<div class="page-header">
    <div>
        <div class="page-header-title">Job Openings</div>
        <div class="page-header-sub">
            <?= $total_items ?> job
            <?= $total_items !== 1 ? 's' : '' ?> found.
        </div>
    </div>
    <?php if (in_array($role, ['admin', 'bde'])): ?>
        <button class="btn btn-primary" onclick="openAddJobModal()"><i class="bi bi-plus-circle"></i> Record Requirement</button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="filter-bar">
        <form method="GET" style="display:contents;">
            <div class="search-input-wrap">
                <i class="bi bi-search search-icon"></i>
                <input type="text" name="q" class="form-control" placeholder="Job title, company…"
                    value="<?= sanitize($search) ?>">
            </div>
            <select name="status" class="form-control form-select" style="width:140px;">
                <option value="">All Status</option>
                <option value="open" <?= $filter_status === 'open' ? 'selected' : '' ?>>Open</option>
                <option value="closed" <?= $filter_status === 'closed' ? 'selected' : '' ?>>Closed</option>
                <option value="on-hold" <?= $filter_status === 'on-hold' ? 'selected' : '' ?>>On Hold</option>
            </select>
            <select name="priority" class="form-control form-select" style="width:140px;">
                <option value="">All Priority</option>
                <option value="urgent" <?= $filter_priority === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                <option value="high" <?= $filter_priority === 'high' ? 'selected' : '' ?>>High</option>
                <option value="medium" <?= $filter_priority === 'medium' ? 'selected' : '' ?>>Medium</option>
                <option value="low" <?= $filter_priority === 'low' ? 'selected' : '' ?>>Low</option>
            </select>
            <button type="submit" class="btn btn-primary"><i class="bi bi-filter"></i> Filter</button>
            <a href="jobs.php" class="btn btn-outline"><i class="bi bi-x"></i> Clear</a>
        </form>
    </div>
    <div class="table-wrapper">
        <?php if (empty($jobs)): ?>
            <div class="empty-state">
                <div class="empty-icon">💼</div>
                <h4>No jobs found</h4>
            </div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Job Title</th>
                        <th>Client</th>
                        <th>Dept</th>
                        <th>Openings</th>
                        <th>Candidates</th>
                        <th>Deadline</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $i => $j): ?>
                        <tr>
                            <td style="color:var(--text-muted);">
                                <?= $i + 1 ?>
                            </td>
                            <td>
                                <div style="font-weight:700;">
                                    <?= sanitize($j['title']) ?>
                                </div>
                                <div style="font-size:11.5px;color:var(--text-muted);">
                                    <?= sanitize($j['location']) ?> ·
                                    <?= sanitize($j['job_type']) ?>
                                </div>
                            </td>
                            <td style="font-size:12.5px;">
                                <?= sanitize($j['company_name']) ?>
                            </td>
                            <td style="font-size:12px;">
                                <div title="<?= sanitize($j['all_dept_names']) ?>" style="font-weight:500;">
                                    <?= sanitize($j['all_dept_names']) ?>
                                </div>
                            </td>
                            <td style="text-align:center;"><strong>
                                    <?= $j['openings'] ?>
                                </strong></td>
                            <td style="text-align:center;"><span class="badge bg-info">
                                    <?= $j['candidate_count'] ?>
                                </span></td>
                            <td style="font-size:12px;">
                                <?= $j['deadline'] ? format_date($j['deadline']) : '—' ?>
                            </td>
                            <td>
                                <?= get_priority_badge($j['priority']) ?>
                            </td>
                            <td>
                                <?= get_status_badge($j['status']) ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:4px;">
                                    <button class="btn btn-sm btn-info"
                                        onclick="viewJD(<?= htmlspecialchars(json_encode([
                                            'title' => $j['title'], 
                                            'desc' => $j['description'], 
                                            'req' => $j['requirements'],
                                            'qualification' => $j['qualification'],
                                            'specialization' => $j['specialization'],
                                            'exp' => $j['experience_desc'],
                                            'skills' => $j['required_skills']
                                        ]), ENT_QUOTES) ?>)"
                                        title="View JD"><i class="bi bi-file-earmark-text"></i></button>
                                    <a href="<?= BASE_URL ?>/pages/candidates.php?job_id=<?= $j['id'] ?>"
                                        class="btn btn-sm btn-primary" title="View Candidates"><i class="bi bi-people"></i></a>
                                    <?php if (in_array($role, ['admin', 'bde'])): ?>
                                        <button class="btn btn-sm btn-outline"
                                            onclick="editJob(<?= htmlspecialchars(json_encode($j), ENT_QUOTES) ?>)"
                                            title="Edit Job"><i class="bi bi-pencil"></i></button>
                                    <?php endif; ?>
                                    <?php if ($role === 'admin' || ($role === 'bde' && (int)$j['created_by'] === (int)$uid)): ?>
                                        <button class="btn btn-sm btn-danger"
                                            onclick="deleteJob(<?= $j['id'] ?>, '<?= htmlspecialchars(addslashes($j['title']), ENT_QUOTES) ?>')"
                                            title="Delete Job"><i class="bi bi-trash"></i></button>
                                    <?php endif; ?>
                                    <?php if (in_array($role, ['admin', 'department', 'seniortl', 'teamlead']) && $j['status'] === 'open'): ?>
                                        <?php if ($role === 'admin' || (int) $j['department_id'] === (int) ($_SESSION['dept_id'] ?? 0)): ?>
                                            <button class="btn btn-sm btn-info"
                                                style="background:#8b5cf6;border-color:#8b5cf6;color:#fff;"
                                                onclick="shareJob(<?= $j['id'] ?>, '<?= sanitize($j['title']) ?>')"
                                                title="Collaborate with other Dept"><i class="bi bi-share"></i></button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-outline assign-team-btn"
                                            data-job-id="<?= $j['id'] ?>"
                                            data-job-title="<?= htmlspecialchars($j['title'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-dept-id="<?= $j['department_id'] ?>"
                                            data-collab-dept-ids="<?= htmlspecialchars($j['collaboration_dept_ids'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            title="Assign TL/Recruiter"><i class="bi bi-person-check"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <!-- Pagination UI -->
    <?= render_pagination($pagination['total_pages'], $pagination['page'], $_GET) ?>
</div>

<!-- Add Job Modal -->
<?php if (in_array($role, ['admin', 'bde'])): ?>
    <div class="modal-overlay" id="addJobModal">
        <div class="modal-box" style="max-width:850px;">
            <div class="modal-header">
                <h3 class="modal-title"><i class="bi bi-briefcase" style="color:var(--primary);"></i> Record Client Requirement</h3>
                <button class="btn-close" onclick="closeModal('addJobModal')">✕</button>
            </div>
            <form id="jobForm">
                <input type="hidden" name="action" value="create">
                
                <div class="jobs-modal-tabs" style="margin: 0 25px; margin-top: 15px;">
                    <div class="jobs-modal-tab active" data-tab="add-basic">Job Details</div>
                    <div class="jobs-modal-tab" data-tab="add-req">Requirements & Process</div>
                    <div class="jobs-modal-tab" data-tab="add-client">Client Info</div>
                    <div class="jobs-modal-tab" data-tab="add-legal">Legal & Finance</div>
                </div>

                <div class="modal-body" style="max-height: 70vh; overflow-y: auto; padding-top: 5px;">
                    <!-- Tab 1: Basic Details -->
                    <div class="jobs-tab-content active" id="jobs-tab-add-basic">
                        <div class="grid-2">
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Job Role / Designation *</label>
                                <input type="text" name="title" class="form-control" required placeholder="e.g. Senior PHP Developer">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client *</label>
                                <select name="client_id" id="addJobClientId" class="form-control form-select" required>
                                    <option value="">— Select Client —</option>
                                    <?php foreach ($clients as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= sanitize($c['company_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Managing Departments (Multi) *</label>
                                <select name="department_ids[]" id="addJobDepts" class="form-control select2" multiple required style="width:100%;">
                                    <?php foreach ($all_depts as $d): ?>
                                        <option value="<?= $d['id'] ?>"><?= sanitize($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control" placeholder="City / Remote">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Job Type</label>
                                <select name="job_type" class="form-control form-select">
                                    <option value="full-time">Full Time</option>
                                    <option value="part-time">Part Time</option>
                                    <option value="contract">Contract</option>
                                    <option value="internship">Internship</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Openings</label>
                                <input type="number" name="openings" class="form-control" value="1" min="1">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Priority</label>
                                <select name="priority" class="form-control form-select" id="addJobPriority">
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deadline</label>
                                <input type="date" name="deadline" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control form-select">
                                    <option value="open">Open</option>
                                    <option value="closed">Closed</option>
                                    <option value="on-hold">On Hold</option>
                                </select>
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; background:#f8fafc; padding:10px; border-radius:6px; border:1px dashed #cbd5e1;">
                                    <input type="checkbox" name="jd_finalized" value="1" style="width:18px; height:18px;">
                                    <span style="font-weight:600; font-size:14px;">Define & Finalize JD</span>
                                </label>
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Job Description</label>
                                <textarea name="description" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Requirements & Process -->
                    <div class="jobs-tab-content" id="jobs-tab-add-req">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Qualification</label>
                                <input type="text" name="qualification" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Specialization</label>
                                <input type="text" name="specialization" class="form-control">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Experience</label>
                                <input type="text" name="experience_desc" class="form-control" placeholder="e.g. 2-5 Years in PHP">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Salary for Fresher</label>
                                <input type="text" name="salary_fresher" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Salary for Experience</label>
                                <input type="text" name="salary_experience" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-control form-select">
                                    <option value="">Any</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Age Limit</label>
                                <input type="text" name="age_limit" class="form-control">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Required Skills</label>
                                <textarea name="required_skills" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Interview Mode</label>
                                <input type="text" name="interview_mode" class="form-control" placeholder="e.g. Face to Face / Online">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Rounds of Interview</label>
                                <input type="text" name="interview_rounds" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Selection Ratio</label>
                                <input type="text" name="selection_ratio" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Date of the JD</label>
                                <input type="date" name="jd_date" class="form-control">
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Client Info -->
                    <div class="jobs-tab-content" id="jobs-tab-add-client">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Company Website</label>
                                <input type="text" name="company_website" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Industry</label>
                                <input type="text" name="industry" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Contact Name</label>
                                <input type="text" name="primary_contact_name" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Contact Number</label>
                                <input type="text" name="primary_contact_number" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Mail ID</label>
                                <input type="text" name="primary_mail_id" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Contact Name</label>
                                <input type="text" name="secondary_contact_name" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Contact Number</label>
                                <input type="text" name="secondary_contact_number" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Mail ID</label>
                                <input type="email" name="secondary_mail_id" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Landline Number</label>
                                <input type="text" name="landline_number" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Year of Establishment</label>
                                <input type="text" name="year_established" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client Type</label>
                                <input type="text" name="client_type" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Language (Priority)</label>
                                <input type="text" name="primary_language_priority" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Language (Priority)</label>
                                <input type="text" name="secondary_language_priority" class="form-control">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Client Address</label>
                                <textarea name="client_address" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: Legal & Finance -->
                    <div class="jobs-tab-content" id="jobs-tab-add-legal">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Agreement Attachment</label>
                                <input type="file" name="agreement_attachment" class="form-control">
                                <div id="add_job_agreement_file" style="margin-top: 5px;"></div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Type of Agreement</label>
                                <input type="text" name="type_of_agreement" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Date of Agreement</label>
                                <input type="date" name="date_of_agreement" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Authorized Capital</label>
                                <input type="text" name="authorized_capital" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Paid Capital</label>
                                <input type="text" name="paid_capital" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">GST Number</label>
                                <input type="text" name="client_gst_number" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client GST (%)</label>
                                <input type="text" name="client_gst" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client TDS (%)</label>
                                <input type="text" name="client_tds" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Charges / Commission</label>
                                <input type="text" name="charges" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Replacement Clause</label>
                                <input type="text" name="replacement" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Payment Duration</label>
                                <input type="text" name="payment_duration" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addJobModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="jobSaveBtn"><i class="bi bi-check2"></i> Save Requirement</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Job Modal -->
    <div class="modal-overlay" id="editJobModal">
        <div class="modal-box" style="max-width:850px;">
            <div class="modal-header">
                <h3 class="modal-title"><i class="bi bi-pencil" style="color:var(--primary);"></i> Edit Job</h3>
                <button class="btn-close" onclick="closeModal('editJobModal')">✕</button>
            </div>
            <form id="editJobForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="editJobId">

                <div class="jobs-modal-tabs" style="margin: 0 25px; margin-top: 15px;">
                    <div class="jobs-modal-tab active" data-tab="edit-basic">Job Details</div>
                    <div class="jobs-modal-tab" data-tab="edit-req">Requirements & Process</div>
                    <div class="jobs-modal-tab" data-tab="edit-client">Client Info</div>
                    <div class="jobs-modal-tab" data-tab="edit-legal">Legal & Finance</div>
                </div>

                <div class="modal-body" style="max-height: 70vh; overflow-y: auto; padding-top: 5px;">
                    <!-- Tab 1: Basic Details -->
                    <div class="jobs-tab-content active" id="jobs-tab-edit-basic">
                        <div class="grid-2">
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Job Role / Designation *</label>
                                <input type="text" name="title" id="editJobTitleInput" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client *</label>
                                <select name="client_id" id="editJobClientId" class="form-control form-select" required>
                                    <?php foreach ($clients as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= sanitize($c['company_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Managing Departments (Multi) *</label>
                                <select name="department_ids[]" id="editJobDepts" class="form-control select2" multiple required style="width:100%;">
                                    <?php foreach ($all_depts as $d): ?>
                                        <option value="<?= $d['id'] ?>"><?= sanitize($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" id="editJobLocation" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Job Type</label>
                                <select name="job_type" id="editJobType" class="form-control form-select">
                                    <option value="full-time">Full Time</option>
                                    <option value="part-time">Part Time</option>
                                    <option value="contract">Contract</option>
                                    <option value="internship">Internship</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Openings</label>
                                <input type="number" name="openings" id="editJobOpenings" class="form-control" min="1">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Priority</label>
                                <select name="priority" id="editJobPriority" class="form-control form-select">
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deadline</label>
                                <input type="date" name="deadline" id="editJobDeadline" class="form-control">
                            </div>
                             <div class="form-group">
                                <label class="form-label">Status</label>
                                <select name="status" id="editJobStatus" class="form-control form-select">
                                    <option value="open">Open</option>
                                    <option value="closed">Closed</option>
                                    <option value="on-hold">On Hold</option>
                                </select>
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Job Description</label>
                                <textarea name="description" id="editJobDesc" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Requirements & Process -->
                    <div class="jobs-tab-content" id="jobs-tab-edit-req">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Qualification</label>
                                <input type="text" name="qualification" id="editJobQualification" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Specialization</label>
                                <input type="text" name="specialization" id="editJobSpecialization" class="form-control">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Experience</label>
                                <input type="text" name="experience_desc" id="editJobExperienceDesc" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Salary for Fresher</label>
                                <input type="text" name="salary_fresher" id="editJobSalaryFresher" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Salary for Experience</label>
                                <input type="text" name="salary_experience" id="editJobSalaryExperience" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Gender</label>
                                <select name="gender" id="editJobGender" class="form-control form-select">
                                    <option value="">Any</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Age Limit</label>
                                <input type="text" name="age_limit" id="editJobAgeLimit" class="form-control">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Required Skills</label>
                                <textarea name="required_skills" id="editJobRequiredSkills" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Interview Mode</label>
                                <input type="text" name="interview_mode" id="editJobInterviewMode" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Rounds of Interview</label>
                                <input type="text" name="interview_rounds" id="editJobInterviewRounds" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Selection Ratio</label>
                                <input type="text" name="selection_ratio" id="editJobSelectionRatio" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Date of the JD</label>
                                <input type="date" name="jd_date" id="editJobJDDate" class="form-control">
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Client Info -->
                    <div class="jobs-tab-content" id="jobs-tab-edit-client">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Company Website</label>
                                <input type="text" name="company_website" id="editJobWebsite" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Industry</label>
                                <input type="text" name="industry" id="editJobIndustry" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Contact</label>
                                <input type="text" name="primary_contact_name" id="editJobPrimaryContact" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Number</label>
                                <input type="text" name="primary_contact_number" id="editJobPrimaryNumber" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Mail</label>
                                <input type="text" name="primary_mail_id" id="editJobPrimaryMail" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Contact Name</label>
                                <input type="text" name="secondary_contact_name" id="editJobSecondaryContact" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Contact Number</label>
                                <input type="text" name="secondary_contact_number" id="editJobSecondaryNumber" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Mail ID</label>
                                <input type="email" name="secondary_mail_id" id="editJobSecondaryMail" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Landline Number</label>
                                <input type="text" name="landline_number" id="editJobLandline" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Year of Establishment</label>
                                <input type="text" name="year_established" id="editJobYearEstablish" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client Type</label>
                                <input type="text" name="client_type" id="editJobClientType" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Language (Priority)</label>
                                <input type="text" name="primary_language_priority" id="editJobPrimaryLang" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Language (Priority)</label>
                                <input type="text" name="secondary_language_priority" id="editJobSecondaryLang" class="form-control">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Client Address</label>
                                <textarea name="client_address" id="editJobAddress" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: Legal & Finance -->
                    <div class="jobs-tab-content" id="jobs-tab-edit-legal">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Agreement Attachment</label>
                                <input type="file" name="agreement_attachment" class="form-control">
                                <div id="edit_job_agreement_file" style="margin-top: 5px;"></div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Type of Agreement</label>
                                <input type="text" name="type_of_agreement" id="editJobAgreementType" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Date of Agreement</label>
                                <input type="date" name="date_of_agreement" id="editJobAgreementDate" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Authorized Capital</label>
                                <input type="text" name="authorized_capital" id="editJobAuthCapital" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Paid Capital</label>
                                <input type="text" name="paid_capital" id="editJobPaidCapital" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">GST Number</label>
                                <input type="text" name="client_gst_number" id="editJobGSTNumber" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client GST (%)</label>
                                <input type="text" name="client_gst" id="editJobGST" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client TDS (%)</label>
                                <input type="text" name="client_tds" id="editJobTDS" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Charges / Commission</label>
                                <input type="text" name="charges" id="editJobCharges" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Replacement Clause</label>
                                <input type="text" name="replacement" id="editJobReplacement" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Payment Duration</label>
                                <input type="text" name="payment_duration" id="editJobPaymentDuration" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editJobModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="editJobSaveBtn"><i class="bi bi-check2"></i> Update Job</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Assign TL/Recruiter Modal -->
<div class="modal-overlay" id="assignModal">
    <div class="modal-box" style="max-width:440px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-person-check" style="color:var(--success);"></i> Assign Team</h3>
            <button class="btn-close" onclick="closeModal('assignModal')">✕</button>
        </div>
            <form id="assignForm">
            <input type="hidden" name="action" value="assign">
            <input type="hidden" name="job_id" id="assignJobId">
            <input type="hidden" name="job_dept_id" id="assignJobDeptId">
            <div class="modal-body">
                <div style="font-weight:600;margin-bottom:14px;" id="assignJobTitle"></div>
                
                <!-- Existing Assignments -->
                <div id="existingAssignments" style="margin-bottom:20px; display:none;">
                    <div style="font-size:12px; font-weight:600; color:var(--text-muted); margin-bottom:8px;">
                        <i class="bi bi-info-circle"></i> Current Assignments:
                    </div>
                    <div id="assignmentsList" style="background:#f8fafc; padding:12px; border-radius:6px; border:1px solid #e2e8f0; max-height:150px; overflow-y:auto;">
                        <!-- Will be populated dynamically -->
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Team Lead *</label>
                    <select name="teamlead_id" id="assignTeamLeadSelect" class="form-control form-select" required>
                        <option value="">— Select Team Lead —</option>
                        <?php foreach ($tls_list as $t): ?>
                            <option value="<?= $t['id'] ?>" data-dept-id="<?= $t['department_id'] ?>">
                                <?= sanitize($t['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Recruiter *</label>
                    <select name="recruiter_id" id="assignRecruiterSelect" class="form-control form-select" required>
                        <option value="">— Select Recruiter —</option>
                        <?php foreach ($rec_list as $r): ?>
                            <option value="<?= $r['id'] ?>" data-dept-id="<?= $r['department_id'] ?>">
                                <?= sanitize($r['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Analysis Notes <small>(optional)</small></label>
                    <textarea name="analysis_notes" id="assignAnalysisNotes" class="form-control" rows="2"
                        placeholder="Hiring needs, key skills, timeline, or allocation notes…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('assignModal')">Cancel</button>
                <button type="submit" class="btn btn-success" id="assignBtn"><i class="bi bi-check2"></i>
                    Assign</button>
            </div>
        </form>
    </div>
</div>

<!-- Share / Collaborate Modal -->
<div class="modal-overlay" id="shareModal">
    <div class="modal-box" style="max-width:440px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-share" style="color:var(--primary);"></i> Collaborate with Dept</h3>
            <button class="btn-close" onclick="closeModal('shareModal')">✕</button>
        </div>
        <form id="shareForm">
            <input type="hidden" name="action" value="share">
            <input type="hidden" name="job_id" id="shareJobId">
            <div class="modal-body">
                <div style="font-weight:600;margin-bottom:14px;" id="shareJobTitle"></div>
                <p style="font-size:13px;color:var(--text-muted);margin-bottom:15px;">
                    Select another department to share this job with. Their Team Leads will be able to assign their own
                    recruiters to this job.
                </p>
                <div class="form-group">
                    <label class="form-label">Collaborating Department *</label>
                    <select name="department_id" class="form-control form-select" required>
                        <option value="">— Select Department —</option>
                        <?php foreach ($all_depts as $d): ?>
                            <?php if ($d['id'] != ($_SESSION['dept_id'] ?? 0)): ?>
                                <option value="<?= $d['id'] ?>">
                                    <?= sanitize($d['name']) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('shareModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="shareBtn"><i class="bi bi-check2"></i> Share
                    Job</button>
            </div>
        </form>
    </div>
</div>

<script>
    $(document).ready(function () {
        const select2Options = {
            placeholder: "— Select Department(s) —",
            allowClear: true,
            closeOnSelect: false,
            templateResult: formatResult,
            templateSelection: formatSelection
        };

        function formatResult(state) {
            if (!state.id) return state.text;
            return $(
                '<span><span class="select2-checkbox"></span>' + state.text + '</span>'
            );
        }

        function formatSelection(state) {
            return state.text;
        }

        // Initialize Select2 with dropdownParent to fix modal issues
        $('#addJobDepts').select2({ ...select2Options, dropdownParent: $('#addJobModal') });
        $('#editJobDepts').select2({ ...select2Options, dropdownParent: $('#editJobModal') });

        // Tab functionality
        document.querySelectorAll('.jobs-modal-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                const group = tab.dataset.tab.split('-')[0]; // 'add' or 'edit'
                document.querySelectorAll(`.jobs-modal-tab[data-tab^="${group}"]`).forEach(t => t.classList.remove('active'));
                document.querySelectorAll(`.jobs-tab-content[id^="jobs-tab-${group}"]`).forEach(c => c.classList.remove('active'));
                tab.classList.add('active');
                document.getElementById('jobs-tab-' + tab.dataset.tab).classList.add('active');
            });
        });
    });

    function shareJob(id, title) {
        document.getElementById('shareJobId').value = id;
        document.getElementById('shareJobTitle').textContent = '🤝 ' + title;
        openModal('shareModal');
    }

    function deleteJob(id, title) {
        confirmDelete(`Are you sure you want to delete the job: ${title}?`, async function() {
            const res = await atsRequest('<?= BASE_URL ?>/modules/jobs.php', { action: 'delete', id: id });
            if (res.success) {
                showToast(res.message || 'Job deleted successfully.', 'success');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showToast(res.message || 'Failed to delete job.', 'danger');
            }
        });
    }

    document.getElementById('shareForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('shareBtn');
        btn.innerHTML = '<span class="spinner"></span>'; btn.disabled = true;
        const res = await atsRequest('<?= BASE_URL ?>/modules/jobs.php', Object.fromEntries(new FormData(this)));
        if (res.success) {
            showToast('Job shared successfully!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Failed.', 'danger');
            btn.innerHTML = '<i class="bi bi-check2"></i> Share Job'; btn.disabled = false;
        }
    });

    function editJob(data) {
        document.getElementById('editJobId').value = data.id;
        document.getElementById('editJobTitleInput').value = data.title;
        document.getElementById('editJobClientId').value = data.client_id;
        document.getElementById('editJobLocation').value = data.location;
        document.getElementById('editJobType').value = data.job_type;
        document.getElementById('editJobOpenings').value = data.openings;
        document.getElementById('editJobPriority').value = data.priority;
        document.getElementById('editJobDeadline').value = data.deadline;
        document.getElementById('editJobDesc').value = data.description;

        // Expanded fields pre-fill
        document.getElementById('editJobWebsite').value = data.company_website || '';
        document.getElementById('editJobIndustry').value = data.industry || '';
        document.getElementById('editJobPrimaryContact').value = data.primary_contact_name || '';
        document.getElementById('editJobPrimaryNumber').value = data.primary_contact_number || '';
        document.getElementById('editJobPrimaryMail').value = data.primary_mail_id || '';
        document.getElementById('editJobLandline').value = data.landline_number || '';
        document.getElementById('editJobSecondaryContact').value = data.secondary_contact_name || '';
        document.getElementById('editJobSecondaryNumber').value = data.secondary_contact_number || '';
        document.getElementById('editJobSecondaryMail').value = data.secondary_mail_id || '';
        document.getElementById('editJobYearEstablish').value = data.year_established || '';
        document.getElementById('editJobClientType').value = data.client_type || '';
        document.getElementById('editJobPrimaryLang').value = data.primary_language_priority || '';
        document.getElementById('editJobSecondaryLang').value = data.secondary_language_priority || '';
        document.getElementById('editJobAddress').value = data.client_address || '';
        document.getElementById('editJobAgreementType').value = data.type_of_agreement || '';
        document.getElementById('editJobAgreementDate').value = data.date_of_agreement || '';
        document.getElementById('editJobAuthCapital').value = data.authorized_capital || '';
        document.getElementById('editJobPaidCapital').value = data.paid_capital || '';
        document.getElementById('editJobGSTNumber').value = data.client_gst_number || '';
        document.getElementById('editJobGST').value = data.client_gst || '';
        document.getElementById('editJobTDS').value = data.client_tds || '';
        document.getElementById('editJobCharges').value = data.charges || '';
        document.getElementById('editJobReplacement').value = data.replacement || '';
        document.getElementById('editJobPaymentDuration').value = data.payment_duration || '';

        // New Detailed Fields pre-fill
        document.getElementById('editJobQualification').value = data.qualification || '';
        document.getElementById('editJobSpecialization').value = data.specialization || '';
        document.getElementById('editJobExperienceDesc').value = data.experience_desc || '';
        document.getElementById('editJobSalaryFresher').value = data.salary_fresher || '';
        document.getElementById('editJobSalaryExperience').value = data.salary_experience || '';
        document.getElementById('editJobGender').value = data.gender || '';
        document.getElementById('editJobAgeLimit').value = data.age_limit || '';
        document.getElementById('editJobRequiredSkills').value = data.required_skills || '';
        document.getElementById('editJobInterviewMode').value = data.interview_mode || '';
        document.getElementById('editJobInterviewRounds').value = data.interview_rounds || '';
        document.getElementById('editJobSelectionRatio').value = data.selection_ratio || '';
        document.getElementById('editJobJDDate').value = data.jd_date || '';
        document.getElementById('editJobStatus').value = data.status || 'open';

        // Show existing attachment
        const attachmentDiv = document.getElementById('edit_job_agreement_file');
        if (data.agreement_attachment) {
            attachmentDiv.innerHTML = `<a href="<?= BASE_URL ?>/${data.agreement_attachment}" target="_blank" class="badge badge-info"><i class="bi bi-file-earmark-text"></i> View Current Attachment</a>`;
        } else {
            attachmentDiv.innerHTML = '';
        }

        // Handle multi-dept selection with Select2
        const assignedDepts = data.all_dept_ids ? data.all_dept_ids.split(',').map(id => id.trim()) : [];
        $('#editJobDepts').val(assignedDepts).trigger('change');

        openModal('editJobModal');
    }

    document.getElementById('editJobForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('editJobSaveBtn');
        btn.innerHTML = '<span class="spinner"></span>'; btn.disabled = true;

        // Use FormData to correctly handle array of depts
        const formData = new FormData(this);
        const res = await fetch('<?= BASE_URL ?>/modules/jobs.php', {
            method: 'POST',
            body: formData
        }).then(r => r.json());

        if (res.success) {
            showToast('Job updated successfully!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Failed to update job.', 'danger');
            btn.innerHTML = '<i class="bi bi-check2"></i> Update Job'; btn.disabled = false;
        }
    });

    // Handle assign team button clicks using data attributes
    $(document).on('click', '.assign-team-btn', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const jobId = $btn.data('job-id');
        const jobTitle = $btn.data('job-title') || '';
        const deptId = $btn.data('dept-id') || '';
        const collabDeptIds = $btn.data('collab-dept-ids') || '';
        
        assignJob(jobId, jobTitle, deptId, collabDeptIds);
        return false;
    });


    // Auto-populate Job fields from Client profile
    document.getElementById('addJobClientId')?.addEventListener('change', async function() {
        const clientId = this.value;
        if (!clientId) return;

        try {
            const res = await fetch(`<?= BASE_URL ?>/modules/clients.php?action=get&id=${clientId}`).then(r => r.json());
            if (res.success && res.data) {
                const c = res.data;
                const form = document.getElementById('addJobForm');
                
                // Requirements & Process
                form.querySelector('[name=qualification]').value = c.qualification || '';
                form.querySelector('[name=specialization]').value = c.specialization || '';
                form.querySelector('[name=experience_desc]').value = c.experience_desc || '';
                form.querySelector('[name=salary_fresher]').value = c.salary_fresher || '';
                form.querySelector('[name=salary_experience]').value = c.salary_experience || '';
                form.querySelector('[name=gender]').value = c.gender || '';
                form.querySelector('[name=age_limit]').value = c.age_limit || '';
                form.querySelector('[name=required_skills]').value = c.required_skills || '';
                form.querySelector('[name=interview_mode]').value = c.interview_mode || '';
                form.querySelector('[name=interview_rounds]').value = c.interview_rounds || '';
                form.querySelector('[name=selection_ratio]').value = c.selection_ratio || '';
                form.querySelector('[name=jd_date]').value = c.jd_date || '';

                // Client Info
                form.querySelector('[name=company_website]').value = c.company_website || '';
                form.querySelector('[name=industry]').value = c.industry || '';
                form.querySelector('[name=primary_contact_name]').value = c.contact_person || '';
                form.querySelector('[name=primary_contact_number]').value = c.phone || '';
                form.querySelector('[name=primary_mail_id]').value = c.email || '';
                form.querySelector('[name=secondary_contact_name]').value = c.secondary_contact_name || '';
                form.querySelector('[name=secondary_contact_number]').value = c.secondary_contact_number || '';
                form.querySelector('[name=secondary_mail_id]').value = c.secondary_mail_id || '';
                form.querySelector('[name=landline_number]').value = c.landline_number || '';
                form.querySelector('[name=year_established]').value = c.year_established || '';
                form.querySelector('[name=client_type]').value = c.client_type || '';
                form.querySelector('[name=primary_language_priority]').value = c.primary_language_priority || '';
                form.querySelector('[name=secondary_language_priority]').value = c.secondary_language_priority || '';
                form.querySelector('[name=client_address]').value = c.address || '';

                // Legal & Finance
                form.querySelector('[name=type_of_agreement]').value = c.type_of_agreement || '';
                form.querySelector('[name=date_of_agreement]').value = c.date_of_agreement || '';
                form.querySelector('[name=authorized_capital]').value = c.authorized_capital || '';
                form.querySelector('[name=paid_capital]').value = c.paid_capital || '';
                form.querySelector('[name=client_gst_number]').value = c.client_gst_number || '';
                form.querySelector('[name=client_gst]').value = c.client_gst || '';
                form.querySelector('[name=client_tds]').value = c.client_tds || '';
                form.querySelector('[name=charges]').value = c.charges || '';
                form.querySelector('[name=replacement]').value = c.replacement || '';
                form.querySelector('[name=payment_duration]').value = c.payment_duration || '';
                
                showToast('Client details auto-populated!', 'info');
            }
        } catch (err) {
            console.error('Failed to fetch client details:', err);
        }
    });

    async function assignJob(id, title, deptId, collaborationDeptIds) {
        document.getElementById('assignJobId').value = id || '';
        document.getElementById('assignJobDeptId').value = deptId || '';
        document.getElementById('assignJobTitle').textContent = '📋 ' + (title || '');
        
        // Get all valid department IDs (primary + collaborations)
        const validDeptIds = [];
        if (deptId) {
            validDeptIds.push(String(deptId));
        }
        if (collaborationDeptIds) {
            const collabIds = String(collaborationDeptIds).split(',').map(id => id.trim()).filter(id => id);
            validDeptIds.push(...collabIds);
        }
        
        // Filter Team Leads dropdown to show only those from job's department(s)
        const tlSelect = document.getElementById('assignTeamLeadSelect');
        if (tlSelect) {
            Array.from(tlSelect.options).forEach(opt => {
                if (opt.value === '') {
                    opt.style.display = '';
                } else {
                    const optDeptId = opt.getAttribute('data-dept-id');
                    opt.style.display = (validDeptIds.length === 0 || validDeptIds.includes(String(optDeptId))) ? '' : 'none';
                }
            });
            tlSelect.value = ''; // Reset selection
        }
        
        // Filter Recruiters dropdown to show only those from job's department(s)
        const recSelect = document.getElementById('assignRecruiterSelect');
        if (recSelect) {
            Array.from(recSelect.options).forEach(opt => {
                if (opt.value === '') {
                    opt.style.display = '';
                } else {
                    const optDeptId = opt.getAttribute('data-dept-id');
                    opt.style.display = (validDeptIds.length === 0 || validDeptIds.includes(String(optDeptId))) ? '' : 'none';
                }
            });
            recSelect.value = ''; // Reset selection
        }
        
        // Load existing assignments
        try {
            const res = await atsRequest('<?= BASE_URL ?>/modules/jobs.php', { action: 'get_assignments', job_id: id });
            if (res.success && res.data && res.data.assignments && res.data.assignments.length > 0) {
                const assignmentsList = document.getElementById('assignmentsList');
                const existingAssignments = document.getElementById('existingAssignments');
                
                assignmentsList.innerHTML = res.data.assignments.map(ass => `
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 0; border-bottom:1px solid #e2e8f0;">
                        <div style="font-size:12px;">
                            <strong>${ass.teamlead_name || 'N/A'}</strong> → <span>${ass.recruiter_name || 'N/A'}</span>
                        </div>
                        <span style="font-size:10px; color:var(--text-muted);">${new Date(ass.assigned_at).toLocaleDateString()}</span>
                    </div>
                `).join('');
                
                existingAssignments.style.display = 'block';
            } else {
                document.getElementById('existingAssignments').style.display = 'none';
            }
        } catch (error) {
            console.error('Error loading assignments:', error);
            document.getElementById('existingAssignments').style.display = 'none';
        }
        
        openModal('assignModal');
    }

    // Auto-open assign modal when coming from TL dashboard (?assign=job_id)
    <?php if ($assign_job_data): ?>
    $(document).ready(function() {
        const assignData = <?= json_encode($assign_job_data) ?>;
        const uid = <?= (int) $uid ?>;
        assignJob(assignData.id, assignData.title, assignData.department_id, assignData.collab_dept_ids || '');
        <?php if ($role === 'teamlead'): ?>
        // Pre-select current user as Team Lead
        setTimeout(function() {
            const tlSelect = document.getElementById('assignTeamLeadSelect');
            if (tlSelect && tlSelect.querySelector('option[value="' + uid + '"]')) {
                tlSelect.value = uid;
            }
        }, 100);
        <?php endif; ?>
        // Clear assign from URL to prevent re-opening on refresh
        if (window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.delete('assign');
            window.history.replaceState({}, '', url.toString());
        }
    });
    <?php endif; ?>

    document.getElementById('jobForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('jobSaveBtn');
        btn.innerHTML = '<span class="spinner"></span>'; btn.disabled = true;

        const formData = new FormData(this);
        const res = await fetch('<?= BASE_URL ?>/modules/jobs.php', {
            method: 'POST',
            body: formData
        }).then(r => r.json());

        if (res.success) {
            showToast('Requirement saved!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Failed.', 'danger');
            btn.innerHTML = '<i class="bi bi-check2"></i> Save Requirement'; btn.disabled = false;
        }
    });

    document.getElementById('assignForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('assignBtn');
        btn.innerHTML = '<span class="spinner"></span>'; btn.disabled = true;
        const res = await atsRequest('<?= BASE_URL ?>/modules/jobs.php', Object.fromEntries(new FormData(this)));
        if (res.success) { showToast('Team assigned successfully!', 'success'); setTimeout(() => window.location.reload(), 1000); }
        else { showToast(res.message || 'Failed.', 'danger'); btn.innerHTML = '<i class="bi bi-check2"></i> Assign'; btn.disabled = false; }
    });
    function openAddJobModal() {
        document.getElementById('jobForm').reset();
        $('#addJobDepts').val(null).trigger('change');
        document.getElementById('add_job_agreement_file').innerHTML = ''; // Clear attachment link
        openModal('addJobModal');
    }

    function viewJD(data) {
        document.getElementById('jdModalTitle').textContent = data.title;
        let html = `
            <div style="margin-bottom:15px;">
                <label style="font-weight:700;color:var(--primary);display:block;margin-bottom:5px;">DESCRIPTION</label>
                <div style="white-space:pre-wrap;font-size:13.5px;">${data.desc || 'No description provided.'}</div>
            </div>
            ${data.req ? `
            <div style="margin-bottom:15px;">
                <label style="font-weight:700;color:var(--primary);display:block;margin-bottom:5px;">REQUIREMENTS</label>
                <div style="white-space:pre-wrap;font-size:13.5px;">${data.req}</div>
            </div>` : ''}
        `;

        if (data.qualification || data.specialization || data.exp || data.skills) {
            html += `
                <div style="background:#f8fafc; padding:12px; border-radius:6px; border:1px solid #e2e8f0; margin-top:15px;">
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; font-size:13px;">
                        ${data.qualification ? `<div><strong>Qualification:</strong> ${data.qualification}</div>` : ''}
                        ${data.specialization ? `<div><strong>Specialization:</strong> ${data.specialization}</div>` : ''}
                        ${data.exp ? `<div style="grid-column: span 2;"><strong>Experience:</strong> ${data.exp}</div>` : ''}
                        ${data.skills ? `<div style="grid-column: span 2;"><strong>Skills:</strong> ${data.skills}</div>` : ''}
                    </div>
                </div>
            `;
        }
        
        document.getElementById('jdBody').innerHTML = html;
        openModal('jdModal');
    }
</script>

<!-- JD Modal -->
<div class="modal-overlay" id="jdModal">
    <div class="modal-box" style="max-width:600px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-file-earmark-text" style="color:var(--primary);"></i> <span
                    id="jdModalTitle">Job Description</span></h3>
            <button class="btn-close" onclick="closeModal('jdModal')">✕</button>
        </div>
        <div class="modal-body" id="jdBody" style="max-height:450px;overflow-y:auto;">
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="closeModal('jdModal')">Close</button>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>