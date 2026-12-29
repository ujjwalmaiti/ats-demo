<?php
/**
 * User Profile Page
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$user = current_user();
$uid = get_session_user_id();
$role = strtolower($user['role'] ?? '');

$client_data = null;
if ($role === 'client') {
    $db = Database::get();
    $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$user['client_id']]);
    $client_data = $stmt->fetch();
}

$GLOBALS['page_title'] = 'My Profile';
$GLOBALS['breadcrumb'] = 'Settings » Profile';

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">My Profile 👤</div>
        <div class="page-header-sub">Manage your personal information and security settings.</div>
    </div>
</div>

<div class="grid-2">
    <!-- Profile Info -->
    <div class="card" style="<?= $role === 'client' ? 'grid-column: span 2;' : '' ?>">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-person-badge"></i> <?= $role === 'client' ? 'Company & Personal Details' : 'Personal Details' ?></h3>
        </div>
        <div class="card-body">
            <form id="profileForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= $uid ?>">

                <?php if ($role === 'client' && $client_data): ?>
                    <style>
                        .profile-tabs { display: flex; border-bottom: 2px solid #e2e8f0; margin-bottom: 20px; gap: 20px; }
                        .profile-tab { padding: 10px 5px; cursor: pointer; font-weight: 600; color: #64748b; border-bottom: 2px solid transparent; transition: all 0.2s; }
                        .profile-tab.active { color: var(--primary); border-bottom-color: var(--primary); }
                        .p-tab-content { display: none; padding: 5px; }
                        .p-tab-content.active { display: block; animation: fadeIn 0.3s ease; }
                    </style>

                    <div class="profile-tabs">
                        <div class="profile-tab active" data-tab="p-basic">Account Info</div>
                        <div class="profile-tab" data-tab="p-company">Company Details</div>
                        <div class="profile-tab" data-tab="p-req">Standard Requirements</div>
                        <div class="profile-tab" data-tab="p-legal">Legal & Finance</div>
                        <div class="profile-tab" data-tab="p-pricing">Status & Pricing</div>
                    </div>

                    <!-- Tab 1: Account Info -->
                    <div class="p-tab-content active" id="p-tab-p-basic">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Login Name / Primary Contact</label>
                                <input type="text" name="name" class="form-control" value="<?= sanitize($user['name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email Address (Login)</label>
                                <input type="email" name="email" class="form-control" value="<?= sanitize($user['email']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Role</label>
                                <input type="text" class="form-control" value="<?= ROLE_NAMES[$user['role']] ?? ucfirst($user['role']) ?>" disabled>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Company Info -->
                    <div class="p-tab-content" id="p-tab-p-company">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Company Name</label>
                                <input type="text" name="company_name" class="form-control" value="<?= sanitize($client_data['company_name'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Company Website</label>
                                <input type="text" name="company_website" class="form-control" value="<?= sanitize($client_data['company_website'] ?? '') ?>" placeholder="https://example.com">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Industry</label>
                                <input type="text" name="industry" class="form-control" value="<?= sanitize($client_data['industry'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Landline Number</label>
                                <input type="text" name="landline_number" class="form-control" value="<?= sanitize($client_data['landline_number'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Contact Name</label>
                                <input type="text" name="secondary_contact_name" class="form-control" value="<?= sanitize($client_data['secondary_contact_name'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Contact Number</label>
                                <input type="text" name="secondary_contact_number" class="form-control" value="<?= sanitize($client_data['secondary_contact_number'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Mail Id</label>
                                <input type="email" name="secondary_mail_id" class="form-control" value="<?= sanitize($client_data['secondary_mail_id'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Year of Establishment</label>
                                <input type="text" name="year_established" class="form-control" value="<?= sanitize($client_data['year_established'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: Standard Requirements -->
                    <div class="p-tab-content" id="p-tab-p-req">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Default Qualification</label>
                                <input type="text" name="qualification" class="form-control" value="<?= sanitize($client_data['qualification'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Default Specialization</label>
                                <input type="text" name="specialization" class="form-control" value="<?= sanitize($client_data['specialization'] ?? '') ?>">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Standard Experience Description</label>
                                <input type="text" name="experience_desc" class="form-control" value="<?= sanitize($client_data['experience_desc'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Salary for Fresher</label>
                                <input type="text" name="salary_fresher" class="form-control" value="<?= sanitize($client_data['salary_fresher'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Salary for Experience</label>
                                <input type="text" name="salary_experience" class="form-control" value="<?= sanitize($client_data['salary_experience'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Preferred Gender</label>
                                <select name="gender" class="form-control form-select">
                                    <option value="" <?= ($client_data['gender'] ?? '') === '' ? 'selected' : '' ?>>Any</option>
                                    <option value="Male" <?= ($client_data['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= ($client_data['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                                    <option value="Other" <?= ($client_data['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Age Limit</label>
                                <input type="text" name="age_limit" class="form-control" value="<?= sanitize($client_data['age_limit'] ?? '') ?>">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Standard Required Skills</label>
                                <textarea name="required_skills" class="form-control" rows="2"><?= sanitize($client_data['required_skills'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Interview Mode</label>
                                <input type="text" name="interview_mode" class="form-control" value="<?= sanitize($client_data['interview_mode'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Rounds of Interview</label>
                                <input type="text" name="interview_rounds" class="form-control" value="<?= sanitize($client_data['interview_rounds'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Selection Ratio</label>
                                <input type="text" name="selection_ratio" class="form-control" value="<?= sanitize($client_data['selection_ratio'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Tab 4: Legal & Finance -->
                    <div class="p-tab-content" id="p-tab-p-legal">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Agreement Attachment</label>
                                <input type="file" name="agreement_attachment" class="form-control">
                                <?php if ($client_data['agreement_attachment']): ?>
                                    <div style="margin-top: 5px;">
                                        <a href="<?= BASE_URL . '/' . $client_data['agreement_attachment'] ?>" target="_blank" class="text-primary" style="font-size:12px;">
                                            <i class="bi bi-file-earmark-pdf"></i> View Current Agreement
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Date of Agreement</label>
                                <input type="date" name="date_of_agreement" class="form-control" value="<?= $client_data['date_of_agreement'] ?? '' ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Type of Agreement</label>
                                <input type="text" name="type_of_agreement" class="form-control" value="<?= sanitize($client_data['type_of_agreement'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Authorized Capital</label>
                                <input type="text" name="authorized_capital" class="form-control" value="<?= sanitize($client_data['authorized_capital'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Paid Capital</label>
                                <input type="text" name="paid_capital" class="form-control" value="<?= sanitize($client_data['paid_capital'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">GST Number</label>
                                <input type="text" name="client_gst_number" class="form-control" value="<?= sanitize($client_data['client_gst_number'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client GST (%)</label>
                                <input type="text" name="client_gst" class="form-control" value="<?= sanitize($client_data['client_gst'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client TDS (%)</label>
                                <input type="text" name="client_tds" class="form-control" value="<?= sanitize($client_data['client_tds'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Tab 4: Status & Pricing -->
                    <div class="p-tab-content" id="p-tab-p-pricing">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Primary Language Known (Priority)</label>
                                <input type="text" name="primary_language_priority" class="form-control" value="<?= sanitize($client_data['primary_language_priority'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Secondary Language Known (Priority)</label>
                                <input type="text" name="secondary_language_priority" class="form-control" value="<?= sanitize($client_data['secondary_language_priority'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Client Type</label>
                                <input type="text" name="client_type" class="form-control" value="<?= sanitize($client_data['client_type'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Charges / Commission</label>
                                <input type="text" name="charges" class="form-control" value="<?= sanitize($client_data['charges'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Replacement Clause</label>
                                <input type="text" name="replacement" class="form-control" value="<?= sanitize($client_data['replacement'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Duration of Payment</label>
                                <input type="text" name="payment_duration" class="form-control" value="<?= sanitize($client_data['payment_duration'] ?? '') ?>">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Office Address</label>
                                <textarea name="address" class="form-control" rows="3"><?= sanitize($client_data['address'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Additional Notes</label>
                                <textarea name="notes" class="form-control" rows="2"><?= sanitize($client_data['notes'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?= sanitize($user['name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?= sanitize($user['email']) ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Role</label>
                        <input type="text" class="form-control"
                            value="<?= ROLE_NAMES[$user['role']] ?? ucfirst($user['role']) ?>" disabled>
                        <small class="text-muted">Contact administrator to change your role.</small>
                    </div>
                <?php endif; ?>

                <div style="margin-top:24px;">
                    <button type="submit" class="btn btn-primary" id="saveProfileBtn">
                        <i class="bi bi-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Security -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-shield-lock"></i> Change Password</h3>
        </div>
        <div class="card-body">
            <form id="passwordForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= $uid ?>">
                <!-- Reuse the same fields that the backend expects -->
                <input type="hidden" name="name" value="<?= sanitize($user['name']) ?>">
                <input type="hidden" name="email" value="<?= sanitize($user['email']) ?>">

                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" name="password" class="form-control"
                        placeholder="Leave blank to keep current" minlength="6">
                    <small class="text-muted">Minimum 6 characters.</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" id="confirm_password" class="form-control"
                        placeholder="Confirm new password">
                </div>

                <div style="margin-top:24px;">
                    <button type="submit" class="btn btn-warning" id="savePasswordBtn">
                        <i class="bi bi-key"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Tab switching for client profile
        document.querySelectorAll('.profile-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.profile-tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.p-tab-content').forEach(c => c.classList.remove('active'));
                tab.classList.add('active');
                const target = document.getElementById('p-tab-' + tab.dataset.tab);
                if (target) target.classList.add('active');
            });
        });

        // Profile Update Handling
        document.getElementById('profileForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = document.getElementById('saveProfileBtn');
            btn.disabled = true; btn.innerHTML = '<span class="spinner"></span> Saving...';

            const fd = new FormData(this);
            const res = await fetch('<?= BASE_URL ?>/modules/users.php', { method: 'POST', body: fd });
            const json = await res.json();

            if (json.success) {
                showToast('Profile updated successfully!', 'success');
            } else {
                showToast(json.message, 'danger');
            }
            btn.disabled = false; btn.innerHTML = '<i class="bi bi-save"></i> Save Changes';
        });

        // Password Update Handling
        document.getElementById('passwordForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const pwd = this.querySelector('[name=password]').value;
            const confirm = document.getElementById('confirm_password').value;

            if (!pwd) {
                showToast('Please enter a new password.', 'warning');
                return;
            }
            if (pwd !== confirm) {
                showToast('Passwords do not match.', 'danger');
                return;
            }

            const btn = document.getElementById('savePasswordBtn');
            btn.disabled = true; btn.innerHTML = '<span class="spinner"></span> Updating...';

            const fd = new FormData(this);
            const res = await fetch('<?= BASE_URL ?>/modules/users.php', { method: 'POST', body: fd });
            const json = await res.json();

            if (json.success) {
                showToast('Password updated successfully!', 'success');
                this.reset();
            } else {
                showToast(json.message, 'danger');
            }
            btn.disabled = false; btn.innerHTML = '<i class="bi bi-key"></i> Update Password';
        });
    });
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>