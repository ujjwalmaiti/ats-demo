<?php
/**
 * Interview List
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$GLOBALS['page_title'] = 'Interviews';
$GLOBALS['breadcrumb'] = 'Recruitment » Interviews';

$db = Database::get();
$role = get_session_role();
$uid = get_session_user_id();
$dept_id = $_SESSION['dept_id'] ?? 0;

$search = trim($_GET['q'] ?? '');
$filter_status = $_GET['status'] ?? '';
$page = (int) ($_GET['page'] ?? 1);
$per_page = 10;

// Build Query based on Role
$query = "
    SELECT i.*, c.full_name as candidate_name, j.title as job_title, u.name as interviewer_name, cl.company_name
    FROM interviews i
    JOIN candidates c ON c.id = i.candidate_id
    JOIN jobs j ON j.id = i.job_id
    JOIN clients cl ON cl.id = j.client_id
    JOIN users u ON u.id = i.interviewer_id
";

$where = ["1=1"];
$params = [];

if ($role === 'admin') {
} elseif ($role === 'bde') {
    $where[] = "cl.bde_id = ?";
    $params[] = $uid;
} elseif ($role === 'department' || $role === 'seniortl') {
    $where[] = "j.department_id = ?";
    $params[] = $dept_id;
} elseif ($role === 'teamlead') {
    $where[] = "EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id = i.job_id AND ja.teamlead_id = ? AND ja.status = 'active')";
    $params[] = $uid;
} elseif ($role === 'recruiter') {
    $where[] = "c.recruiter_id = ?";
    $params[] = $uid;
} elseif ($role === 'candidate') {
    $where[] = "c.user_id = ?";
    $params[] = $uid;
}

if ($search) {
    $where[] = "(c.full_name LIKE ? OR j.title LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filter_status) {
    $where[] = "i.status = ?";
    $params[] = $filter_status;
}

$where_sql = implode(' AND ', $where);

// Count total
$count_sql = "SELECT COUNT(*) FROM interviews i 
              JOIN candidates c ON c.id = i.candidate_id
              JOIN jobs j ON j.id = i.job_id
              JOIN clients cl ON cl.id = j.client_id
              WHERE $where_sql";
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($params);
$total_items = (int) $count_stmt->fetchColumn();

$pagination = paginate($total_items, $per_page, $page);

$query .= " WHERE " . $where_sql;
$query .= " ORDER BY i.interview_date DESC";
$query .= " LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}";

$stmt = $db->prepare($query);
$stmt->execute($params);
$interviews = $stmt->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Interviews 🤝</div>
        <div class="page-header-sub">Total: <strong>
                <?= $total_items ?>
            </strong> scheduled interviews.</div>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= BASE_URL ?>/pages/calendar.php" class="btn btn-outline"><i class="bi bi-calendar3"></i> Calendar
            View</a>
    </div>
</div>

<div class="card">
    <div class="filter-bar">
        <form method="GET" style="display:contents;">
            <div class="search-input-wrap">
                <i class="bi bi-search search-icon"></i>
                <input type="text" name="q" class="form-control" placeholder="Search candidate, job, interviewer..."
                    value="<?= sanitize($search) ?>">
            </div>
            <select name="status" class="form-control form-select" style="width:180px;">
                <option value="">All Statuses</option>
                <option value="scheduled" <?= $filter_status === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                <option value="rescheduled" <?= $filter_status === 'rescheduled' ? 'selected' : '' ?>>Rescheduled</option>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="interviews.php" class="btn btn-outline">Clear</a>
        </form>
    </div>

    <div class="table-wrapper">
        <?php if (empty($interviews)): ?>
            <div style="padding:40px; text-align:center; color:var(--text-muted);">
                <i class="bi bi-calendar-x" style="font-size:32px; opacity:0.5;"></i>
                <p style="margin-top:10px;">No interviews found matching your criteria.</p>
            </div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Candidate</th>
                        <th>Job / Company</th>
                        <th>Interviewer</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($interviews as $iv): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;">
                                    <?= date('M d, Y', strtotime($iv['interview_date'])) ?>
                                </div>
                                <div style="font-size:11px; color:var(--text-muted);">
                                    <?= date('h:i A', strtotime($iv['interview_date'])) ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:600;">
                                    <?= sanitize($iv['candidate_name']) ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:600;">
                                    <?= sanitize($iv['job_title']) ?>
                                </div>
                                <div style="font-size:11px; color:var(--text-muted);">
                                    <?= sanitize($iv['company_name']) ?>
                                </div>
                            </td>
                            <td>
                                <?= sanitize($iv['interviewer_name']) ?>
                            </td>
                            <td><span class="badge bg-primary">
                                    <?= $iv['type'] ?>
                                </span></td>
                            <td><span class="badge bg-<?= getStatusColor($iv['status']) ?>">
                                    <?= strtoupper($iv['status']) ?>
                                </span></td>
                            <td>
                                <?php if ($role === 'candidate' && $iv['status'] === 'scheduled' && empty($iv['candidate_confirmed_at'])): ?>
                                    <button class="btn btn-sm btn-primary" onclick="confirmAttendance(<?= (int)$iv['id'] ?>)" id="confirmBtn<?= (int)$iv['id'] ?>">
                                        <i class="bi bi-check-circle"></i> Confirm
                                    </button>
                                <?php elseif ($role === 'candidate' && !empty($iv['candidate_confirmed_at'])): ?>
                                    <span class="badge bg-success"><i class="bi bi-check"></i> Confirmed</span>
                                <?php elseif ($role !== 'candidate'): ?>
                                    <button class="btn btn-sm btn-outline"
                                        onclick="showFeedback(<?= $iv['id'] ?>, '<?= addslashes($iv['feedback'] ?? '') ?>')">
                                        <i class="bi bi-chat-left-text"></i>
                                    </button>
                                <?php endif; ?>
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

<?php
function getStatusColor($status)
{
    if ($status === 'completed')
        return 'success';
    if ($status === 'cancelled')
        return 'danger';
    if ($status === 'rescheduled')
        return 'warning';
    return 'info';
}
?>

<div class="modal-overlay" id="feedbackModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title">Interview Feedback</h3>
            <button class="btn-close" onclick="closeModal('feedbackModal')">✕</button>
        </div>
        <div class="modal-body">
            <div id="feedbackContent" style="white-space: pre-wrap; font-size:14px; color:var(--text-secondary);"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="closeModal('feedbackModal')">Close</button>
        </div>
    </div>
</div>

<script>
    function showFeedback(id, feedback) {
        document.getElementById('feedbackContent').innerText = feedback || 'No feedback provided yet.';
        openModal('feedbackModal');
    }
    <?php if ($role === 'candidate'): ?>
    async function confirmAttendance(interviewId) {
        const btn = document.getElementById('confirmBtn' + interviewId);
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-sm"></span>'; }
        const res = await atsRequest('<?= BASE_URL ?>/modules/interviews.php', {
            action: 'candidate_confirm_attendance',
            interview_id: interviewId
        });
        if (res.success) {
            showToast('Attendance confirmed. Saved to ATS.', 'success');
            setTimeout(() => window.location.reload(), 800);
        } else {
            showToast(res.message || 'Failed.', 'danger');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-circle"></i> Confirm'; }
        }
    }
    <?php endif; ?>
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>