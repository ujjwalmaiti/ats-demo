<?php
/**
 * Clients Page
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['admin', 'bde']);

$GLOBALS['page_title'] = 'Clients';
$GLOBALS['breadcrumb'] = 'Business » Clients';

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();

$search = trim($_GET['q'] ?? '');
$page = (int) ($_GET['page'] ?? 1);
$per_page = 10;

$where = ['1=1'];
$params = [];

if ($role === 'bde') {
    $where[] = 'cl.bde_id = ?';
    $params[] = $uid;
}
if ($search) {
    $where[] = '(cl.company_name LIKE ? OR cl.contact_person LIKE ? OR cl.email LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = implode(' AND ', $where);

// Count total
$count_sql = "SELECT COUNT(*) FROM clients cl WHERE " . str_replace('cl.', '', $where_sql);
$count_stmt = $db->prepare("SELECT COUNT(*) FROM clients cl WHERE $where_sql");
$count_stmt->execute($params);
$total_items = (int) $count_stmt->fetchColumn();

$pagination = paginate($total_items, $per_page, $page);

$stmt = $db->prepare("
    SELECT cl.*, u_bde.name as bde_name,
           u_client.name as user_account_name, u_client.email as user_account_email,
           COUNT(DISTINCT j.id) as job_count
    FROM clients cl
    JOIN users u_bde ON u_bde.id = cl.bde_id
    LEFT JOIN users u_client ON u_client.client_id = cl.id AND u_client.role = 'client'
    LEFT JOIN jobs j ON j.client_id = cl.id AND j.status = 'open'
    WHERE $where_sql
    GROUP BY cl.id
    ORDER BY cl.created_at DESC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$clients = $stmt->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Client Management</div>
        <div class="page-header-sub">
            <?= $total_items ?> clients in your portfolio.
        </div>
    </div>
</div>

<div class="card">
    <div class="filter-bar">
        <form method="GET" style="display:contents;">
            <div class="search-input-wrap">
                <i class="bi bi-search search-icon"></i>
                <input type="text" name="q" class="form-control" placeholder="Search company, contact…"
                    value="<?= sanitize($search) ?>">
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-filter"></i> Filter</button>
            <a href="clients.php" class="btn btn-outline"><i class="bi bi-x"></i> Clear</a>
        </form>
    </div>
    <div class="table-wrapper">
        <table class="data-table" id="clientsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Company</th>
                    <th>Contact</th>
                    <th>Industry</th>
                    <th>BDE</th>
                    <th>Client Account</th>
                    <th>Open Jobs</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $i => $cl): ?>
                    <tr>
                        <td style="color:var(--text-muted);">
                            <?= $i + 1 ?>
                        </td>
                        <td>
                            <div style="font-weight:700;">
                                <?= sanitize($cl['company_name']) ?>
                            </div>
                            <div style="font-size:11.5px;color:var(--text-muted);">
                                <?= sanitize($cl['email']) ?>
                            </div>
                        </td>
                        <td>
                            <div>
                                <?= sanitize($cl['contact_person']) ?>
                            </div>
                            <div style="font-size:11.5px;color:var(--text-muted);">
                                <?= sanitize($cl['phone']) ?>
                            </div>
                        </td>
                        <td style="font-size:12.5px;">
                            <?= sanitize($cl['industry']) ?>
                        </td>
                        <td style="font-size:12.5px;">
                            <?= sanitize($cl['bde_name']) ?>
                        </td>
                        <td>
                            <?php if ($cl['user_account_email']): ?>
                                <div style="font-size:12px; font-weight:600;"><?= sanitize($cl['user_account_name']) ?></div>
                                <div style="font-size:11px; color:var(--text-muted);"><?= sanitize($cl['user_account_email']) ?></div>
                            <?php else: ?>
                                <span style="font-size:11px; color:var(--text-muted); italic;">No account</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-primary">
                                <?= $cl['job_count'] ?>
                            </span></td>
                        <td>
                            <?= get_status_badge($cl['status']) ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline"
                                onclick="editClient(<?= htmlspecialchars(json_encode($cl), ENT_QUOTES) ?>)"><i
                                    class="bi bi-pencil"></i></button>
                            <a href="<?= BASE_URL ?>/pages/jobs.php?client_id=<?= $cl['id'] ?>"
                                class="btn btn-sm btn-primary" title="View Jobs"><i class="bi bi-briefcase"></i></a>
                            
                            <?php if ($role === 'admin' || ((int)$cl['bde_id'] === $uid && $role === 'bde')): ?>
                                <button class="btn btn-sm btn-danger" onclick="deleteClient(<?= $cl['id'] ?>, '<?= sanitize($cl['company_name']) ?>')" title="Delete Client">
                                    <i class="bi bi-trash"></i>
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- Pagination UI -->
    <?= render_pagination($pagination['total_pages'], $pagination['page'], $_GET) ?>
</div>

<style>
    .clients-modal-tabs { display: flex; border-bottom: 2px solid #e2e8f0; margin-bottom: 20px; gap: 20px; }
    .clients-modal-tab { padding: 10px 5px; cursor: pointer; font-weight: 600; color: #64748b; border-bottom: 2px solid transparent; transition: all 0.2s; }
    .clients-modal-tab.active { color: var(--primary); border-bottom-color: var(--primary); }
    .clients-tab-content { display: none; }
    .clients-tab-content.active { display: block; animation: fadeIn 0.3s ease; }
</style>

<!-- Add Modal -->
<div class="modal-overlay" id="addClientModal">
    <div class="modal-box" style="max-width:850px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-building" style="color:var(--primary);"></i> <span
                    id="clientModalTitle">Add Client</span></h3>
            <button class="btn-close" onclick="closeModal('addClientModal')">✕</button>
        </div>
        <form id="clientForm" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create" id="clientAction">
            <input type="hidden" name="id" id="clientId">
            
            <div class="clients-modal-tabs" style="margin: 0 25px; margin-top: 15px;">
                <div class="clients-modal-tab active" data-tab="c-basic">Basic Info</div>
                <div class="clients-modal-tab" data-tab="c-req">Requirements & Process</div>
                <div class="clients-modal-tab" data-tab="c-client">Client Info</div>
                <div class="clients-modal-tab" data-tab="c-legal">Legal & Finance</div>
            </div>

            <div class="modal-body" style="max-height: 70vh; overflow-y: auto; padding-top: 5px;">
                <!-- Tab 1: Basic Info -->
                <div class="clients-tab-content active" id="clients-tab-c-basic">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Company Name *</label>
                            <input type="text" name="company_name" id="f_company" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Industry</label>
                            <input type="text" name="industry" id="f_industry" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Contact Person (Primary)</label>
                            <input type="text" name="contact_person" id="f_contact" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email (Primary)</label>
                            <input type="email" name="email" id="f_email" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone (Primary)</label>
                            <input type="text" name="phone" id="f_phone" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" id="f_status" class="form-control form-select">
                                <option value="active">Active</option>
                                <option value="prospect">Prospect</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" id="f_address" class="form-control" placeholder="City, State">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Internal Notes</label>
                            <textarea name="notes" id="f_notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>

                    <div style="margin-top:20px; padding-top:15px; border-top:1px solid #e2e8f0;">
                        <h4 style="margin-bottom:15px; color:var(--primary); font-size:14px;"><i class="bi bi-person-lock"></i> Client User Account</h4>
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Account User Name</label>
                                <input type="text" name="user_name" id="f_user_name" class="form-control" placeholder="Login name">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Login Email</label>
                                <input type="email" name="user_email" id="f_user_email" class="form-control" placeholder="Email for login">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Password</label>
                                <input type="password" name="user_password" id="f_user_password" class="form-control" placeholder="New password">
                                <small id="pwHint" class="text-muted" style="font-size:10px;"></small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Requirements & Process -->
                <div class="clients-tab-content" id="clients-tab-c-req">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Qualification</label>
                            <input type="text" name="qualification" id="f_qualification" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Specialization</label>
                            <input type="text" name="specialization" id="f_specialization" class="form-control">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Experience Description</label>
                            <input type="text" name="experience_desc" id="f_experience_desc" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Salary for Fresher</label>
                            <input type="text" name="salary_fresher" id="f_salary_fresher" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Salary for Experience</label>
                            <input type="text" name="salary_experience" id="f_salary_experience" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gender</label>
                            <select name="gender" id="f_gender" class="form-control form-select">
                                <option value="">Any</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Age Limit</label>
                            <input type="text" name="age_limit" id="f_age_limit" class="form-control">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Required Skills</label>
                            <textarea name="required_skills" id="f_required_skills" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Interview Mode</label>
                            <input type="text" name="interview_mode" id="f_interview_mode" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Rounds of Interview</label>
                            <input type="text" name="interview_rounds" id="f_interview_rounds" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Selection Ratio</label>
                            <input type="text" name="selection_ratio" id="f_selection_ratio" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Date of the JD</label>
                            <input type="date" name="jd_date" id="f_jd_date" class="form-control">
                        </div>
                    </div>
                </div>

                <!-- Tab 3: Client Info -->
                <div class="clients-tab-content" id="clients-tab-c-client">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Company Website</label>
                            <input type="text" name="company_website" id="f_company_website" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Landline Number</label>
                            <input type="text" name="landline_number" id="f_landline_number" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Contact Name</label>
                            <input type="text" name="secondary_contact_name" id="f_secondary_contact_name" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Contact Number</label>
                            <input type="text" name="secondary_contact_number" id="f_secondary_contact_number" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Mail ID</label>
                            <input type="email" name="secondary_mail_id" id="f_secondary_mail_id" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Year of Establishment</label>
                            <input type="text" name="year_established" id="f_year_established" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Client Type</label>
                            <input type="text" name="client_type" id="f_client_type" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Primary Language (Priority)</label>
                            <input type="text" name="primary_language_priority" id="f_primary_language_priority" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Language (Priority)</label>
                            <input type="text" name="secondary_language_priority" id="f_secondary_language_priority" class="form-control">
                        </div>
                    </div>
                </div>

                <!-- Tab 4: Legal & Finance -->
                <div class="clients-tab-content" id="clients-tab-c-legal">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Agreement Attachment</label>
                            <input type="file" name="agreement_attachment" class="form-control">
                            <div id="f_agreement_file_display" style="margin-top: 5px;"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Type of Agreement</label>
                            <input type="text" name="type_of_agreement" id="f_type_of_agreement" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Date of Agreement</label>
                            <input type="date" name="date_of_agreement" id="f_date_of_agreement" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Authorized Capital</label>
                            <input type="text" name="authorized_capital" id="f_authorized_capital" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Paid Capital</label>
                            <input type="text" name="paid_capital" id="f_paid_capital" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">GST Number</label>
                            <input type="text" name="client_gst_number" id="f_client_gst_number" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Client GST (%)</label>
                            <input type="text" name="client_gst" id="f_client_gst" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Client TDS (%)</label>
                            <input type="text" name="client_tds" id="f_client_tds" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Charges / Commission</label>
                            <input type="text" name="charges" id="f_charges" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Replacement Clause</label>
                            <input type="text" name="replacement" id="f_replacement" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Payment Duration</label>
                            <input type="text" name="payment_duration" id="f_payment_duration" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addClientModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="clientSaveBtn"><i class="bi bi-check2"></i>
                    Save Client</button>
            </div>
        </form>
    </div>
</div>

<script>

    function editClient(c) {
        document.getElementById('clientModalTitle').textContent = 'Edit Client';
        document.getElementById('clientAction').value = 'update';
        document.getElementById('clientId').value = c.id;
        document.getElementById('f_company').value = c.company_name;
        document.getElementById('f_contact').value = c.contact_person || '';
        document.getElementById('f_email').value = c.email || '';
        document.getElementById('f_phone').value = c.phone || '';
        document.getElementById('f_industry').value = c.industry || '';
        document.getElementById('f_status').value = c.status;
        document.getElementById('f_address').value = c.address || '';
        document.getElementById('f_notes').value = c.notes || '';
        
        // Requirements
        document.getElementById('f_qualification').value = c.qualification || '';
        document.getElementById('f_specialization').value = c.specialization || '';
        document.getElementById('f_experience_desc').value = c.experience_desc || '';
        document.getElementById('f_salary_fresher').value = c.salary_fresher || '';
        document.getElementById('f_salary_experience').value = c.salary_experience || '';
        document.getElementById('f_gender').value = c.gender || '';
        document.getElementById('f_age_limit').value = c.age_limit || '';
        document.getElementById('f_required_skills').value = c.required_skills || '';
        document.getElementById('f_interview_mode').value = c.interview_mode || '';
        document.getElementById('f_interview_rounds').value = c.interview_rounds || '';
        document.getElementById('f_selection_ratio').value = c.selection_ratio || '';
        document.getElementById('f_jd_date').value = c.jd_date || '';

        // Client Info
        document.getElementById('f_company_website').value = c.company_website || '';
        document.getElementById('f_landline_number').value = c.landline_number || '';
        document.getElementById('f_secondary_contact_name').value = c.secondary_contact_name || '';
        document.getElementById('f_secondary_contact_number').value = c.secondary_contact_number || '';
        document.getElementById('f_secondary_mail_id').value = c.secondary_mail_id || '';
        document.getElementById('f_year_established').value = c.year_established || '';
        document.getElementById('f_client_type').value = c.client_type || '';
        document.getElementById('f_primary_language_priority').value = c.primary_language_priority || '';
        document.getElementById('f_secondary_language_priority').value = c.secondary_language_priority || '';

        // Legal & Finance
        document.getElementById('f_type_of_agreement').value = c.type_of_agreement || '';
        document.getElementById('f_date_of_agreement').value = c.date_of_agreement || '';
        document.getElementById('f_authorized_capital').value = c.authorized_capital || '';
        document.getElementById('f_paid_capital').value = c.paid_capital || '';
        document.getElementById('f_client_gst_number').value = c.client_gst_number || '';
        document.getElementById('f_client_gst').value = c.client_gst || '';
        document.getElementById('f_client_tds').value = c.client_tds || '';
        document.getElementById('f_charges').value = c.charges || '';
        document.getElementById('f_replacement').value = c.replacement || '';
        document.getElementById('f_payment_duration').value = c.payment_duration || '';

        const attachmentDiv = document.getElementById('f_agreement_file_display');
        if (c.agreement_attachment) {
            attachmentDiv.innerHTML = `<a href="<?= BASE_URL ?>/${c.agreement_attachment}" target="_blank" class="badge badge-info"><i class="bi bi-file-earmark-text"></i> View Current Attachment</a>`;
        } else {
            attachmentDiv.innerHTML = '';
        }

        // Populate user account fields
        document.getElementById('f_user_name').value = c.user_account_name || '';
        document.getElementById('f_user_email').value = c.user_account_email || '';
        document.getElementById('f_user_password').value = '';
        document.getElementById('pwHint').textContent = c.user_account_email ? '(leave blank to keep current)' : '(required for initial account creation)';
        
        // Reset tabs to first
        switchTab('c-basic');
        openModal('addClientModal');
    }

    function switchTab(tabId) {
        document.querySelectorAll('.clients-modal-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.clients-tab-content').forEach(c => c.classList.remove('active'));
        document.querySelector(`[data-tab="${tabId}"]`).classList.add('active');
        document.getElementById('clients-tab-' + tabId).classList.add('active');
    }

    document.querySelectorAll('.clients-modal-tab').forEach(tab => {
        tab.addEventListener('click', () => switchTab(tab.dataset.tab));
    });

    function openAddClientModal() {
        document.getElementById('clientModalTitle').textContent = 'Add Client';
        document.getElementById('clientForm').reset();
        document.getElementById('clientAction').value = 'create';
        document.getElementById('clientId').value = '';
        document.getElementById('f_user_password').value = '';
        document.getElementById('pwHint').textContent = '(required for account creation)';
        document.getElementById('f_agreement_file_display').innerHTML = '';
        switchTab('c-basic');
        openModal('addClientModal');
    }

    document.getElementById('clientForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('clientSaveBtn');
        btn.innerHTML = '<span class="spinner"></span>'; btn.disabled = true;
        const formData = new FormData(this);
        const res = await fetch('<?= BASE_URL ?>/modules/clients.php', {
            method: 'POST',
            body: formData
        }).then(r => r.json());
        if (res.success) {
            showToast(res.message || 'Client saved!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Failed.', 'danger');
            btn.innerHTML = '<i class="bi bi-check2"></i> Save'; btn.disabled = false;
        }
    });

    async function deleteClient(id, name) {
        const confirmed = await showConfirm({
            title: 'Delete Client',
            message: `Are you sure you want to delete client "${name}" and its associated login account? This action cannot be undone.`,
            type: 'danger',
            okText: 'Delete'
        });
        if (!confirmed) return;

        const res = await atsRequest('<?= BASE_URL ?>/modules/clients.php', { action: 'delete', id });
        if (res.success) {
            showToast(res.message, 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Failed to delete client.', 'danger');
        }
    }
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>