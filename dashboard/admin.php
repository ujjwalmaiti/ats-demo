<?php
/**
 * Admin Dashboard
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role('admin');

$GLOBALS['page_title'] = 'Admin Dashboard';
$GLOBALS['breadcrumb'] = 'Administration » Dashboard';

$db = Database::get();

// Stats
$total_users = $db->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();
$total_clients = $db->query("SELECT COUNT(*) FROM clients WHERE status='active'")->fetchColumn();
$total_jobs = $db->query("SELECT COUNT(*) FROM jobs WHERE status='open'")->fetchColumn();
$total_candidates = $db->query("SELECT COUNT(*) FROM candidates WHERE overall_status='active'")->fetchColumn();
$joined_this_month = $db->query("SELECT COUNT(*) FROM candidates WHERE overall_status='joined' AND MONTH(updated_at)=MONTH(NOW())")->fetchColumn();
$total_rejected = $db->query("SELECT COUNT(*) FROM candidates WHERE overall_status='rejected'")->fetchColumn();

// Candidates by stage
$stage_data = $db->query("
    SELECT ps.name, ps.color, COUNT(c.id) as cnt
    FROM pipeline_stages ps
    LEFT JOIN candidates c ON c.current_stage_id = ps.id AND c.overall_status='active'
    GROUP BY ps.id ORDER BY ps.sort_order
")->fetchAll();

// Jobs by department
$dept_jobs = $db->query("
    SELECT d.name, COUNT(j.id) as cnt
    FROM departments d
    LEFT JOIN jobs j ON j.department_id = d.id AND j.status='open'
    GROUP BY d.id
")->fetchAll();

// Recent activity
$activity = $db->query("
    SELECT al.*, u.name as user_name, u.role
    FROM activity_log al JOIN users u ON u.id=al.user_id
    ORDER BY al.created_at DESC LIMIT 8
")->fetchAll();

// Recruiter performance
$recruiter_perf = $db->query("
    SELECT u.name, COUNT(c.id) as total, SUM(c.overall_status='joined') as joined
    FROM users u
    LEFT JOIN candidates c ON c.recruiter_id=u.id
    WHERE u.role='recruiter' AND u.is_active=1
    GROUP BY u.id ORDER BY total DESC LIMIT 5
")->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Welcome back,
            <?= sanitize($_SESSION['user_name']) ?> 👋
        </div>
        <div class="page-header-sub">Here's what's happening across your recruitment platform today.</div>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= BASE_URL ?>/pages/reports.php" class="btn btn-outline"><i class="bi bi-bar-chart"></i> Reports</a>
        <a href="<?= BASE_URL ?>/pages/users.php" class="btn btn-primary"><i class="bi bi-person-plus"></i> Add User</a>
    </div>
</div>

<!-- Stats Grid -->
<div class="grid-4" style="margin-bottom:24px;">
    <div class="stat-card" style="--stat-color:#4f46e5;--stat-light:#e0e7ff;">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_users ?>
            </div>
            <div class="stat-label">Active Users</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#10b981;--stat-light:#d1fae5;">
        <div class="stat-icon"><i class="fas fa-building"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_clients ?>
            </div>
            <div class="stat-label">Active Clients</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#f59e0b;--stat-light:#fef3c7;">
        <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_jobs ?>
            </div>
            <div class="stat-label">Open Jobs</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#0ea5e9;--stat-light:#e0f2fe;">
        <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_candidates ?>
            </div>
            <div class="stat-label">Active Candidates</div>
        </div>
    </div>
</div>
<div class="grid-4" style="margin-bottom:24px;">
    <div class="stat-card" style="--stat-color:#14b8a6;--stat-light:#ccfbf1;">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $joined_this_month ?>
            </div>
            <div class="stat-label">Joined This Month</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#ef4444;--stat-light:#fee2e2;">
        <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_rejected ?>
            </div>
            <div class="stat-label">Rejected Total</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#8b5cf6;--stat-light:#ede9fe;" style="grid-column:span 2;">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $db->query("SELECT COUNT(*) FROM jobs WHERE status='on-hold'")->fetchColumn() ?>
            </div>
            <div class="stat-label">Jobs On Hold</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#f97316;--stat-light:#ffedd5;">
        <div class="stat-icon"><i class="fas fa-bell"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= get_unread_count((int) $_SESSION['user_id']) ?>
            </div>
            <div class="stat-label">Unread Alerts</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-funnel" style="color:var(--primary);"></i> Pipeline Stage
                Distribution</h3>
        </div>
        <div class="card-body">
            <div class="chart-wrap">
                <canvas id="stageChart"></canvas>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-pie-chart" style="color:var(--warning);"></i> Open Jobs by Department
            </h3>
        </div>
        <div class="card-body">
            <div class="chart-wrap">
                <canvas id="deptChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recruiter Performance + Activity -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-trophy" style="color:var(--warning);"></i> Recruiter Performance</h3>
            <a href="<?= BASE_URL ?>/pages/reports.php" class="btn btn-sm btn-outline">View All</a>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Recruiter</th>
                        <th>Total</th>
                        <th>Joined</th>
                        <th>Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recruiter_perf as $r): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <div class="avatar avatar-sm"
                                        style="background:linear-gradient(135deg,var(--primary),var(--purple));">
                                        <?= strtoupper(substr($r['name'], 0, 1)) ?>
                                    </div>
                                    <?= sanitize($r['name']) ?>
                                </div>
                            </td>
                            <td><strong>
                                    <?= $r['total'] ?>
                                </strong></td>
                            <td><span class="badge bg-success">
                                    <?= $r['joined'] ?>
                                </span></td>
                            <td>
                                <?php $rate = $r['total'] > 0 ? round(($r['joined'] / $r['total']) * 100) : 0; ?>
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <div style="flex:1;height:6px;background:#f1f5f9;border-radius:3px;overflow:hidden;">
                                        <div
                                            style="width:<?= $rate ?>%;height:100%;background:var(--success);border-radius:3px;">
                                        </div>
                                    </div>
                                    <span style="font-size:11px;color:var(--text-muted);">
                                        <?= $rate ?>%
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-activity" style="color:var(--success);"></i> Recent Activity</h3>
        </div>
        <div class="card-body" style="padding:0;max-height:320px;overflow-y:auto;">
            <?php foreach ($activity as $a): ?>
                <div
                    style="padding:12px 16px;border-bottom:1px solid var(--border-color);display:flex;align-items:flex-start;gap:10px;">
                    <div class="avatar avatar-sm"
                        style="background:linear-gradient(135deg,var(--primary),var(--teal));margin-top:2px;">
                        <?= strtoupper(substr($a['user_name'], 0, 1)) ?>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:13px;font-weight:600;color:var(--text-primary);">
                            <?= sanitize($a['user_name']) ?>
                        </div>
                        <div style="font-size:12px;color:var(--text-secondary);margin-top:1px;">
                            <?= sanitize($a['description']) ?>
                        </div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:3px;">
                            <?= time_ago($a['created_at']) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        chartDefaults();

        // Stage chart
        const stageLabels = <?= json_encode(array_column($stage_data, 'name')) ?>;
        const stageCounts = <?= json_encode(array_column($stage_data, 'cnt')) ?>;
        const stageColors = <?= json_encode(array_column($stage_data, 'color')) ?>;

        new Chart(document.getElementById('stageChart'), {
            type: 'bar',
            data: {
                labels: stageLabels,
                datasets: [{
                    label: 'Candidates',
                    data: stageCounts,
                    backgroundColor: stageColors,
                    borderRadius: 6,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });

        // Dept chart
        const deptLabels = <?= json_encode(array_column($dept_jobs, 'name')) ?>;
        const deptCounts = <?= json_encode(array_column($dept_jobs, 'cnt')) ?>;

        new Chart(document.getElementById('deptChart'), {
            type: 'doughnut',
            data: {
                labels: deptLabels,
                datasets: [{
                    data: deptCounts,
                    backgroundColor: ['#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
                    borderWidth: 3,
                    borderColor: '#fff',
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { padding: 14, font: { size: 12 } } } },
                cutout: '60%',
            }
        });
    });
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>