<?php
/**
 * Reports & Analytics Page
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['admin', 'bde', 'department', 'seniortl', 'teamlead', 'recruiter']);

$GLOBALS['page_title'] = 'Reports & Analytics';
$GLOBALS['breadcrumb'] = 'Analytics » Reports';

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();

$where_c = '';
$where_c_params = [];
$where_j = '';
$where_j_params = [];

if ($role === 'bde' || $role === 'admin') {
    $where_c = 'AND 1=1';
} elseif (in_array($role, ['department', 'seniortl', 'teamlead'])) {
    $dept_id = (int) ($_SESSION['dept_id'] ?? 0);
    $where_c = 'AND j.department_id = ?';
    $where_c_params = [$dept_id];
} elseif ($role === 'recruiter') {
    $where_c = 'AND c.recruiter_id=?';
    $where_c_params = [$uid];
}

$funnel = $db->prepare("
    SELECT ps.name, ps.color, COUNT(c.id) as cnt
    FROM pipeline_stages ps
    LEFT JOIN candidates c ON c.current_stage_id=ps.id
    LEFT JOIN jobs j ON j.id=c.job_id
    WHERE 1=1 $where_c
    GROUP BY ps.id ORDER BY ps.sort_order
");
$funnel->execute($where_c_params);
$funnel = $funnel->fetchAll();

// Monthly joins
$monthly = $db->prepare("
    SELECT DATE_FORMAT(c.updated_at,'%b %Y') as month_label,
           DATE_FORMAT(c.updated_at,'%Y-%m') as month_key,
           COUNT(c.id) as cnt
    FROM candidates c
    JOIN jobs j ON j.id=c.job_id
    WHERE c.overall_status='joined' AND c.updated_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) $where_c
    GROUP BY month_key ORDER BY month_key ASC
");
$monthly->execute($where_c_params);
$monthly = $monthly->fetchAll();

$sources = $db->prepare("
    SELECT source, COUNT(*) as cnt 
    FROM candidates c
    JOIN jobs j ON j.id=c.job_id
    WHERE 1=1 $where_c 
    GROUP BY source ORDER BY cnt DESC
");
$sources->execute($where_c_params);
$sources = $sources->fetchAll();

// Recruiter leaderboard
$lb_where = ($role === 'admin' || $role === 'bde') ? "1=1" : "u.department_id = " . (int) $_SESSION['dept_id'];
$leaderboard = $db->query("
    SELECT u.name, 
           COUNT(DISTINCT c.id) as total,
           SUM(c.overall_status='joined') as joined,
           SUM(c.overall_status='rejected') as rejected,
           SUM(c.overall_status='active') as active
    FROM users u
    LEFT JOIN candidates c ON c.recruiter_id=u.id
    WHERE u.role='recruiter' AND u.is_active=1 AND $lb_where
    GROUP BY u.id ORDER BY joined DESC, total DESC
")->fetchAll();

// Client-wise summary
$cl_where = '';
$cl_params = [];
if ($role === 'recruiter') {
    $cl_where = "WHERE j.id IN (SELECT job_id FROM job_assignments WHERE recruiter_id=? AND status='active')";
    $cl_params = [$uid];
} elseif (in_array($role, ['department', 'seniortl', 'teamlead'])) {
    $cl_where = "WHERE j.department_id = ?";
    $cl_params = [(int) $_SESSION['dept_id']];
}

$client_stats_stmt = $db->prepare("
    SELECT cl.company_name, COUNT(DISTINCT j.id) as jobs, COUNT(DISTINCT c.id) as candidates,
           SUM(c.overall_status='joined') as joined
    FROM clients cl
    JOIN jobs j ON j.client_id=cl.id
    LEFT JOIN candidates c ON c.job_id=j.id
    $cl_where
    GROUP BY cl.id ORDER BY joined DESC LIMIT 5
");
$client_stats_stmt->execute($cl_params);
$client_stats = $client_stats_stmt->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Reports & Analytics</div>
        <div class="page-header-sub">Data-driven insights across your recruitment pipeline.</div>
    </div>
</div>

<!-- Summary Stats -->
<?php
$stmt = $db->prepare("SELECT COUNT(*) FROM candidates c JOIN jobs j ON j.id=c.job_id WHERE c.overall_status='active' $where_c");
$stmt->execute($where_c_params);
$total_active = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM candidates c JOIN jobs j ON j.id=c.job_id WHERE c.overall_status='joined' $where_c");
$stmt->execute($where_c_params);
$total_joined = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM candidates c JOIN jobs j ON j.id=c.job_id WHERE c.overall_status='rejected' $where_c");
$stmt->execute($where_c_params);
$total_rejected = $stmt->fetchColumn();

$job_where = ($role === 'admin' || $role === 'bde') ? "1=1" : ($role === 'recruiter' ? "EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id=id AND ja.recruiter_id=? AND ja.status='active')" : "department_id=?");
$job_param = ($role === 'admin' || $role === 'bde') ? [] : ($role === 'recruiter' ? [$uid] : [(int) $_SESSION['dept_id']]);
$stmt = $db->prepare("SELECT COUNT(*) FROM jobs WHERE $job_where");
$stmt->execute($job_param);
$total_jobs = $stmt->fetchColumn();
?>
<div class="grid-4" style="margin-bottom:24px;">
    <div class="stat-card" style="--stat-color:#4f46e5;--stat-light:#e0e7ff;">
        <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_jobs ?>
            </div>
            <div class="stat-label">Total Jobs Posted</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#0ea5e9;--stat-light:#e0f2fe;">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_active ?>
            </div>
            <div class="stat-label">Active Candidates</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#10b981;--stat-light:#d1fae5;">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_joined ?>
            </div>
            <div class="stat-label">Successfully Joined</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#ef4444;--stat-light:#fee2e2;">
        <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value">
                <?= $total_rejected ?>
            </div>
            <div class="stat-label">Rejected</div>
        </div>
    </div>
</div>

<!-- Charts Row 1 -->
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">📊 Pipeline Funnel</h3>
        </div>
        <div class="card-body">
            <div class="chart-wrap"><canvas id="funnelChart"></canvas></div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">📈 Monthly Join Trend</h3>
        </div>
        <div class="card-body">
            <div class="chart-wrap"><canvas id="trendChart"></canvas></div>
        </div>
    </div>
</div>

<!-- Charts Row 2 -->
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">🔗 Candidate Source Mix</h3>
        </div>
        <div class="card-body">
            <div class="chart-wrap"><canvas id="sourceChart"></canvas></div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">🏆 Client-wise Performance</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Jobs</th>
                        <th>Candidates</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($client_stats as $cs): ?>
                        <tr>
                            <td style="font-weight:600;">
                                <?= sanitize($cs['company_name']) ?>
                            </td>
                            <td><span class="badge bg-primary">
                                    <?= $cs['jobs'] ?>
                                </span></td>
                            <td><span class="badge bg-info">
                                    <?= $cs['candidates'] ?>
                                </span></td>
                            <td><span class="badge bg-success">
                                    <?= $cs['joined'] ?>
                                </span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Recruiter Leaderboard -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">🏅 Recruiter Leaderboard</h3>
    </div>
    <div class="card-body" style="padding:0;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Recruiter</th>
                    <th>Total</th>
                    <th>Active</th>
                    <th>Joined</th>
                    <th>Rejected</th>
                    <th>Success Rate</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($leaderboard as $idx => $r): ?>
                    <tr>
                        <td>
                            <?php if ($idx === 0)
                                echo '🥇';
                            elseif ($idx === 1)
                                echo '🥈';
                            elseif ($idx === 2)
                                echo '🥉';
                            else
                                echo '#' . ($idx + 1); ?>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div class="avatar avatar-sm"
                                    style="background:linear-gradient(135deg,var(--primary),var(--teal));">
                                    <?= strtoupper(substr($r['name'], 0, 1)) ?>
                                </div>
                                <span style="font-weight:600;">
                                    <?= sanitize($r['name']) ?>
                                </span>
                            </div>
                        </td>
                        <td><strong>
                                <?= $r['total'] ?>
                            </strong></td>
                        <td><span class="badge bg-info">
                                <?= $r['active'] ?>
                            </span></td>
                        <td><span class="badge bg-success">
                                <?= $r['joined'] ?>
                            </span></td>
                        <td><span class="badge bg-danger">
                                <?= $r['rejected'] ?>
                            </span></td>
                        <td>
                            <?php $rate = $r['total'] > 0 ? round(($r['joined'] / $r['total']) * 100) : 0; ?>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div style="flex:1;height:8px;background:#f1f5f9;border-radius:4px;overflow:hidden;">
                                    <div
                                        style="width:<?= $rate ?>%;height:100%;background:linear-gradient(90deg,var(--primary),var(--success));border-radius:4px;">
                                    </div>
                                </div>
                                <span style="font-size:12px;font-weight:700;color:var(--primary);">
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

<script>
    document.addEventListener('DOMContentLoaded', function () {
        chartDefaults();

        // Funnel
        new Chart(document.getElementById('funnelChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($funnel, 'name')) ?>,
                datasets: [{ label: 'Candidates', data: <?= json_encode(array_column($funnel, 'cnt')) ?>, backgroundColor: <?= json_encode(array_column($funnel, 'color')) ?>, borderRadius: 6, borderSkipped: false }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { stepSize: 1 } }, x: { grid: { display: false } } } }
        });

        // Trend
        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($monthly, 'month_label')) ?>,
                datasets: [{ label: 'Joined', data: <?= json_encode(array_column($monthly, 'cnt')) ?>, borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,0.1)', tension: 0.4, fill: true, pointBackgroundColor: '#4f46e5', pointRadius: 5 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { stepSize: 1 } }, x: { grid: { display: false } } } }
        });

        // Source
        new Chart(document.getElementById('sourceChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($sources, 'source')) ?>,
                datasets: [{ data: <?= json_encode(array_column($sources, 'cnt')) ?>, backgroundColor: ['#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#14b8a6', '#8b5cf6'], borderWidth: 3, borderColor: '#fff', hoverOffset: 6 }]
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { padding: 12, font: { size: 12 } } } } }
        });
    });
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>