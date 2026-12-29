<?php
/**
 * Departments Page (Admin only)
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role('admin');

$GLOBALS['page_title'] = 'Departments';
$GLOBALS['breadcrumb'] = 'Admin » Departments';

$db = Database::get();

$page = (int) ($_GET['page'] ?? 1);
$per_page = 10;

// Count total
$count_stmt = $db->query("SELECT COUNT(*) FROM departments");
$total_items = (int) $count_stmt->fetchColumn();

$pagination = paginate($total_items, $per_page, $page);

$depts = $db->query("
    SELECT d.*, u.name as head_name,
           (SELECT COUNT(*) FROM users WHERE department_id = d.id) as user_count,
           (SELECT COUNT(*) FROM jobs WHERE department_id = d.id AND status = 'open') as active_jobs
    FROM departments d
    LEFT JOIN users u ON u.id = d.head_user_id
    ORDER BY d.name
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
")->fetchAll();

$heads_list = $db->query("SELECT id, name FROM users WHERE role='department' AND is_active=1")->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Departments</div>
        <div class="page-header-sub">
            <?= $total_items ?> active departments.
        </div>
    </div>
    <button class="btn btn-primary" onclick="openModal('addDeptModal')"><i class="bi bi-plus-circle"></i> Add
        Department</button>
</div>

<div class="card">
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Department</th>
                    <th>Department Head</th>
                    <th>Open Jobs</th>
                    <th>Team Members</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($depts as $i => $d): ?>
                    <tr>
                        <td style="color:var(--text-muted);">
                            <?= $i + 1 + $pagination['offset'] ?>
                        </td>
                        <td>
                            <div style="font-weight:700;">
                                <?= sanitize($d['name']) ?>
                            </div>
                            <?php if ($d['description']): ?>
                                <div style="font-size:11.5px;color:var(--text-muted);">
                                    <?= sanitize($d['description']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:13px;">
                            <?= $d['head_name'] ? sanitize($d['head_name']) : '<span style="color:var(--text-muted);">Not assigned</span>' ?>
                        </td>
                        <td><span class="badge bg-primary">
                                <?= $d['active_jobs'] ?>
                            </span></td>
                        <td><span class="badge bg-info">
                                <?= $d['user_count'] ?>
                            </span></td>
                        <td>
                            <?= $d['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline"
                                onclick='editDept(<?= htmlspecialchars(json_encode($d), ENT_QUOTES) ?>)'><i
                                    class="bi bi-pencil"></i> Edit</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- Pagination UI -->
    <?= render_pagination($pagination['total_pages'], $pagination['page'], $_GET) ?>
</div>

<!-- Modal -->
<div class="modal-overlay" id="addDeptModal">
    <div class="modal-box" style="max-width:480px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-building" style="color:var(--primary);"></i> <span
                    id="deptModalTitle">Add Department</span></h3>
            <button class="btn-close" onclick="closeModal('addDeptModal')">✕</button>
        </div>
        <form id="deptForm">
            <input type="hidden" name="action" value="create" id="deptAction">
            <input type="hidden" name="id" id="deptId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Department Name *</label>
                    <input type="text" name="name" id="d_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Department Head</label>
                    <select name="user_id" id="d_head" class="form-control form-select">
                        <option value="">— None —</option>
                        <?php foreach ($heads_list as $h): ?>
                            <option value="<?= $h['id'] ?>">
                                <?= sanitize($h['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="d_desc" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="is_active" id="d_active" class="form-control form-select">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addDeptModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="deptSaveBtn"><i class="bi bi-check2"></i>
                    Save</button>
            </div>
        </form>
    </div>
</div>

<script>
    function editDept(d) {
        document.getElementById('deptModalTitle').textContent = 'Edit Department';
        document.getElementById('deptAction').value = 'update';
        document.getElementById('deptId').value = d.id;
        document.getElementById('d_name').value = d.name;
        document.getElementById('d_head').value = d.user_id || '';
        document.getElementById('d_desc').value = d.description || '';
        document.getElementById('d_active').value = d.is_active;
        openModal('addDeptModal');
    }

    document.getElementById('deptForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('deptSaveBtn');
        btn.innerHTML = '<span class="spinner"></span>'; btn.disabled = true;
        const res = await atsRequest('<?= BASE_URL ?>/modules/departments.php', Object.fromEntries(new FormData(this)));
        if (res.success) {
            showToast(res.message, 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Failed.', 'danger');
            btn.innerHTML = '<i class="bi bi-check2"></i> Save'; btn.disabled = false;
        }
    });
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>