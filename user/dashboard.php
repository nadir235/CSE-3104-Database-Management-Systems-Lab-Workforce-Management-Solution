<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_user_login();

$page_title = "My Tasks";
$base_path = '../';
$user_id = current_user_id();

// Unread notification count for navbar badge
$unread_count = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS c FROM notifications WHERE (user_id = $user_id OR user_id IS NULL) AND is_read = 0"))['c'];

// ---- Handle status update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $assignment_id = (int)$_POST['assignment_id'];
    $status = $_POST['status'] ?? 'Pending';
    if (in_array($status, ['Pending','In Progress','Completed'])) {
        // Ensure the assignment belongs to this user (security check)
        $stmt = mysqli_prepare($conn, "UPDATE assignments SET status=? WHERE assignment_id=? AND user_id=?");
        mysqli_stmt_bind_param($stmt, "sii", $status, $assignment_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header("Location: dashboard.php?updated=1");
        exit();
    }
}

$today = date('Y-m-d');
$tasks_query = "SELECT a.assignment_id, a.status, t.title, t.description, t.priority, t.deadline
                 FROM assignments a
                 JOIN tasks t ON t.task_id = a.task_id
                 WHERE a.user_id = ?
                 ORDER BY (t.deadline IS NULL), t.deadline ASC";
$stmt = mysqli_prepare($conn, $tasks_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$tasks_result = mysqli_stmt_get_result($stmt);

$total = mysqli_num_rows($tasks_result);
mysqli_data_seek($tasks_result, 0);
$completed = 0; $pending = 0; $inprogress = 0;
$rows = [];
while ($r = mysqli_fetch_assoc($tasks_result)) {
    $rows[] = $r;
    if ($r['status'] === 'Completed') $completed++;
    elseif ($r['status'] === 'In Progress') $inprogress++;
    else $pending++;
}

include '../includes/header.php';
?>
<div class="page-wrap">
    <div class="page-header">
        <div>
            <h1>My Tasks</h1>
            <p class="subtitle">Welcome, <?php echo e($_SESSION['full_name']); ?>. Here are your assigned tasks and deadlines.</p>
        </div>
    </div>

    <?php if (isset($_GET['updated'])): ?><div class="alert alert-success">Task status updated.</div><?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card"><span class="stat-num"><?php echo $total; ?></span><span class="stat-label">Total Tasks</span></div>
        <div class="stat-card success"><span class="stat-num"><?php echo $completed; ?></span><span class="stat-label">Completed</span></div>
        <div class="stat-card black"><span class="stat-num"><?php echo $inprogress; ?></span><span class="stat-label">In Progress</span></div>
        <div class="stat-card danger"><span class="stat-num"><?php echo $pending; ?></span><span class="stat-label">Pending</span></div>
    </div>

    <div class="panel">
        <h3>Your Assigned Tasks</h3>
        <?php if (count($rows) === 0): ?>
            <div class="empty-state"><div class="big-icon">📭</div><p>No tasks assigned to you yet. Check back soon!</p></div>
        <?php else: ?>
            <div class="task-card-grid">
                <?php foreach ($rows as $row):
                    $card_class = '';
                    $deadline_note = '';
                    if ($row['deadline'] && $row['status'] !== 'Completed') {
                        if (strtotime($row['deadline']) < strtotime($today)) {
                            $card_class = 'overdue'; $deadline_note = ' — Overdue!';
                        } elseif (strtotime($row['deadline']) <= strtotime("+2 days", strtotime($today))) {
                            $card_class = 'soon'; $deadline_note = ' — Due Soon';
                        }
                    }
                ?>
                <div class="task-card <?php echo $card_class; ?>">
                    <h4><?php echo e($row['title']); ?></h4>
                    <p class="desc"><?php echo e($row['description'] ?: 'No description provided.'); ?></p>
                    <div class="task-meta">
                        <span class="badge badge-<?php echo strtolower($row['priority']); ?>"><?php echo e($row['priority']); ?> Priority</span>
                        <span style="color: <?php echo $card_class==='overdue' ? 'var(--danger)' : ($card_class==='soon' ? 'var(--warning)' : 'var(--gray-500)'); ?>; font-weight:<?php echo $card_class ? '700' : '400'; ?>;">
                            <?php echo $row['deadline'] ? date('d M Y', strtotime($row['deadline'])).$deadline_note : 'No deadline'; ?>
                        </span>
                    </div>
                    <form method="POST" action="dashboard.php">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="assignment_id" value="<?php echo $row['assignment_id']; ?>">
                        <select name="status" onchange="this.form.submit()">
                            <option value="Pending" <?php echo $row['status']==='Pending'?'selected':''; ?>>Pending</option>
                            <option value="In Progress" <?php echo $row['status']==='In Progress'?'selected':''; ?>>In Progress</option>
                            <option value="Completed" <?php echo $row['status']==='Completed'?'selected':''; ?>>Completed</option>
                        </select>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
