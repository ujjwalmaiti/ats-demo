/**
 * ATS Pro - Main JavaScript
 */

// ============================================================
// AJAX Helper
// ============================================================
async function atsRequest(url, data = {}, method = 'POST') {
    const formData = new FormData();
    Object.entries(data).forEach(([k, v]) => formData.append(k, v));

    try {
        const res = await fetch(url, { method, body: method === 'GET' ? null : formData });
        return await res.json();
    } catch (e) {
        console.error('Request failed:', e);
        showToast('Request failed. Please try again.', 'danger');
        return { success: false };
    }
}

// ============================================================
// Toast Notifications
// ============================================================
function showToast(msg, type = 'success', duration = 3500) {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const icons = { success: '✅', danger: '❌', warning: '⚠️', info: 'ℹ️' };
    const toast = document.createElement('div');
    toast.className = `toast-item ${type}`;
    toast.innerHTML = `
        <span class="toast-icon">${icons[type] || 'ℹ️'}</span>
        <span class="toast-msg">${msg}</span>
    `;
    container.appendChild(toast);
    setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateX(100%)'; toast.style.transition = 'all 0.3s ease'; setTimeout(() => toast.remove(), 300); }, duration);
}

// ============================================================
// Modal Management
// ============================================================
function openModal(id) {
    const el = document.getElementById(id);
    if (el) { el.classList.add('show'); document.body.style.overflow = 'hidden'; }
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) { el.classList.remove('show'); document.body.style.overflow = ''; }
}

// Close modal on overlay click
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('show');
        document.body.style.overflow = '';
    }
});

// ESC to close
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.show').forEach(m => {
            m.classList.remove('show');
            document.body.style.overflow = '';
        });
    }
});

// ============================================================
// Notification Bell
// ============================================================
function toggleNotifDropdown() {
    const dd = document.getElementById('notifDropdown');
    if (dd) dd.classList.toggle('show');
}

document.addEventListener('click', (e) => {
    const bell = document.getElementById('notifBell');
    const dd   = document.getElementById('notifDropdown');
    if (dd && bell && !bell.contains(e.target) && !dd.contains(e.target)) {
        dd.classList.remove('show');
    }
});

async function markNotifRead(id, link) {
    await atsRequest(window.JS_BASE_URL + '/modules/notifications.php', { action: 'mark_read', id });
    updateNotifBadge();
    if (link) window.location.href = link;
}

async function markAllNotifRead() {
    await atsRequest(window.JS_BASE_URL + '/modules/notifications.php', { action: 'mark_all_read' });
    document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
    updateNotifBadge();
    showToast('All notifications marked as read.', 'success');
}

async function updateNotifBadge() {
    const res = await atsRequest(window.JS_BASE_URL + '/modules/notifications.php', { action: 'get_count' });
    const badges = document.querySelectorAll('.notif-count-badge');
    badges.forEach(b => {
        if (res.count > 0) { b.textContent = res.count; b.style.display = 'inline'; }
        else b.style.display = 'none';
    });
}

// Poll notifications every 30s
setInterval(updateNotifBadge, 30000);

// ============================================================
// Search & Filter
// ============================================================
function initSearchFilter(inputId, tableId) {
    const input = document.getElementById(inputId);
    const tbody = document.querySelector(`#${tableId} tbody`);
    if (!input || !tbody) return;

    input.addEventListener('input', () => {
        const q = input.value.toLowerCase();
        tbody.querySelectorAll('tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}

// ============================================================
// Custom Dialog Box (Promise-based)
// ============================================================
console.log('ATS Debug: showConfirm is being defined');
function showConfirm(options) {
    const title = options.title || 'Confirm Action';
    const message = options.message || 'Are you sure?';
    const okText = options.okText || 'Confirm';
    const cancelText = options.cancelText || 'Cancel';
    const type = options.type || 'primary';

    return new Promise((resolve) => {
        const modal = document.getElementById('globalConfirmModal');
        const titleEl = document.getElementById('confirmTitle');
        const msgEl = document.getElementById('confirmMessage');
        const iconEl = document.getElementById('confirmIcon');
        const okBtn = document.getElementById('confirmOkBtn');
        const cancelBtn = document.getElementById('confirmCancelBtn');

        if (!modal || !okBtn || !cancelBtn) {
            console.error('ATS Debug: Global confirm modal elements not found!');
            resolve(confirm(message)); // Fallback to browser confirm
            return;
        }

        titleEl.textContent = title;
        msgEl.textContent = message;
        okBtn.textContent = okText;
        cancelBtn.textContent = cancelText;

        // Reset icon and button classes
        iconEl.className = 'confirm-icon ' + (type === 'danger' ? 'danger' : '');
        iconEl.innerHTML = type === 'danger' ? '<i class="bi bi-exclamation-triangle"></i>' : '<i class="bi bi-question-circle"></i>';
        okBtn.className = 'btn ' + (type === 'danger' ? 'btn-danger' : 'btn-primary');

        const cleanup = (result) => {
            closeModal('globalConfirmModal');
            okBtn.removeEventListener('click', onOk);
            cancelBtn.removeEventListener('click', onCancel);
            resolve(result);
        };

        const onOk = () => cleanup(true);
        const onCancel = () => cleanup(false);

        okBtn.addEventListener('click', onOk);
        cancelBtn.addEventListener('click', onCancel);

        openModal('globalConfirmModal');
    });
}

function showAlert(message, title = 'Notice') {
    return showConfirm({ title, message, okText: 'OK', cancelText: '', type: 'info' }).then(() => true);
}

// ============================================================
// Confirm delete helper
// ============================================================
async function confirmDelete(msg, callback) {
    const confirmed = await showConfirm({
        title: 'Confirm Delete',
        message: msg || 'Are you sure you want to delete this?',
        type: 'danger',
        okText: 'Delete'
    });
    if (confirmed && typeof callback === 'function') callback();
}

// ============================================================
// Sidebar toggle (mobile)
// ============================================================
function toggleSidebar() {
    const sb = document.querySelector('.app-sidebar');
    if (sb) sb.classList.toggle('mobile-open');
}

// ============================================================
// Auto-dismiss alerts
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.auto-dismiss').forEach(el => {
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transition = 'opacity 0.5s ease';
            setTimeout(() => el.remove(), 500);
        }, 3000);
    });

    // Form validation
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', (e) => {
            const required = form.querySelectorAll('[required]');
            let valid = true;
            required.forEach(field => {
                field.classList.remove('is-invalid');
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    valid = false;
                }
            });
            if (!valid) {
                e.preventDefault();
                showToast('Please fill in all required fields.', 'warning');
            }
        });
    });
});

// ============================================================
// Chart color palettes
// ============================================================
const CHART_COLORS = {
    primary:   '#4f46e5',
    success:   '#10b981',
    warning:   '#f59e0b',
    danger:    '#ef4444',
    info:      '#0ea5e9',
    teal:      '#14b8a6',
    purple:    '#8b5cf6',
    secondary: '#64748b',
};

const CHART_PALETTE = Object.values(CHART_COLORS);

function chartDefaults() {
    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
        Chart.defaults.font.size   = 12;
        Chart.defaults.color       = '#64748b';
        Chart.defaults.plugins.legend.position = 'bottom';
    }
}

document.addEventListener('DOMContentLoaded', chartDefaults);
