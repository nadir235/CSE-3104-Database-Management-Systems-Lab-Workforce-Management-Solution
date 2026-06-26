<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin_login();

$page_title = "Admin Dashboard";
$base_path = '../';

// ---- Stat counts ----
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE status='active'"))['c'];
$total_tasks = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tasks"))['c'];
$total_completed = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM assignments WHERE status='Completed'"))['c'];
$total_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM assignments WHERE status='Pending'"))['c'];
$total_inprogress = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM assignments WHERE status='In Progress'"))['c'];
$total_assignments = $total_completed + $total_pending + $total_inprogress;

$completion_pct = $total_assignments > 0 ? round(($total_completed / $total_assignments) * 100) : 0;

// ---- Attendance % (today) ----
$today = date('Y-m-d');
$present_today = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM attendance WHERE attendance_date='$today' AND status='Present'"))['c'];
$attendance_pct = $total_users > 0 ? round(($present_today / $total_users) * 100) : 0;

// ---- Assignment status breakdown for donut chart ----
$status_labels = ['Completed', 'In Progress', 'Pending'];
$status_values = [$total_completed, $total_inprogress, $total_pending];

// ---- Tasks overdue or due within 2 days ----
$deadline_query = "SELECT t.task_id, t.title, t.deadline, t.priority,
                    GROUP_CONCAT(u.full_name SEPARATOR ', ') AS assignees
                    FROM tasks t
                    LEFT JOIN assignments a ON a.task_id = t.task_id
                    LEFT JOIN users u ON u.user_id = a.user_id
                    WHERE t.deadline IS NOT NULL
                    AND t.deadline <= DATE_ADD(CURDATE(), INTERVAL 2 DAY)
                    GROUP BY t.task_id
                    ORDER BY t.deadline ASC";
$deadline_result = mysqli_query($conn, $deadline_query);

// ---- Tasks created per week (last 6 weeks) for trend ----
$trend_query = "SELECT DATE_FORMAT(created_at, '%Y-%m-%d') AS d, COUNT(*) AS total
                 FROM tasks GROUP BY d ORDER BY d ASC";
$trend_result = mysqli_query($conn, $trend_query);
$trend_labels = [];
$trend_values = [];
while ($row = mysqli_fetch_assoc($trend_result)) {
    $trend_labels[] = $row['d'];
    $trend_values[] = (int)$row['total'];
}

include '../includes/header.php';
?>
<div class="page-wrap">
    <div class="page-header">
        <div>
            <h1>Admin Dashboard</h1>
            <p class="subtitle">Welcome back, <?php echo e($_SESSION['full_name']); ?>. Here's your team's progress at a glance.</p>
        </div>
        <a href="tasks.php" class="btn btn-navy">+ Add New Task</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-num"><?php echo $total_users; ?></span>
            <span class="stat-label">Active Employees</span>
        </div>
        <div class="stat-card black">
            <span class="stat-num"><?php echo $total_tasks; ?></span>
            <span class="stat-label">Total Tasks</span>
        </div>
        <div class="stat-card success">
            <span class="stat-num"><?php echo $total_completed; ?></span>
            <span class="stat-label">Completed Assignments</span>
        </div>
        <div class="stat-card danger">
            <span class="stat-num"><?php echo $total_pending; ?></span>
            <span class="stat-label">Pending Assignments</span>
        </div>
        <div class="stat-card">
            <span class="stat-num"><?php echo $attendance_pct; ?>%</span>
            <span class="stat-label">Attendance Today</span>
        </div>
    </div>

    <div class="panel">
        <h3>Overall Task Completion: <?php echo $completion_pct; ?>%</h3>
        <div class="progress-bar-track">
            <div class="progress-bar-fill" style="width: <?php echo $completion_pct; ?>%;"></div>
        </div>
    </div>

    <div class="charts-grid">
        <div class="panel">
            <h3>Assignment Status Breakdown</h3>
            <?php if ($total_assignments > 0): ?>
                <canvas id="statusPieChart" height="260"></canvas>
            <?php else: ?>
                <p style="color:var(--gray-500); font-size:13px;">No assignments yet. Assign tasks to employees to see this chart.</p>
            <?php endif; ?>
        </div>
        <div class="panel">
            <h3>Tasks Created Over Time</h3>
            <?php if (count($trend_labels) > 0): ?>
                <canvas id="trendChart" height="260"></canvas>
            <?php else: ?>
                <p style="color:var(--gray-500); font-size:13px;">Not enough data yet to plot a trend.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <h3>⚠ Deadline Alerts — Overdue or Due Within 2 Days</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Task</th><th>Priority</th><th>Deadline</th><th>Assigned To</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($deadline_result) === 0): ?>
                    <tr><td colspan="5"><div class="empty-state">No urgent deadlines right now. 🎉</div></td></tr>
                <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($deadline_result)):
                        $is_overdue = strtotime($row['deadline']) < strtotime($today);
                        $row_class = $is_overdue ? 'row-overdue' : 'row-soon';
                        $text_class = $is_overdue ? 'deadline-overdue' : 'deadline-soon';
                    ?>
                    <tr class="<?php echo $row_class; ?>">
                        <td><strong><?php echo e($row['title']); ?></strong></td>
                        <td><span class="badge badge-<?php echo strtolower($row['priority']); ?>"><?php echo e($row['priority']); ?></span></td>
                        <td class="<?php echo $text_class; ?>"><?php echo date('d M Y', strtotime($row['deadline'])); ?> <?php echo $is_overdue ? '(Overdue)' : '(Soon)'; ?></td>
                        <td><?php echo e($row['assignees'] ?: 'Unassigned'); ?></td>
                        <td><span class="badge <?php echo $is_overdue ? 'badge-overdue' : 'badge-pending'; ?>"><?php echo $is_overdue ? 'Overdue' : 'Due Soon'; ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.4/chart.umd.min.js"></script>
<script>
<?php if ($total_assignments > 0): ?>
new Chart(document.getElementById('statusPieChart'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($status_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($status_values); ?>,
            backgroundColor: ['#1e7d4f', '#1f3a93', '#b8860b'],
            borderColor: '#ffffff',
            borderWidth: 2
        }]
    },
    options: { plugins: { legend: { position: 'right', labels: { font: { size: 12 } } } } }
});
<?php endif; ?>

<?php if (count($trend_labels) > 0): ?>
new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($trend_labels); ?>,
        datasets: [{
            label: 'Tasks Created',
            data: <?php echo json_encode($trend_values); ?>,
            borderColor: '#1f3a93',
            backgroundColor: 'rgba(31,58,147,0.08)',
            fill: true,
            tension: 0.3,
            pointBackgroundColor: '#0d0d0d',
            pointRadius: 5
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
<?php endif; ?>
</script>
<?php include '../includes/footer.php'; ?>
