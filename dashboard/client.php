<?php
/**
 * Client Dashboard
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['client', 'admin']);

$GLOBALS['page_title'] = 'Client Portal';
$GLOBALS['breadcrumb'] = 'Client » Dashboard';

$db = Database::get();
$uid = get_session_user_id();

// In a real system, the client user would be linked to a client_id in the users table.
// For this demo, let's assume the user is linked to the first client if not specified.
$stmt = $db->prepare("SELECT client_id FROM users WHERE id = ?");
$stmt->execute([$uid]);
$client_id = $stmt->fetchColumn();

if (!$client_id) {
    // Demo fallback: link to first client
    $client_id = $db->query("SELECT id FROM clients LIMIT 1")->fetchColumn();
}

// Client Info
$stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$client_id]);
$client_info = $stmt->fetch();

// Stats
$stmt = $db->prepare("SELECT COUNT(*) FROM jobs WHERE client_id = ? AND status = 'open'");
$stmt->execute([$client_id]);
$active_jobs = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM candidates c JOIN jobs j ON j.id = c.job_id WHERE j.client_id = ?");
$stmt->execute([$client_id]);
$total_candidates = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM client_submissions WHERE client_id = ? AND status = 'submitted'");
$stmt->execute([$client_id]);
$pending_reviews = $stmt->fetchColumn();

// Active Jobs
$stmt = $db->prepare("
    SELECT j.*, d.name as dept_name,
    (SELECT COUNT(*) FROM candidates WHERE job_id = j.id) as can_count,
    (SELECT COUNT(*) FROM candidates WHERE job_id = j.id AND overall_status = 'joined') as joined_count
    FROM jobs j
    JOIN departments d ON d.id = j.department_id
    WHERE j.client_id = ? AND j.status = 'open'
    ORDER BY j.created_at DESC
");
$stmt->execute([$client_id]);
$my_jobs = $stmt->fetchAll();

// Candidates Shared with Client
$stmt = $db->prepare("
    SELECT c.*, j.title as job_title, cs.submitted_at, cs.status as sub_status
    FROM candidates c
    JOIN jobs j ON j.id = c.job_id
    JOIN client_submissions cs ON cs.candidate_id = c.id
    WHERE cs.client_id = ?
    ORDER BY cs.submitted_at DESC
    LIMIT 10
");
$stmt->execute([$client_id]);
$shared_candidates = $stmt->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Welcome,
            <?= sanitize($client_info['company_name'] ?? 'Client') ?> 🏢
        </div>
        <div class="page-header-sub">Track your hiring requirements and review shortlisted profiles.</div>
    </div>
    <div style="display:flex;gap:10px;">
        <button class="btn btn-primary" onclick="openModal('addJobModal')"><i class="bi bi-patch-plus"></i> Post New
            Requirement</button>
    </div>
</div>

<div class="grid-3" style="margin-bottom:24px;">
    <div class="stat-card" style="--stat-color:#4f46e5;--stat-light:#e0e7ff;">
        <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $active_jobs ?>
            </div>
            <div class="stat-label">Active Requirements</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#10b981;--stat-light:#d1fae5;">
        <div class="stat-icon"><i class="fas fa-user-clock"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $pending_reviews ?>
            </div>
            <div class="stat-label">Profiles Pending Review</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#f59e0b;--stat-light:#fef3c7;">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_candidates ?>
            </div>
            <div class="stat-label">Total Submissions</div>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Shared Candidates -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title text-primary"><i class="bi bi-person-badge"></i> Candidates for Review</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($shared_candidates)): ?>
                <div style="padding:40px; text-align:center; color:var(--text-muted);">
                    <i class="bi bi-inbox" style="font-size:32px; display:block; margin-bottom:10px;"></i>
                    No candidates shared for review yet.
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Role</th>
                            <th>Date Shared</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shared_candidates as $can): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:700;">
                                        <?= sanitize($can['full_name']) ?>
                                    </div>
                                    <div style="font-size:11px;color:var(--text-muted);">
                                        <?= sanitize($can['location']) ?>
                                    </div>
                                </td>
                                <td style="font-size:12.5px;">
                                    <?= sanitize($can['job_title']) ?>
                                </td>
                                <td style="font-size:11.5px;">
                                    <?= format_date($can['submitted_at']) ?>
                                </td>
                                <td>
                                    <span class="badge"
                                        style="background:<?= $can['sub_status'] === 'approved' ? '#dcfce7' : ($can['sub_status'] === 'rejected' ? '#fee2e2' : '#fef3c7') ?>; color:<?= $can['sub_status'] === 'approved' ? '#166534' : ($can['sub_status'] === 'rejected' ? '#991b1b' : '#92400e') ?>;">
                                        <?= strtoupper($can['sub_status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Active Jobs -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title text-indigo"><i class="bi bi-clipboard-data"></i> My Requirements</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($my_jobs)): ?>
                <div style="padding:40px; text-align:center; color:var(--text-muted);">
                    No active job requirements found.
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Requirement</th>
                            <th>Dept</th>
                            <th>Pipeline</th>
                            <th>Fulfillment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($my_jobs as $j): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600;font-size:13px;">
                                        <?= sanitize($j['title']) ?>
                                    </div>
                                    <div style="font-size:10px;">
                                        <?= get_priority_badge($j['priority']) ?>
                                    </div>
                                </td>
                                <td style="font-size:12px;">
                                    <?= sanitize($j['dept_name']) ?>
                                </td>
                                <td style="text-align:center;">
                                    <div style="font-weight:700;color:var(--primary);">
                                        <?= $j['can_count'] ?>
                                    </div>
                                    <div style="font-size:9px;color:var(--text-muted);text-transform:uppercase;">Shortlisted
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size:11px; margin-bottom:4px;">
                                        <?= $j['joined_count'] ?>/
                                        <?= $j['openings'] ?> Filled
                                    </div>
                                    <div style="height:6px; background:#e2e8f0; border-radius:10px; overflow:hidden;">
                                        <div
                                            style="height:100%; width:<?= ($j['joined_count'] / $j['openings']) * 100 ?>%; background:var(--success);">
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Simple Job Modal for Client -->
<div class="modal-overlay" id="addJobModal">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-patch-plus"></i> Post Requirement</h3>
            <button class="btn-close" onclick="closeModal('addJobModal')">✕</button>
        </div>
        <form id="clientJobForm">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="client_id" value="<?= $client_id ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Position Name / Role *</label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g. Graphic Designer">
                </div>
                <div class="form-group">
                    <label class="form-label">Target Department</label>
                    <select name="department_id" class="form-control form-select" required>
                        <?php
                        $depts = $db->query("SELECT id, name FROM departments WHERE is_active=1")->fetchAll();
                        foreach ($depts as $d)
                            echo "<option value='{$d['id']}'>{$d['name']}</option>";
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Budget / Salary Range</label>
                    <input type="text" name="salary_range" class="form-control" placeholder="e.g. 5-8 LPA">
                </div>
                <div class="form-group">
                    <label class="form-label">Hiring Urgency</label>
                    <select name="priority" class="form-control form-select">
                        <option value="medium">Standard (2-4 weeks)</option>
                        <option value="high">High (1-2 weeks)</option>
                        <option value="urgent">Critical (ASAP)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Additional Brief / Requirements</label>
                    <textarea name="description" class="form-control" rows="4"
                        placeholder="Briefly describe what you are looking for..."></textarea>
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
    document.getElementById('clientJobForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('saveBtn');
        btn.innerHTML = '<span class="spinner"></span> Submitting...'; btn.disabled = true;

        const res = await atsRequest('<?= BASE_URL ?>/modules/jobs.php', Object.fromEntries(new FormData(this)));
        if (res.success) {
            showToast('Requirement submitted! Our BDE team will contact you.', 'success');
            setTimeout(() => window.location.reload(), 1500);
        } else {
            showToast(res.message || 'Error occurred.', 'danger');
            btn.innerHTML = 'Submit Requirement'; btn.disabled = false;
        }
    });
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>