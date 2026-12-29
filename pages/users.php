<?php
/**
 * Users Management Page (Admin only)
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['admin', 'bde']);

$GLOBALS['page_title'] = 'User Management';
$GLOBALS['breadcrumb'] = 'Admin » Users';

$db = Database::get();
$search = trim($_GET['q'] ?? '');
$page = (int) ($_GET['page'] ?? 1);
$uid = get_session_user_id();
$role = strtolower(get_session_role());
$per_page = 10;

$where = ['1=1'];
$params = [];

if ($role === 'bde') {
    $where[] = "u.role = 'client'";
    $where[] = "EXISTS (SELECT 1 FROM clients c WHERE c.id = u.client_id AND c.bde_id = ?)";
    $params[] = $uid;
}

if ($search) {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.role LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = implode(' AND ', $where);

// Count total
$count_stmt = $db->prepare("SELECT COUNT(*) FROM users u WHERE $where_sql");
$count_stmt->execute($params);
$total_items = (int) $count_stmt->fetchColumn();

$pagination = paginate($total_items, $per_page, $page);

$users = $db->prepare("
    SELECT u.*, d.name as dept_name
    FROM users u LEFT JOIN departments d ON d.id=u.department_id
    WHERE $where_sql
    ORDER BY u.role, u.name
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
");
$users->execute($params);
$users = $users->fetchAll();

$depts = $db->query("SELECT * FROM departments WHERE is_active=1")->fetchAll();
$bdes = $db->query("SELECT id, name FROM users WHERE role='bde' AND is_active=1 ORDER BY name ASC")->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">User Management</div>
        <div class="page-header-sub">
            <?= $total_items ?> system users registered.
        </div>
    </div>
    <button class="btn btn-primary" onclick="openModal('addUserModal')"><i class="bi bi-person-plus"></i> Add
        User</button>
</div>

<div class="card">
    <div class="filter-bar">
        <form method="GET" style="display:contents;">
            <div class="search-input-wrap">
                <i class="bi bi-search search-icon"></i>
                <input type="text" name="q" class="form-control" placeholder="Search name, email, role…"
                    value="<?= sanitize($search) ?>">
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-filter"></i> Filter</button>
            <a href="users.php" class="btn btn-outline"><i class="bi bi-x"></i> Clear</a>
        </form>
    </div>
    <div class="table-wrapper">
        <table class="data-table" id="usersTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Department</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $i => $u): ?>
                    <tr>
                        <td style="color:var(--text-muted);">
                            <?= $i + 1 ?>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div class="avatar avatar-sm"
                                    style="background:linear-gradient(135deg, <?= $u['role'] === 'admin' ? 'var(--danger)' : 'var(--primary)' ?>, var(--purple));">
                                    <?= strtoupper(substr($u['name'] ?? 'U', 0, 1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight:700;">
                                        <?= sanitize($u['name']) ?>
                                    </div>
                                    <div style="font-size:11px;color:var(--text-muted);">
                                        <?= sanitize($u['email']) ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span
                                style="display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:600;text-transform:capitalize;">
                                <i class="<?= get_role_icon($u['role']) ?>" style="color:var(--primary);"></i>
                                <?= ROLE_NAMES[$u['role']] ?? ucfirst($u['role']) ?>
                            </span>
                        </td>
                        <td style="font-size:12.5px;">
                            <?= sanitize($u['dept_name'] ?? '—') ?>
                        </td>
                        <td style="font-size:12.5px;">
                            <?= sanitize($u['phone'] ?? '—') ?>
                        </td>
                        <td>
                            <?php if ($u['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:11.5px;color:var(--text-muted);">
                            <?= format_date($u['created_at']) ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:4px;">
                                <button class="btn btn-sm btn-outline"
                                    onclick='editUser(<?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>)' title="Edit"><i
                                        class="bi bi-pencil"></i></button>
                                <?php if ($u['id'] !== get_session_user_id()): ?>
                                    <button class="btn btn-sm <?= $u['is_active'] ? 'btn-warning' : 'btn-success' ?>"
                                        onclick="toggleUser(<?= $u['id'] ?>, <?= $u['is_active'] ? 0 : 1 ?>)"
                                        title="<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>">
                                        <i class="bi bi-<?= $u['is_active'] ? 'pause' : 'play' ?>-circle"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger"
                                        onclick="deleteUser(<?= $u['id'] ?>, '<?= sanitize($u['name']) ?>')" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- Pagination UI -->
    <?= render_pagination($pagination['total_pages'], $pagination['page'], $_GET) ?>
</div>

<!-- BDE Access Restriction Helper -->
<?php $is_bde = ($role === 'bde'); ?>

<!-- Add/Edit User Modal -->
<div class="modal-overlay" id="addUserModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-person" style="color:var(--primary);"></i> <span
                    id="userModalTitle">Add User</span></h3>
            <button class="btn-close" onclick="closeModal('addUserModal')">✕</button>
        </div>
        <form id="userForm">
            <input type="hidden" name="action" value="create" id="userAction">
            <input type="hidden" name="id" id="userId">
            <div class="modal-body">
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="name" id="u_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" id="u_email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Role *</label>
                        <select name="role" id="u_role" class="form-control form-select" required <?= $is_bde ? 'disabled' : '' ?>>
                             <option value="">— Select Role —</option>
                             <?php
                             $role_order = ['admin', 'bde', 'department', 'seniortl', 'teamlead', 'recruiter', 'client', 'candidate'];
                             foreach ($role_order as $role_key) {
                                 if (isset(ROLE_NAMES[$role_key])) {
                                     $selected = ($is_bde && $role_key === 'client') ? 'selected' : '';
                                     echo '<option value="' . htmlspecialchars($role_key) . '" ' . $selected . '>' . htmlspecialchars(ROLE_NAMES[$role_key]) . '</option>';
                                 }
                             }
                             ?>
                         </select>
                         <?php if ($is_bde): ?>
                             <input type="hidden" name="role" value="client">
                         <?php endif; ?>
                    </div>
                    <div class="form-group" id="bde_select_wrap" style="<?= $is_bde ? 'display:none;' : 'display:none;' ?>">
                        <label class="form-label">Assign BDE *</label>
                        <?php if ($is_bde): ?>
                            <input type="hidden" name="client_bde_id" value="<?= $uid ?>">
                        <?php else: ?>
                            <select name="client_bde_id" id="u_bde_id" class="form-control form-select">
                                <option value="">— Select BDE —</option>
                                <?php foreach ($bdes as $b): ?>
                                    <option value="<?= $b['id'] ?>">
                                        <?= sanitize($b['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                        <small class="text-muted" style="font-size:10px;">Required for client role to create company record.</small>
                    </div>
                    <div class="form-group" style="<?= $is_bde ? 'display:none;' : '' ?>">
                        <label class="form-label">Department</label>
                        <select name="department_id" id="u_dept" class="form-control form-select">
                            <option value="">— None —</option>
                            <?php foreach ($depts as $d): ?>
                                <option value="<?= $d['id'] ?>">
                                    <?= sanitize($d['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" id="u_phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password <small id="pwHint">(required for new users)</small></label>
                        <input type="password" name="password" id="u_pwd" class="form-control"
                            placeholder="Min 6 characters">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="userSaveBtn"><i class="bi bi-check2"></i> Save
                    User</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Fallback: some deployments may miss global showConfirm()
    // This keeps delete/activate flows working with a native confirm dialog.
    if (typeof window.showConfirm !== 'function') {
        window.showConfirm = async function ({ title, message } = {}) {
            const text = [title, message].filter(Boolean).join('\n\n');
            return window.confirm(text || 'Are you sure?');
        };
    }

    document.addEventListener('DOMContentLoaded', () => initSearchFilter('userSearch', 'usersTable'));

    function editUser(u) {
        document.getElementById('userModalTitle').textContent = 'Edit User';
        document.getElementById('userAction').value = 'update';
        document.getElementById('userId').value = u.id;
        document.getElementById('u_name').value = u.name;
        document.getElementById('u_email').value = u.email;
        document.getElementById('u_role').value = u.role;
        document.getElementById('u_dept').value = u.department_id || '';
        document.getElementById('u_phone').value = u.phone || '';
        document.getElementById('u_pwd').placeholder = 'Leave blank to keep current';
        document.getElementById('pwHint').textContent = '(leave blank to keep current)';
        
        // Show/Hide BDE select
        const bdeWrap = document.getElementById('bde_select_wrap');
        if (u.role === 'client') {
            bdeWrap.style.display = 'block';
            // We need the BDE ID from the clients table
            fetchBdeForClient(u.client_id);
        } else {
            bdeWrap.style.display = 'none';
        }
        
        openModal('addUserModal');
    }

    async function fetchBdeForClient(clientId) {
        if (!clientId) return;
        const res = await fetch(`<?= BASE_URL ?>/modules/clients.php?action=get&id=${clientId}`).then(r => r.json());
        if (res.success && res.data) {
            document.getElementById('u_bde_id').value = res.data.bde_id || '';
        }
    }

    document.getElementById('u_role').addEventListener('change', function() {
        document.getElementById('bde_select_wrap').style.display = (this.value === 'client') ? 'block' : 'none';
        document.getElementById('u_bde_id').required = (this.value === 'client');
    });

    document.getElementById('userForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('userSaveBtn');
        btn.innerHTML = '<span class="spinner"></span>'; btn.disabled = true;
        
        const data = {};
        new FormData(this).forEach((value, key) => data[key] = value);
        
        const res = await atsRequest('<?= BASE_URL ?>/modules/users.php', data);
        if (res.success) {
            showToast(res.message, 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Failed.', 'danger');
            btn.innerHTML = '<i class="bi bi-check2"></i> Save User'; btn.disabled = false;
        }
    });

    async function toggleUser(id, active) {
        const confirmed = await showConfirm({
            title: active ? 'Activate User' : 'Deactivate User',
            message: active ? 'Are you sure you want to activate this user?' : 'Are you sure you want to deactivate this user?',
            type: active ? 'primary' : 'warning',
            okText: active ? 'Activate' : 'Deactivate'
        });
        if (!confirmed) return;
        const res = await atsRequest('<?= BASE_URL ?>/modules/users.php', { action: 'toggle', id, is_active: active });
        if (res.success) { showToast(res.message, 'success'); setTimeout(() => window.location.reload(), 900); }
        else showToast(res.message || 'Failed.', 'danger');
    }

    async function deleteUser(id, name) {
        const confirmed = await showConfirm({
            title: 'Delete User',
            message: `Are you sure you want to delete user "${name}"? This action cannot be undone.`,
            type: 'danger',
            okText: 'Delete'
        });
        if (!confirmed) return;
        const res = await atsRequest('<?= BASE_URL ?>/modules/users.php', { action: 'delete', id });
        if (res.success) {
            showToast(res.message, 'success');
            setTimeout(() => window.location.reload(), 900);
        } else {
            showToast(res.message || 'Failed to delete user.', 'danger');
        }
    }
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>