<?php
/**
 * Client Requirements Page
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['client', 'admin', 'bde']);

$role = strtolower(get_session_role());
$GLOBALS['page_title'] = $role === 'bde' ? 'Client Requirements' : 'My Requirements';
$GLOBALS['breadcrumb'] = $role === 'bde' ? 'Business Development » Client Requirements' : 'Client » Requirements';

$db = Database::get();
$uid = get_session_user_id();

// Handle different roles
// Handle different roles
if ($role === 'client') {
    $client_id = $_SESSION['client_id'] ?? 0;
    if (!$client_id) {
        $stmt = $db->prepare("SELECT client_id FROM users WHERE id = ?");
        $stmt->execute([$uid]);
        $client_id = $stmt->fetchColumn();
    }
    if (!$client_id) {
        $client_id = $db->query("SELECT id FROM clients LIMIT 1")->fetchColumn();
    }

    if (!$client_id) {
        die("Unauthorized: No client association found.");
    }

    // Clients see ONLY their own requirements (is_requirement = 1)
    $where = ["j.created_by = ?", "j.is_requirement = 1"];
    $params = [$uid];
} elseif ($role === 'bde') {
    // BDE sees requirements (is_requirement = 1) for all their clients
    $where = ["EXISTS (SELECT 1 FROM clients c WHERE c.id = j.client_id AND c.bde_id = ?)", "j.is_requirement = 1"];
    $params = [$uid];
    $client_id = null; // BDE manages multiple clients
} else {
    // Admin - can filter by client_id if provided, otherwise show all requirements
    $client_id = (int) ($_GET['client_id'] ?? 0);
    if ($client_id) {
        $where = ["j.client_id = ?", "j.is_requirement = 1"];
        $params = [$client_id];
    } else {
        $where = ["j.is_requirement = 1"];
        $params = [];
    }
}

// Ensure $client_data is fetched if we have a client_id (useful for auto-population fallbacks)
if (!isset($client_data) && !empty($client_id)) {
    $stmt_c = $db->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt_c->execute([$client_id]);
    $client_data = $stmt_c->fetch();
}

$page = (int) ($_GET['page'] ?? 1);
$per_page = 10;
$search = trim($_GET['q'] ?? '');
$filter_status = $_GET['status'] ?? '';
$filter_priority = $_GET['priority'] ?? '';

if ($search) {
    $where[] = "j.title LIKE ?";
    $params[] = "%$search%";
}
if ($filter_status) {
    $where[] = "j.status = ?";
    $params[] = $filter_status;
}
if ($filter_priority) {
    $where[] = "j.priority = ?";
    $params[] = $filter_priority;
}

$where_sql = implode(" AND ", $where);

// Count total items for pagination
$count_stmt = $db->prepare("SELECT COUNT(*) FROM jobs j WHERE $where_sql");
$count_stmt->execute($params);
$total_items = (int) $count_stmt->fetchColumn();

$pagination = paginate($total_items, $per_page, $page);

// Fetch jobs
$select_fields = "j.*, d.name as dept_name";
if ($role === 'bde' || $role === 'admin') {
    $select_fields .= ", c.company_name as client_name";
}

$from_join = "FROM jobs j
    JOIN departments d ON d.id = j.department_id";
if ($role === 'bde' || $role === 'admin') {
    $from_join .= " JOIN clients c ON c.id = j.client_id";
}

$stmt = $db->prepare("
    SELECT $select_fields,
    j.is_requirement,
    j.converted_to_job_id,
    j.department_id as primary_dept_id,
    (SELECT GROUP_CONCAT(department_id) FROM job_collaborations WHERE job_id = j.id) as other_dept_ids,
    (SELECT COUNT(*) FROM candidates WHERE job_id = j.id) as candidate_count,
    (SELECT COUNT(*) FROM candidates WHERE job_id = j.id AND overall_status = 'joined') as joined_count,
    (SELECT title FROM jobs WHERE id = j.converted_to_job_id) as converted_job_title
    $from_join
    WHERE $where_sql
    ORDER BY j.created_at DESC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$requirements = $stmt->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><?= $role === 'bde' ? 'Client Requirements 📋' : 'My Hiring Requirements 📋' ?></div>
        <div class="page-header-sub"><?= $role === 'bde' ? 'Track requirements and progress for all your clients.' : 'Manage and track the progress of your open positions.' ?></div>
    </div>
    <?php if ($role === 'client'): ?>
        <div style="display:flex;gap:12px;align-items:center;">
            <button class="btn btn-primary" onclick="openPostModal()">
                <i class="bi bi-patch-plus"></i> Post New Requirement
            </button>
        </div>
    <?php elseif ($role === 'bde'): ?>
        <div style="display:flex;gap:12px;align-items:center;">
            <button class="btn btn-primary" onclick="openModal('bdeJobModal')">
                <i class="bi bi-briefcase"></i> Post New Job
            </button>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="filter-bar">
        <form method="GET" style="display:contents;">
            <div class="search-input-wrap">
                <i class="bi bi-search search-icon"></i>
                <input type="text" name="q" class="form-control" placeholder="Search positions..."
                    value="<?= sanitize($search) ?>">
            </div>
            <select name="status" class="form-control form-select" style="width:150px;">
                <option value="">All Status</option>
                <option value="open" <?= $filter_status === 'open' ? 'selected' : '' ?>>Open</option>
                <option value="closed" <?= $filter_status === 'closed' ? 'selected' : '' ?>>Closed</option>
            </select>
            <select name="priority" class="form-control form-select" style="width:150px;">
                <option value="">All Priorities</option>
                <option value="urgent" <?= $filter_priority === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                <option value="high" <?= $filter_priority === 'high' ? 'selected' : '' ?>>High</option>
                <option value="medium" <?= $filter_priority === 'medium' ? 'selected' : '' ?>>Medium</option>
                <option value="low" <?= $filter_priority === 'low' ? 'selected' : '' ?>>Low</option>
            </select>
            <button type="submit" class="btn btn-primary"><i class="bi bi-filter"></i> Filter</button>
            <a href="client-requirements.php" class="btn btn-outline"><i class="bi bi-x"></i> Clear</a>
        </form>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($requirements)): ?>
            <div style="padding:60px; text-align:center; color:var(--text-muted);">
                <i class="bi bi-briefcase" style="font-size:48px; display:block; margin-bottom:15px; opacity:0.3;"></i>
                <h4>No requirements found</h4>
                <p>You haven't posted any hiring requirements yet.</p>
            </div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Position Details</th>
                        <?php if ($role === 'bde'): ?>
                            <th>Client</th>
                        <?php endif; ?>
                        <th>Department</th>
                        <th>Priority</th>
                        <th style="text-align:center;">Applicants</th>
                        <th>Fulfillment</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requirements as $req): ?>
                        <tr>
                            <td>
                                <div style="font-weight:700; color:var(--dark);">
                                    <?= sanitize($req['title']) ?>
                                </div>
                                <div style="font-size:11px; color:var(--text-muted);">
                                    Posted:
                                    <?= format_date($req['created_at']) ?>
                                </div>
                            </td>
                            <?php if ($role === 'bde'): ?>
                                <td style="font-size:13px; font-weight:600;">
                                    <?= sanitize($req['client_name'] ?? 'N/A') ?>
                                </td>
                            <?php endif; ?>
                            <td style="font-size:13px;">
                                <?= sanitize($req['dept_name']) ?>
                            </td>
                            <td>
                                <?= get_priority_badge($req['priority']) ?>
                            </td>
                            <td style="text-align:center;">
                                <div style="font-size:16px; font-weight:800; color:var(--primary);">
                                    <?= $req['candidate_count'] ?>
                                </div>
                                <div style="font-size:9px; text-transform:uppercase; color:var(--text-muted); font-weight:600;">
                                    Shortlisted</div>
                            </td>
                            <td style="min-width:140px;">
                                <div style="font-size:11px; margin-bottom:4px; display:flex; justify-content:space-between;">
                                    <span>
                                        <?= $req['joined_count'] ?>/
                                        <?= $req['openings'] ?> Hired
                                    </span>
                                    <span>
                                        <?= round(($req['joined_count'] / $req['openings']) * 100) ?>%
                                    </span>
                                </div>
                                <div style="height:6px; background:#e2e8f0; border-radius:10px; overflow:hidden;">
                                    <div
                                        style="height:100%; width:<?= ($req['joined_count'] / $req['openings']) * 100 ?>%; background:var(--success); border-radius:10px;">
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($req['converted_to_job_id']): ?>
                                    <span class="badge" style="background:#dcfce7; color:#166534;">
                                        CONVERTED
                                    </span>
                                <?php else: ?>
                                    <span class="badge"
                                        style="background:<?= $req['status'] === 'requirement' ? '#fef3c7' : ($req['status'] === 'open' ? '#dcfce7' : '#f1f5f9') ?>; color:<?= $req['status'] === 'requirement' ? '#92400e' : ($req['status'] === 'open' ? '#166534' : '#475569') ?>;">
                                        <?= strtoupper($req['status'] === 'requirement' ? 'REQUIREMENT' : $req['status']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <button class="btn btn-sm btn-outline btn-icon view-requirement-btn" 
                                        data-req="<?= htmlspecialchars(json_encode($req), ENT_QUOTES, 'UTF-8') ?>" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                    <?php if ($role === 'client' || $role === 'admin'): ?>
                                        <button class="btn btn-sm btn-outline btn-icon edit-requirement-btn" 
                                            data-req="<?= htmlspecialchars(json_encode($req), ENT_QUOTES, 'UTF-8') ?>" title="Edit Requirement">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if (!empty($req['converted_to_job_id'])): ?>
                                        <a href="<?= BASE_URL ?>/pages/jobs.php?id=<?= $req['converted_to_job_id'] ?>"
                                            class="btn btn-sm btn-success btn-icon" title="View Job (Already Converted)">
                                            <i class="bi bi-check-circle"></i>
                                        </a>
                                    <?php else: ?>
                                        
                                        <?php if ($role === 'bde' || $role === 'admin'): ?>
                                            <button class="btn btn-sm btn-primary btn-icon convert-requirement-btn" 
                                                data-req-id="<?= $req['id'] ?>"
                                                data-title="<?= htmlspecialchars($req['title'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-client-id="<?= $req['client_id'] ?? 0 ?>"
                                                data-dept-ids="<?= $req['primary_dept_id'] . ($req['other_dept_ids'] ? ',' . $req['other_dept_ids'] : '') ?>"
                                                data-description="<?= htmlspecialchars($req['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-requirements="<?= htmlspecialchars($req['requirements'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-priority="<?= htmlspecialchars($req['priority'] ?? 'medium', ENT_QUOTES, 'UTF-8') ?>"
                                                data-openings="<?= $req['openings'] ?? 1 ?>"
                                                data-website="<?= htmlspecialchars($req['company_website'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-industry="<?= htmlspecialchars($req['industry'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-primary-contact="<?= htmlspecialchars($req['primary_contact_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-primary-number="<?= htmlspecialchars($req['primary_contact_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-primary-mail="<?= htmlspecialchars($req['primary_mail_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-landline="<?= htmlspecialchars($req['landline_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-secondary-contact="<?= htmlspecialchars($req['secondary_contact_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-secondary-number="<?= htmlspecialchars($req['secondary_contact_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-secondary-mail="<?= htmlspecialchars($req['secondary_mail_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-year-establish="<?= htmlspecialchars($req['year_established'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-agreement-type="<?= htmlspecialchars($req['type_of_agreement'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-auth-capital="<?= htmlspecialchars($req['authorized_capital'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-paid-capital="<?= htmlspecialchars($req['paid_capital'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-gst-number="<?= htmlspecialchars($req['client_gst_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-charges="<?= htmlspecialchars($req['charges'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-replacement="<?= htmlspecialchars($req['replacement'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-payment-duration="<?= htmlspecialchars($req['payment_duration'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-address="<?= htmlspecialchars($req['client_address'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-qualification="<?= htmlspecialchars($req['qualification'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-specialization="<?= htmlspecialchars($req['specialization'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-experience-desc="<?= htmlspecialchars($req['experience_desc'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-salary-fresher="<?= htmlspecialchars($req['salary_fresher'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-salary-experience="<?= htmlspecialchars($req['salary_experience'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-gender="<?= htmlspecialchars($req['gender'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-age-limit="<?= htmlspecialchars($req['age_limit'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-required-skills="<?= htmlspecialchars($req['required_skills'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-interview-mode="<?= htmlspecialchars($req['interview_mode'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-interview-rounds="<?= htmlspecialchars($req['interview_rounds'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-selection-ratio="<?= htmlspecialchars($req['selection_ratio'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-jd-date="<?= htmlspecialchars($req['jd_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-agreement-date="<?= htmlspecialchars($req['date_of_agreement'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-gst-percent="<?= htmlspecialchars($req['client_gst'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-tds-percent="<?= htmlspecialchars($req['client_tds'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-primary-lang="<?= htmlspecialchars($req['primary_language_priority'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-secondary-lang="<?= htmlspecialchars($req['secondary_language_priority'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-client-type="<?= htmlspecialchars($req['client_type'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-year-establish="<?= htmlspecialchars($req['year_established'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-landline="<?= htmlspecialchars($req['landline_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-secondary-contact="<?= htmlspecialchars($req['secondary_contact_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-secondary-number="<?= htmlspecialchars($req['secondary_contact_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-secondary-mail="<?= htmlspecialchars($req['secondary_mail_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                title="Convert Requirement to Job">
                                                <i class="bi bi-briefcase"></i>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($role === 'admin'): ?>
                                             <button class="btn btn-sm btn-danger btn-icon" 
                                                onclick="deleteRequirement(<?= $req['id'] ?>)" title="Delete Requirement">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?= render_pagination($pagination['total_pages'], $pagination['page'], $_GET) ?>
        <?php endif; ?>
    </div>
</div>

<!-- Post Requirement Modal (Only for Clients) -->
<?php if (($role === 'client' && $client_id) || $role === 'admin'): ?>
<style>
    .modal-tabs { display: flex; border-bottom: 2px solid #e2e8f0; margin-bottom: 20px; gap: 20px; }
    .modal-tab { padding: 10px 5px; cursor: pointer; font-weight: 600; color: #64748b; border-bottom: 2px solid transparent; transition: all 0.2s; }
    .modal-tab.active { color: var(--primary); border-bottom-color: var(--primary); }
    .tab-content { display: none; padding: 5px; }
    .tab-content.active { display: block; animation: fadeIn 0.3s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div class="modal-overlay" id="addJobModal">
    <div class="modal-box" style="max-width:850px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-patch-plus"></i> Post Requirement</h3>
            <button class="btn-close" onclick="closeModal('addJobModal')">✕</button>
        </div>
        <form id="clientJobForm" enctype="multipart/form-data">
            <input type="hidden" name="action" id="clientJobAction" value="create">
            <input type="hidden" name="id" id="clientJobId" value="">
            
            <div class="modal-tabs" style="margin: 0 25px; margin-top: 15px;">
                <div class="modal-tab active" data-tab="basic">Basic Details</div>
                <div class="modal-tab" data-tab="req">Requirements & Process</div>
                <div class="modal-tab" data-tab="company">Company Info</div>
                <div class="modal-tab" data-tab="legal">Legal & Finance</div>
                <div class="modal-tab" data-tab="pricing">Status & Pricing</div>
            </div>

            <div class="modal-body" style="max-height: 70vh; overflow-y: auto; padding-top: 5px;">
                <!-- Tab 1: Basic Details -->
                <div class="tab-content active" id="tab-basic">
                    <div class="grid-2">
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Requirement Title / Position Name *</label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g. Senior Software Engineer">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Client ID (Readonly)</label>
                            <input type="text" name="client_id" id="clientJobClientId" value="<?= $client_id ?>" class="form-control" readonly style="background: #f1f5f9;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Client Name (Readonly)</label>
                            <input type="text" id="clientJobClientName" value="<?= sanitize($client_data['company_name'] ?? '') ?>" class="form-control" readonly style="background: #f1f5f9;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Target Department *</label>
                            <select name="department_id" class="form-control form-select" required>
                                <option value="">— Select Department —</option>
                                <?php
                                $depts = $db->query("SELECT id, name FROM departments WHERE is_active=1")->fetchAll();
                                foreach ($depts as $d) echo "<option value='{$d['id']}'>{$d['name']}</option>";
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Hiring Urgency</label>
                            <select name="priority" class="form-control form-select">
                                <option value="medium">Standard (2-4 weeks)</option>
                                <option value="high">High (1-2 weeks)</option>
                                <option value="urgent">Critical (ASAP)</option>
                                <option value="low">Low Priority</option>
                            </select>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Requirement Brief / Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Briefly describe the role and expectations..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Requirements & Process -->
                <div class="tab-content" id="tab-req">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Qualification</label>
                            <input type="text" name="qualification" value="<?= sanitize($client_data['qualification'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Specialization</label>
                            <input type="text" name="specialization" value="<?= sanitize($client_data['specialization'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Experience</label>
                            <input type="text" name="experience_desc" value="<?= sanitize($client_data['experience_desc'] ?? '') ?>" class="form-control" placeholder="e.g. 2-5 Years in PHP">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Salary for Fresher</label>
                            <input type="text" name="salary_fresher" value="<?= sanitize($client_data['salary_fresher'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Salary for Experience</label>
                            <input type="text" name="salary_experience" value="<?= sanitize($client_data['salary_experience'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-control form-select">
                                <option value="" <?= ($client_data['gender'] ?? '') === '' ? 'selected' : '' ?>>Any</option>
                                <option value="Male" <?= ($client_data['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= ($client_data['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                                <option value="Other" <?= ($client_data['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Age Limit</label>
                            <input type="text" name="age_limit" value="<?= sanitize($client_data['age_limit'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Required Skills</label>
                            <textarea name="required_skills" class="form-control" rows="2"><?= sanitize($client_data['required_skills'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Interview Mode</label>
                            <input type="text" name="interview_mode" value="<?= sanitize($client_data['interview_mode'] ?? '') ?>" class="form-control" placeholder="e.g. Face to Face / Online">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Rounds of Interview</label>
                            <input type="text" name="interview_rounds" value="<?= sanitize($client_data['interview_rounds'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Selection Ratio</label>
                            <input type="text" name="selection_ratio" value="<?= sanitize($client_data['selection_ratio'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Date of the JD</label>
                            <input type="date" name="jd_date" value="<?= sanitize($client_data['jd_date'] ?? '') ?>" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="tab-content" id="tab-company">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Company Website</label>
                            <input type="url" name="company_website" value="<?= sanitize($client_data['company_website'] ?? '') ?>" class="form-control" placeholder="https://example.com">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Industry</label>
                            <input type="text" name="industry" value="<?= sanitize($client_data['industry'] ?? '') ?>" class="form-control" placeholder="e.g. FinTech, Healthcare">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Primary Contact Name</label>
                            <input type="text" name="primary_contact_name" value="<?= sanitize($client_data['contact_person'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Primary Contact Number</label>
                            <input type="text" name="primary_contact_number" value="<?= sanitize($client_data['phone'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Primary Mail ID</label>
                            <input type="email" name="primary_mail_id" value="<?= sanitize($client_data['email'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Landline Number</label>
                            <input type="text" name="landline_number" value="<?= sanitize($client_data['landline_number'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Contact Name</label>
                            <input type="text" name="secondary_contact_name" value="<?= sanitize($client_data['secondary_contact_name'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Contact Number</label>
                            <input type="text" name="secondary_contact_number" value="<?= sanitize($client_data['secondary_contact_number'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Mail Id</label>
                            <input type="email" name="secondary_mail_id" value="<?= sanitize($client_data['secondary_mail_id'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Year of Establishment</label>
                            <input type="text" name="year_established" value="<?= sanitize($client_data['year_established'] ?? '') ?>" class="form-control" placeholder="e.g. 2010">
                        </div>
                    </div>
                </div>

                <!-- Tab 3: Legal & Finance -->
                <div class="tab-content" id="tab-legal">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Agreement Attachment</label>
                            <input type="file" name="agreement_attachment" class="form-control">
                            <div id="current_agreement_file" style="margin-top: 5px;"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Date of Agreement</label>
                            <input type="date" name="date_of_agreement" value="<?= sanitize($client_data['date_of_agreement'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Type of Agreement</label>
                            <input type="text" name="type_of_agreement" value="<?= sanitize($client_data['type_of_agreement'] ?? '') ?>" class="form-control" placeholder="e.g. MSA, SOW">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Authorized Capital</label>
                            <input type="text" name="authorized_capital" value="<?= sanitize($client_data['authorized_capital'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Paid Capital</label>
                            <input type="text" name="paid_capital" value="<?= sanitize($client_data['paid_capital'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">GST Number</label>
                            <input type="text" name="client_gst_number" value="<?= sanitize($client_data['client_gst_number'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Client GST (%)</label>
                            <input type="text" name="client_gst" value="<?= sanitize($client_data['client_gst'] ?? '') ?>" class="form-control" placeholder="e.g. 18%">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Client TDS (%)</label>
                            <input type="text" name="client_tds" value="<?= sanitize($client_data['client_tds'] ?? '') ?>" class="form-control" placeholder="e.g. 2%">
                        </div>
                    </div>
                </div>

                <!-- Tab 4: Status & Pricing -->
                <div class="tab-content" id="tab-pricing">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Primary Language Known (Priority)</label>
                            <input type="text" name="primary_language_priority" value="<?= sanitize($client_data['primary_language_priority'] ?? '') ?>" class="form-control" placeholder="e.g. Hindi, English">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Language Known (Priority)</label>
                            <input type="text" name="secondary_language_priority" value="<?= sanitize($client_data['secondary_language_priority'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Client Type</label>
                            <input type="text" name="client_type" value="<?= sanitize($client_data['client_type'] ?? '') ?>" class="form-control" placeholder="e.g. Private Limited, MNC">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Charges / Commission</label>
                            <input type="text" name="charges" value="<?= sanitize($client_data['charges'] ?? '') ?>" class="form-control" placeholder="e.g. 8.33%">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Replacement Clause</label>
                            <input type="text" name="replacement" value="<?= sanitize($client_data['replacement'] ?? '') ?>" class="form-control" placeholder="e.g. 3 Months">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Duration of Payment</label>
                            <input type="text" name="payment_duration" value="<?= sanitize($client_data['payment_duration'] ?? '') ?>" class="form-control" placeholder="e.g. 30 Days">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Address</label>
                            <textarea name="client_address" class="form-control" rows="2" placeholder="Full company address..."><?= sanitize($client_data['address'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Requirement Status</label>
                            <select name="status" class="form-control form-select" disabled style="background: #f1f5f9;">
                                <option value="requirement" selected>Requirement (Draft)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addJobModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveBtn">Submit Requirement</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Tab functionality
    document.querySelectorAll('.modal-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.modal-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            tab.classList.add('active');
            document.getElementById('tab-' + tab.dataset.tab).classList.add('active');
        });
    });

    document.getElementById('clientJobForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('saveBtn');
        const originalBtnText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner"></span> Processing...'; btn.disabled = true;

        const formData = new FormData(this);
        
        try {
            const response = await fetch('<?= BASE_URL ?>/modules/jobs.php', {
                method: 'POST',
                body: formData
            });
            const res = await response.json();
            
            if (res.success) {
                showToast(res.message || 'Success!', 'success');
                setTimeout(() => window.location.reload(), 1500);
            } else {
                showToast(res.message || 'Error occurred.', 'danger');
                btn.innerHTML = originalBtnText; btn.disabled = false;
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('An unexpected error occurred.', 'danger');
            btn.innerHTML = originalBtnText; btn.disabled = false;
        }
    });

    function editRequirement(data) {
        document.getElementById('clientJobAction').value = 'update';
        document.getElementById('clientJobId').value = data.id;
        
        // Populate fields
        const f = document.getElementById('clientJobForm');
        f.title.value = data.title;
        if (data.client_id) f.client_id.value = data.client_id;
        if (data.client_name) document.getElementById('clientJobClientName').value = data.client_name;
        f.department_id.value = data.department_id;
        f.priority.value = data.priority;
        f.description.value = data.description || '';
        
        // Requirements & Process (Added missing fields)
        f.qualification.value = data.qualification || '<?= sanitize($client_data['qualification'] ?? '') ?>';
        f.specialization.value = data.specialization || '<?= sanitize($client_data['specialization'] ?? '') ?>';
        f.experience_desc.value = data.experience_desc || '<?= sanitize($client_data['experience_desc'] ?? '') ?>';
        f.salary_fresher.value = data.salary_fresher || '<?= sanitize($client_data['salary_fresher'] ?? '') ?>';
        f.salary_experience.value = data.salary_experience || '<?= sanitize($client_data['salary_experience'] ?? '') ?>';
        f.gender.value = data.gender || '<?= sanitize($client_data['gender'] ?? '') ?>';
        f.age_limit.value = data.age_limit || '<?= sanitize($client_data['age_limit'] ?? '') ?>';
        f.required_skills.value = data.required_skills || '<?= sanitize($client_data['required_skills'] ?? '') ?>';
        f.interview_mode.value = data.interview_mode || '<?= sanitize($client_data['interview_mode'] ?? '') ?>';
        f.interview_rounds.value = data.interview_rounds || '<?= sanitize($client_data['interview_rounds'] ?? '') ?>';
        f.selection_ratio.value = data.selection_ratio || '<?= sanitize($client_data['selection_ratio'] ?? '') ?>';
        f.jd_date.value = data.jd_date || '<?= sanitize($client_data['jd_date'] ?? '') ?>';

        // Company info with fallback to profile data
        f.company_website.value = data.company_website || '<?= sanitize($client_data['company_website'] ?? '') ?>';
        f.industry.value = data.industry || '<?= sanitize($client_data['industry'] ?? '') ?>';
        f.primary_contact_name.value = data.primary_contact_name || '<?= sanitize($client_data['contact_person'] ?? '') ?>';
        f.primary_contact_number.value = data.primary_contact_number || '<?= sanitize($client_data['phone'] ?? '') ?>';
        f.primary_mail_id.value = data.primary_mail_id || '<?= sanitize($client_data['email'] ?? '') ?>';
        f.landline_number.value = data.landline_number || '<?= sanitize($client_data['landline_number'] ?? '') ?>';
        f.secondary_contact_name.value = data.secondary_contact_name || '<?= sanitize($client_data['secondary_contact_name'] ?? '') ?>';
        f.secondary_contact_number.value = data.secondary_contact_number || '<?= sanitize($client_data['secondary_contact_number'] ?? '') ?>';
        f.secondary_mail_id.value = data.secondary_mail_id || '<?= sanitize($client_data['secondary_mail_id'] ?? '') ?>';
        f.year_established.value = data.year_established || '<?= sanitize($client_data['year_established'] ?? '') ?>';
        
        // Legal & Finance
        f.date_of_agreement.value = data.date_of_agreement || '<?= sanitize($client_data['date_of_agreement'] ?? '') ?>';
        f.type_of_agreement.value = data.type_of_agreement || '<?= sanitize($client_data['type_of_agreement'] ?? '') ?>';
        f.authorized_capital.value = data.authorized_capital || '<?= sanitize($client_data['authorized_capital'] ?? '') ?>';
        f.paid_capital.value = data.paid_capital || '<?= sanitize($client_data['paid_capital'] ?? '') ?>';
        f.client_gst_number.value = data.client_gst_number || '<?= sanitize($client_data['client_gst_number'] ?? '') ?>';
        f.client_gst.value = data.client_gst || '<?= sanitize($client_data['client_gst'] ?? '') ?>';
        f.client_tds.value = data.client_tds || '<?= sanitize($client_data['client_tds'] ?? '') ?>';
        
        // Commercials
        f.primary_language_priority.value = data.primary_language_priority || '<?= sanitize($client_data['primary_language_priority'] ?? '') ?>';
        f.secondary_language_priority.value = data.secondary_language_priority || '<?= sanitize($client_data['secondary_language_priority'] ?? '') ?>';
        f.client_type.value = data.client_type || '<?= sanitize($client_data['client_type'] ?? '') ?>';
        f.charges.value = data.charges || '<?= sanitize($client_data['charges'] ?? '') ?>';
        f.replacement.value = data.replacement || '<?= sanitize($client_data['replacement'] ?? '') ?>';
        f.payment_duration.value = data.payment_duration || '<?= sanitize($client_data['payment_duration'] ?? '') ?>';
        f.client_address.value = data.client_address || '<?= sanitize($client_data['address'] ?? '') ?>';

        // Show existing attachment
        const attachmentDiv = document.getElementById('current_agreement_file');
        if (data.agreement_attachment) {
            attachmentDiv.innerHTML = `<a href="<?= BASE_URL ?>/${data.agreement_attachment}" target="_blank" class="badge badge-info"><i class="bi bi-file-earmark-text"></i> View Current Attachment</a>`;
        } else {
            attachmentDiv.innerHTML = '';
        }

        document.querySelector('#addJobModal .modal-title').innerHTML = '<i class="bi bi-pencil"></i> Edit Requirement';
        document.getElementById('saveBtn').innerText = 'Update Requirement';
        
        openModal('addJobModal');
    }

    async function deleteRequirement(id) {
        if (!confirm('Are you sure you want to delete this requirement? This action cannot be undone.')) return;
        
        try {
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', id);
            
            const response = await fetch('<?= BASE_URL ?>/modules/jobs.php', {
                method: 'POST',
                body: formData
            });
            const res = await response.json();
            if (res.success) {
                showToast(res.message, 'success');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showToast(res.message, 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Error deleting requirement', 'danger');
        }
    }

    // Reset form for "Post New"
    function openPostModal() {
        document.getElementById('clientJobAction').value = 'create';
        document.getElementById('clientJobId').value = '';
        document.getElementById('clientJobForm').reset();
        document.querySelector('#addJobModal .modal-title').innerHTML = '<i class="bi bi-patch-plus"></i> Post Requirement';
        document.getElementById('saveBtn').innerText = 'Submit Requirement';
        document.getElementById('current_agreement_file').innerHTML = ''; // Clear attachment link
        openModal('addJobModal');
    }
</script>
<?php endif; ?>

<!-- BDE Job Posting Modal (For BDE and Admin) -->
<?php if ($role === 'bde' || $role === 'admin'): ?>
    <?php
    // Get BDE's clients and departments for the modal
    if ($role === 'admin') {
        $bde_clients = $db->query("SELECT id, company_name FROM clients WHERE status = 'active' ORDER BY company_name")->fetchAll();
    } else {
        $stmt_bc = $db->prepare("SELECT id, company_name FROM clients WHERE bde_id = ? AND status = 'active' ORDER BY company_name");
        $stmt_bc->execute([$uid]);
        $bde_clients = $stmt_bc->fetchAll();
    }
    
    $all_depts = $db->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
    ?>
    <style>
        .bde-modal-tabs { display: flex; border-bottom: 2px solid #e2e8f0; margin-bottom: 20px; gap: 20px; }
        .bde-modal-tab { padding: 10px 5px; cursor: pointer; font-weight: 600; color: #64748b; border-bottom: 2px solid transparent; transition: all 0.2s; }
        .bde-modal-tab.active { color: var(--primary); border-bottom-color: var(--primary); }
        .bde-tab-content { display: none; padding: 5px; }
        .bde-tab-content.active { display: block; }
    </style>

    <div class="modal-overlay" id="bdeJobModal">
        <div class="modal-box" style="max-width:850px;">
            <div class="modal-header">
                <h3 class="modal-title"><i class="bi bi-briefcase" style="color:var(--primary);"></i> Post New Job</h3>
                <button class="btn-close" onclick="closeModal('bdeJobModal')">✕</button>
            </div>
            <form id="bdeJobForm">
                <input type="hidden" name="action" id="bdeJobAction" value="create">
                <input type="hidden" name="requirement_id" id="bdeJobRequirementId" value="">
                
                <div class="bde-modal-tabs" style="margin: 0 25px; margin-top: 15px;">
                    <div class="bde-modal-tab active" data-tab="job-basic">Job Details</div>
                    <div class="bde-modal-tab" data-tab="job-req">Requirements & Process</div>
                    <div class="bde-modal-tab" data-tab="job-client">Client Info</div>
                    <div class="bde-modal-tab" data-tab="job-legal">Legal & Finance</div>
                </div>

                <div class="modal-body" style="max-height: 70vh; overflow-y: auto; padding-top: 5px;">
                    <!-- Tab 1: Job Details -->
                    <div class="bde-tab-content active" id="bde-tab-job-basic">
                        <div class="grid-2">
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Job Role / Designation *</label>
                                <input type="text" name="title" id="bdeJobTitle" class="form-control" required placeholder="e.g. Senior PHP Developer">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client *</label>
                                <select name="client_id" id="bdeJobClientId" class="form-control form-select" required>
                                    <option value="">— Select Client —</option>
                                    <?php foreach ($bde_clients as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= sanitize($c['company_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Managing Departments (Multi) *</label>
                                <select name="department_ids[]" id="bdeJobDepts" class="form-control select2" multiple required style="width:100%;">
                                    <?php foreach ($all_depts as $d): ?>
                                        <option value="<?= $d['id'] ?>"><?= sanitize($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" id="bdeJobLocation" class="form-control" placeholder="City / Remote">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Openings</label>
                                <input type="number" name="openings" id="bdeJobOpenings" class="form-control" value="1" min="1">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Priority</label>
                                <select name="priority" id="bdeJobPriority" class="form-control form-select">
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deadline</label>
                                <input type="date" name="deadline" id="bdeJobDeadline" class="form-control">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Job Description</label>
                                <textarea name="description" id="bdeJobDescription" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Tab: Requirements & Process -->
                    <div class="bde-tab-content" id="bde-tab-job-req">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Qualification</label>
                                <input type="text" name="qualification" id="bdeJobQualification" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Specialization</label>
                                <input type="text" name="specialization" id="bdeJobSpecialization" class="form-control">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Experience</label>
                                <input type="text" name="experience_desc" id="bdeJobExperienceDesc" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Salary for Fresher</label>
                                <input type="text" name="salary_fresher" id="bdeJobSalaryFresher" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Salary for Experience</label>
                                <input type="text" name="salary_experience" id="bdeJobSalaryExperience" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Gender</label>
                                <select name="gender" id="bdeJobGender" class="form-control form-select">
                                    <option value="">Any</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Age Limit</label>
                                <input type="text" name="age_limit" id="bdeJobAgeLimit" class="form-control">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Required Skills</label>
                                <textarea name="required_skills" id="bdeJobRequiredSkills" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Interview Mode</label>
                                <input type="text" name="interview_mode" id="bdeJobInterviewMode" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Rounds of Interview</label>
                                <input type="text" name="interview_rounds" id="bdeJobInterviewRounds" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Selection Ratio</label>
                                <input type="text" name="selection_ratio" id="bdeJobSelectionRatio" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Date of the JD</label>
                                <input type="date" name="jd_date" id="bdeJobJDDate" class="form-control">
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Client Info (Carry over from Requirement) -->
                    <div class="bde-tab-content" id="bde-tab-job-client">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Company Website</label>
                                <input type="text" name="company_website" id="bdeJobWebsite" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Industry</label>
                                <input type="text" name="industry" id="bdeJobIndustry" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Contact</label>
                                <input type="text" name="primary_contact_name" id="bdeJobPrimaryContact" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Number</label>
                                <input type="text" name="primary_contact_number" id="bdeJobPrimaryNumber" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Mail</label>
                                <input type="text" name="primary_mail_id" id="bdeJobPrimaryMail" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Landline Number</label>
                                <input type="text" name="landline_number" id="bdeJobLandline" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Contact Name</label>
                                <input type="text" name="secondary_contact_name" id="bdeJobSecondaryContact" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Contact Number</label>
                                <input type="text" name="secondary_contact_number" id="bdeJobSecondaryNumber" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Mail ID</label>
                                <input type="email" name="secondary_mail_id" id="bdeJobSecondaryMail" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Primary Language Know (Priority)</label>
                                <input type="text" name="primary_language_priority" id="bdeJobLangP1" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Language Know (Priority)</label>
                                <input type="text" name="secondary_language_priority" id="bdeJobLangP2" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client Type</label>
                                <input type="text" name="client_type" id="bdeJobClientType" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Year Establish</label>
                                <input type="text" name="year_established" id="bdeJobYearEstablish" class="form-control">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Client Address</label>
                                <textarea name="client_address" id="bdeJobAddress" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: Legal & Finance -->
                    <div class="bde-tab-content" id="bde-tab-job-legal">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Type of Agreement</label>
                                <input type="text" name="type_of_agreement" id="bdeJobAgreementType" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Date of Agreement</label>
                                <input type="date" name="date_of_agreement" id="bdeJobAgreementDate" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Authorized Capital</label>
                                <input type="text" name="authorized_capital" id="bdeJobAuthCapital" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Paid Capital</label>
                                <input type="text" name="paid_capital" id="bdeJobPaidCapital" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">GST Number</label>
                                <input type="text" name="client_gst_number" id="bdeJobGSTNumber" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client GST (%)</label>
                                <input type="text" name="client_gst" id="bdeJobGSTPercent" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client TDS (%)</label>
                                <input type="text" name="client_tds" id="bdeJobTDSPercent" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Charges / Commission</label>
                                <input type="text" name="charges" id="bdeJobCharges" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Replacement Clause</label>
                                <input type="text" name="replacement" id="bdeJobReplacement" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Payment Duration</label>
                                <input type="text" name="payment_duration" id="bdeJobPaymentDuration" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('bdeJobModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="bdeJobSaveBtn"><i class="bi bi-check2"></i> Post Job</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Requirement Modal (Read-Only) -->
    <div class="modal-overlay" id="viewRequirementModal">
        <div class="modal-box" style="max-width:850px;">
            <div class="modal-header">
                <h3 class="modal-title"><i class="bi bi-eye" style="color:var(--primary);"></i> Requirement Details</h3>
                <button class="btn-close" onclick="closeModal('viewRequirementModal')">✕</button>
            </div>
            <div class="modal-body" style="max-height: 80vh; overflow-y: auto; padding: 25px;">
                <div class="view-section" style="margin-bottom: 25px;">
                    <h5 style="margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:10px; color:var(--primary);">Basic Info</h5>
                    <div class="grid-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Position Title</label><span id="v_title" style="font-weight:600; font-size:15px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Department</label><span id="v_department" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Priority</label><span id="v_priority" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Openings</label><span id="v_openings" style="font-size:14px;"></span></div>
                    </div>
                    <div style="margin-top:15px;">
                        <label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Description</label>
                        <div id="v_description" style="white-space:pre-wrap; background:#f8fafc; padding:12px; border-radius:8px; border:1px solid var(--border-color); margin-top:5px; font-size:13.5px; line-height:1.5;"></div>
                    </div>
                </div>

                <div class="view-section" style="margin-bottom: 25px;">
                    <h5 style="margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:10px; color:var(--primary);">Company & Contact Info</h5>
                    <div class="grid-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Website</label><span id="v_website" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Industry</label><span id="v_industry" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Primary Contact</label><span id="v_primary_contact" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Primary Email</label><span id="v_primary_mail" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Landline</label><span id="v_landline" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Establishment Year</label><span id="v_year" style="font-size:14px;"></span></div>
                    </div>
                </div>

                <div class="view-section" style="margin-bottom: 25px;">
                    <h5 style="margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:10px; color:var(--primary);">Legal & Financial</h5>
                    <div class="grid-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Agreement Type</label><span id="v_agreement_type" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Agreement Date</label><span id="v_agreement_date" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">GST Number</label><span id="v_gst_number" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">GST %</label><span id="v_gst_percent" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Authorized Capital</label><span id="v_auth_capital" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Paid-up Capital</label><span id="v_paid_capital" style="font-size:14px;"></span></div>
                    </div>
                </div>

                <div class="view-section">
                    <h5 style="margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:10px; color:var(--primary);">Commercials & Terms</h5>
                    <div class="grid-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Charges/Commission</label><span id="v_charges" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Replacement Period</label><span id="v_replacement" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Payment Duration</label><span id="v_payment" style="font-size:14px;"></span></div>
                        <div><label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Client Type</label><span id="v_client_type" style="font-size:14px;"></span></div>
                    </div>
                    <div style="margin-top:15px;">
                        <label style="font-weight:600; color:var(--text-muted); display:block; font-size:11px; text-transform:uppercase;">Company Address</label>
                        <span id="v_address" style="font-size:13.5px;"></span>
                    </div>
                    <div id="v_attachment_container" style="margin-top:20px; padding:15px; background:#eff6ff; border-radius:8px; border:1px dashed #3b82f6; text-align:center; display:none;">
                        <a href="#" id="v_attachment_link" target="_blank" class="btn btn-primary" style="padding: 8px 16px;">
                            <i class="bi bi-file-earmark-pdf"></i> View Signed Agreement
                        </a>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('viewRequirementModal')">Close</button>
            </div>
        </div>
    </div>

    <script>
        // Function to convert requirement to job
        window.convertRequirementToJob = function(reqId, data) {
            console.log('convertRequirementToJob called with:', {reqId, title: data.title});
            
            try {
                const modal = document.getElementById('bdeJobModal');
                if (!modal) return;

                // Helper to safely set value
                const setVal = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.value = val || '';
                    else console.warn(`Element with ID ${id} not found in DOM`);
                };

                // Pre-fill fields
                setVal('bdeJobAction', 'convert');
                setVal('bdeJobTitle', data.title);
                setVal('bdeJobClientId', data.clientId);
                setVal('bdeJobOpenings', data.openings || 1);
                setVal('bdeJobPriority', data.priority || 'medium');
                setVal('bdeJobDescription', data.description);
                setVal('bdeJobRequirementId', reqId);

                // Expanded fields
                setVal('bdeJobWebsite', data.website);
                setVal('bdeJobIndustry', data.industry);
                setVal('bdeJobPrimaryContact', data.primaryContact);
                setVal('bdeJobPrimaryNumber', data.primaryNumber);
                setVal('bdeJobPrimaryMail', data.primaryMail);
                setVal('bdeJobLandline', data.landline);
                setVal('bdeJobSecondaryContact', data.secondaryContact);
                setVal('bdeJobSecondaryNumber', data.secondaryNumber);
                setVal('bdeJobSecondaryMail', data.secondaryMail);
                setVal('bdeJobYearEstablish', data.yearEstablish);
                setVal('bdeJobClientType', data.clientType);
                setVal('bdeJobLangP1', data.primaryLang);
                setVal('bdeJobLangP2', data.secondaryLang);
                setVal('bdeJobLandline', data.landline);
                setVal('bdeJobAgreementType', data.agreementType);
                setVal('bdeJobAgreementDate', data.agreementDate);
                setVal('bdeJobAuthCapital', data.authCapital);
                setVal('bdeJobPaidCapital', data.paidCapital);
                setVal('bdeJobGSTNumber', data.gstNumber);
                setVal('bdeJobGSTPercent', data.gstPercent);
                setVal('bdeJobTDSPercent', data.tdsPercent);
                setVal('bdeJobCharges', data.charges);
                setVal('bdeJobReplacement', data.replacement);
                setVal('bdeJobPaymentDuration', data.paymentDuration);
                setVal('bdeJobAddress', data.address);

                // Detailed Fields
                setVal('bdeJobQualification', data.qualification);
                setVal('bdeJobSpecialization', data.specialization);
                setVal('bdeJobExperienceDesc', data.experienceDesc);
                setVal('bdeJobSalaryFresher', data.salaryFresher);
                setVal('bdeJobSalaryExperience', data.salaryExperience);
                setVal('bdeJobGender', data.gender);
                setVal('bdeJobAgeLimit', data.ageLimit);
                setVal('bdeJobRequiredSkills', data.requiredSkills);
                setVal('bdeJobInterviewMode', data.interviewMode);
                setVal('bdeJobInterviewRounds', data.interviewRounds);
                setVal('bdeJobSelectionRatio', data.selectionRatio);
                setVal('bdeJobJDDate', data.jdDate);
                
                // Update UI
                const modalTitle = document.querySelector('#bdeJobModal .modal-title');
                const submitBtn = document.getElementById('bdeJobSaveBtn');
                if (modalTitle) modalTitle.innerHTML = '<i class="bi bi-briefcase" style="color:var(--primary);"></i> Convert Requirement to Job';
                if (submitBtn) submitBtn.innerHTML = '<i class="bi bi-check2"></i> Convert to Job';
                
                // Set departments (multi)
                const deptSelect = document.getElementById('bdeJobDepts');
                if (deptSelect && typeof $ !== 'undefined' && typeof $().select2 !== 'undefined') {
                    const deptIds = data.deptIds ? data.deptIds.toString().split(',') : [];
                    $(deptSelect).val(deptIds).trigger('change');
                }
                
                openModal('bdeJobModal');
                return false;
            } catch (error) {
                console.error('Error in convertRequirementToJob:', error);
                return false;
            }
        };

        $(document).ready(function () {
            // BDE Tab functionality
            document.querySelectorAll('.bde-modal-tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    document.querySelectorAll('.bde-modal-tab').forEach(t => t.classList.remove('active'));
                    document.querySelectorAll('.bde-tab-content').forEach(c => c.classList.remove('active'));
                    tab.classList.add('active');
                    document.getElementById('bde-tab-' + tab.dataset.tab).classList.add('active');
                });
            });
            const select2Options = {
                placeholder: "— Select Department(s) —",
                allowClear: true,
                closeOnSelect: false,
                templateResult: function(state) {
                    if (!state.id) return state.text;
                    return $('<span><span class="select2-checkbox"></span>' + state.text + '</span>');
                },
                templateSelection: function(state) {
                    return state.text;
                }
            };

            // Initialize Select2 with dropdownParent to fix modal issues
            if ($('#bdeJobDepts').length && typeof $().select2 !== 'undefined') {
                const finalOptions = Object.assign({}, select2Options, { dropdownParent: $('#bdeJobModal') });
                $('#bdeJobDepts').select2(finalOptions);
            }

            // View requirement click
            $(document).on('click', '.view-requirement-btn', function(e) {
                const reqData = $(this).data('req');
                if (typeof viewRequirement === 'function') {
                    viewRequirement(reqData);
                }
            });

            // Edit requirement click
            $(document).on('click', '.edit-requirement-btn', function(e) {
                const reqData = $(this).data('req');
                if (typeof editRequirement === 'function') {
                    editRequirement(reqData);
                }
            });

            $(document).on('click', '.convert-requirement-btn', function(e) {
                e.preventDefault();
                const $btn = $(this);
                // Get all data attributes - jQuery .data() camelCases them
                const d = $btn.data();
                console.log('Convert button clicked. Req ID:', d.reqId, 'Full Data:', d);
                
                const data = {
                    title: d.title,
                    clientId: d.clientId,
                    deptIds: d.deptIds,
                    description: d.description,
                    requirements: d.requirements,
                    priority: d.priority,
                    openings: d.openings,
                    website: d.website,
                    industry: d.industry,
                    primaryContact: d.primaryContact,
                    primaryNumber: d.primaryNumber,
                    primaryMail: d.primaryMail,
                    landline: d.landline,
                    secondaryContact: d.secondaryContact,
                    secondaryNumber: d.secondaryNumber,
                    secondaryMail: d.secondaryMail,
                    yearEstablish: d.yearEstablish,
                    agreementType: d.agreementType,
                    authCapital: d.authCapital,
                    paidCapital: d.paidCapital,
                    gstNumber: d.gstNumber,
                    charges: d.charges,
                    replacement: d.replacement,
                    paymentDuration: d.paymentDuration,
                    address: d.address,
                    qualification: d.qualification,
                    specialization: d.specialization,
                    experienceDesc: d.experienceDesc,
                    salaryFresher: d.salaryFresher,
                    salaryExperience: d.salaryExperience,
                    gender: d.gender,
                    ageLimit: d.ageLimit,
                    requiredSkills: d.requiredSkills,
                    interviewMode: d.interviewMode,
                    interviewRounds: d.interviewRounds,
                    selectionRatio: d.selectionRatio,
                    jdDate: d.jdDate
                };
                convertRequirementToJob(parseInt(d.reqId), data);
                return false;
            });
        });

        // Auto-populate Job fields from Client profile in BDE Modal
        document.getElementById('bdeJobClientId')?.addEventListener('change', async function() {
            const clientId = this.value;
            if (!clientId) return;

            try {
                const res = await fetch(`<?= BASE_URL ?>/modules/clients.php?action=get&id=${clientId}`).then(r => r.json());
                if (res.success && res.data) {
                    const c = res.data;
                    
                    // Requirements & Process
                    document.getElementById('bdeJobQualification').value = c.qualification || '';
                    document.getElementById('bdeJobSpecialization').value = c.specialization || '';
                    document.getElementById('bdeJobExperienceDesc').value = c.experience_desc || '';
                    document.getElementById('bdeJobSalaryFresher').value = c.salary_fresher || '';
                    document.getElementById('bdeJobSalaryExperience').value = c.salary_experience || '';
                    document.getElementById('bdeJobGender').value = c.gender || '';
                    document.getElementById('bdeJobAgeLimit').value = c.age_limit || '';
                    document.getElementById('bdeJobRequiredSkills').value = c.required_skills || '';
                    document.getElementById('bdeJobInterviewMode').value = c.interview_mode || '';
                    document.getElementById('bdeJobInterviewRounds').value = c.interview_rounds || '';
                    document.getElementById('bdeJobSelectionRatio').value = c.selection_ratio || '';
                    document.getElementById('bdeJobJDDate').value = c.jd_date || '';

                    // Client Info
                    document.getElementById('bdeJobWebsite').value = c.company_website || '';
                    document.getElementById('bdeJobIndustry').value = c.industry || '';
                    document.getElementById('bdeJobPrimaryContact').value = c.contact_person || '';
                    document.getElementById('bdeJobPrimaryNumber').value = c.phone || '';
                    document.getElementById('bdeJobPrimaryMail').value = c.email || '';
                    document.getElementById('bdeJobSecondaryContact').value = c.secondary_contact_name || '';
                    document.getElementById('bdeJobSecondaryNumber').value = c.secondary_contact_number || '';
                    document.getElementById('bdeJobSecondaryMail').value = c.secondary_mail_id || '';
                    document.getElementById('bdeJobLandline').value = c.landline_number || '';
                    document.getElementById('bdeJobYearEstablish').value = c.year_established || '';
                    document.getElementById('bdeJobClientType').value = c.client_type || '';
                    document.getElementById('bdeJobLangP1').value = c.primary_language_priority || '';
                    document.getElementById('bdeJobLangP2').value = c.secondary_language_priority || '';
                    document.getElementById('bdeJobAddress').value = c.address || '';

                    // Legal & Finance
                    document.getElementById('bdeJobAgreementType').value = c.type_of_agreement || '';
                    document.getElementById('bdeJobAgreementDate').value = c.date_of_agreement || '';
                    document.getElementById('bdeJobAuthCapital').value = c.authorized_capital || '';
                    document.getElementById('bdeJobPaidCapital').value = c.paid_capital || '';
                    document.getElementById('bdeJobGSTNumber').value = c.client_gst_number || '';
                    document.getElementById('bdeJobGSTPercent').value = c.client_gst || '';
                    document.getElementById('bdeJobTDSPercent').value = c.client_tds || '';
                    document.getElementById('bdeJobCharges').value = c.charges || '';
                    document.getElementById('bdeJobReplacement').value = c.replacement || '';
                    document.getElementById('bdeJobPaymentDuration').value = c.payment_duration || '';
                    
                    showToast('Client details auto-populated!', 'info');
                }
            } catch (err) {
                console.error('Failed to fetch client details:', err);
            }
        });

        // Handle BDE job form submission
        document.getElementById('bdeJobForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = document.getElementById('bdeJobSaveBtn');
            const originalText = btn.innerHTML;
            const requirementId = document.getElementById('bdeJobRequirementId').value;
            
            // Determine action: convert requirement or create new job
            const action = requirementId ? 'convert_requirement' : 'create';
            document.getElementById('bdeJobAction').value = action;
            
            btn.innerHTML = '<span class="spinner"></span> ' + (action === 'convert_requirement' ? 'Converting...' : 'Posting...');
            btn.disabled = true;

            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            // If converting, add requirement_id to data
            if (action === 'convert_requirement') {
                data.action = 'convert_requirement';
                data.requirement_id = requirementId;
            }

            const res = await atsRequest('<?= BASE_URL ?>/modules/jobs.php', data);
            if (res.success) {
                showToast(res.message || (action === 'convert_requirement' ? 'Requirement converted to job successfully!' : 'Job posted successfully!'), 'success');
                setTimeout(() => window.location.reload(), 1500);
            } else {
                showToast(res.message || 'Error occurred.', 'danger');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        });
        
        // Reset form when modal closes
        document.getElementById('bdeJobModal')?.addEventListener('hidden', function() {
            document.getElementById('bdeJobForm').reset();
            document.getElementById('bdeJobRequirementId').value = '';
            document.getElementById('bdeJobAction').value = 'create';
            // Reset modal title and button
            const modalTitle = document.querySelector('#bdeJobModal .modal-title');
            const submitBtn = document.getElementById('bdeJobSaveBtn');
            if (modalTitle) modalTitle.innerHTML = '<i class="bi bi-briefcase" style="color:var(--primary);"></i> Post New Job';
            if (submitBtn) submitBtn.innerHTML = '<i class="bi bi-check2"></i> Post Job';
            if ($('#bdeJobDepts').length && typeof $().select2 !== 'undefined') {
                $('#bdeJobDepts').val(null).trigger('change');
            }
        });

        // Function to populate View Modal
        window.viewRequirement = function(data) {
            const setView = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.textContent = val || 'N/A';
            };

            setView('v_title', data.title);
            setView('v_department', data.dept_name || data.department_id); // Fallback to ID if name not present
            setView('v_priority', data.priority ? data.priority.charAt(0).toUpperCase() + data.priority.slice(1) : 'Medium');
            setView('v_openings', data.openings || '1');
            document.getElementById('v_description').textContent = data.description || 'No description provided.';
            
            setView('v_website', data.company_website);
            setView('v_industry', data.industry);
            setView('v_primary_contact', data.primary_contact_name);
            setView('v_primary_mail', data.primary_mail_id);
            setView('v_landline', data.landline_number);
            setView('v_year', data.year_established);
            
            setView('v_agreement_type', data.type_of_agreement);
            setView('v_agreement_date', data.date_of_agreement);
            setView('v_gst_number', data.client_gst_number);
            setView('v_gst_percent', data.client_gst);
            setView('v_auth_capital', data.authorized_capital);
            setView('v_paid_capital', data.paid_capital);
            
            setView('v_charges', data.charges);
            setView('v_replacement', data.replacement);
            setView('v_payment', data.payment_duration);
            setView('v_client_type', data.client_type);
            setView('v_address', data.client_address);

            // Handle attachment
            const attachContainer = document.getElementById('v_attachment_container');
            const attachLink = document.getElementById('v_attachment_link');
            if (data.agreement_attachment) {
                attachContainer.style.display = 'block';
                attachLink.href = window.JS_BASE_URL + '/' + data.agreement_attachment;
            } else {
                attachContainer.style.display = 'none';
            }

            openModal('viewRequirementModal');
        };
    </script>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>