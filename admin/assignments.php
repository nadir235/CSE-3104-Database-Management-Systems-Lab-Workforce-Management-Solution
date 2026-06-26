<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin_login();

$page_title = "Work Assignment";
$base_path = '../';
$errors = [];

// ---- Handle Assign ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign') {
    $task_id = (int)$_POST['task_id'];
    $user_ids = $_POST['user_ids'] ?? [];

    if (empty($user_ids)) {
        $errors[] = "Please select at least one employee.";
    } else {
        foreach ($user_ids as $uid) {
            $uid = (int)$uid;
            // Avoid duplicate assignment of same task to same user
            $check = mysqli_prepare($conn, "SELECT assignment_id FROM assignments WHERE task_id=? AND user_id=?");
            mysqli_stmt_bind_param($check, "ii", $task_id, $uid);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            $already = mysqli_stmt_num_rows($check) > 0;
            mysqli_stmt_close($check);

            if (!$already) {
                $stmt = mysqli_prepare($conn, "INSERT INTO assignments (task_id, user_id, status) VALUES (?,?,'Pending')");
                mysqli_stmt_bind_param($stmt, "ii", $task_id, $uid);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                // Auto-notify the employee
                $task_title_res = mysqli_query($conn, "SELECT title FROM tasks WHERE task_id=$task_id");
                $task_title = mysqli_fetch_assoc($task_title_res)['title'] ?? 'a task';
                $msg = "You have been assigned a new task: \"$task_title\".";
                $notif = mysqli_prepare($conn, "INSERT INTO notifications (user_id, message) VALUES (?,?)");
                mysqli_stmt_bind_param($notif, "is", $uid, $msg);
                mysqli_stmt_execute($notif);
                mysqli_stmt_close($notif);
            }
        }
        header("Location: assignments.php?assigned=1");
        exit();
    }
}

// ---- Handle status update by admin ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $assignment_id = (int)$_POST['assignment_id'];
    $status = $_POST['status'] ?? 'Pending';
    if (in_array($status, ['Pending','In Progress','Completed'])) {
        $stmt = mysqli_prepare($conn, "UPDATE assignments SET status=? WHERE assignment_id=?");
        mysqli_stmt_bind_param($stmt, "si", $status, $assignment_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header("Location: assignments.php?updated=1");
        exit();
    }
}

// ---- Handle Remove Assignment ----
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $id = (int)$_GET['remove'];
    $stmt = mysqli_prepare($conn, "DELETE FROM assignments WHERE assignment_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: assignments.php?removed=1");
    exit();
}

$tasks = mysqli_query($conn, "SELECT task_id, title, deadline FROM tasks ORDER BY title");
$active_users = mysqli_query($conn, "SELECT user_id, full_name, department FROM users WHERE status='active' ORDER BY full_name");

$assignments_query = "SELECT a.*, t.title, t.deadline, t.priority, u.full_name, u.department
                       FROM assignments a
                       JOIN tasks t ON t.task_id = a.task_id
                       JOIN users u ON u.user_id = a.user_id
                       ORDER BY a.assigned_at DESC";
$assignments_result = mysqli_query($conn, $assignments_query);

include '../includes/header.php';
?>
<div class="page-wrap">
    <div class="page-header">
        <div>
            <h1>Work Assignment</h1>
            <p class="subtitle">Assign tasks to employees and track their deadlines and progress.</p>
        </div>
    </div>

    <?php if (isset($_GET['assigned'])): ?><div class="alert alert-success">Task(s) assigned successfully. Employees have been notified.</div><?php endif; ?>
    <?php if (isset($_GET['updated'])): ?><div class="alert alert-success">Assignment status updated.</div><?php endif; ?>
    <?php if (isset($_GET['removed'])): ?><div class="alert alert-success">Assignment removed.</div><?php endif; ?>
    <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $err) echo e($err) . "<br>"; ?></div><?php endif; ?>

    <div class="panel">
        <h3>Assign a Task</h3>
        <form method="POST" action="assignments.php">
            <input type="hidden" name="action" value="assign">
            <div class="form-group">
                <label>Select Task <span class="required">*</span></label>
                <select name="task_id" required>
                    <option value="">-- Choose a task --</option>
                    <?php mysqli_data_seek($tasks, 0); while ($t = mysqli_fetch_assoc($tasks)): ?>
                        <option value="<?php echo $t['task_id']; ?>">
                            <?php echo e($t['title']); ?> <?php echo $t['deadline'] ? '(Deadline: '.date('d M Y', strtotime($t['deadline'])).')' : ''; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Assign To Employee(s) <span class="required">*</span></label>
                <select name="user_ids[]" multiple style="min-height:120px;" required>
                    <?php mysqli_data_seek($active_users, 0); while ($u = mysqli_fetch_assoc($active_users)): ?>
                        <option value="<?php echo $u['user_id']; ?>"><?php echo e($u['full_name']); ?><?php echo $u['department'] ? ' — '.e($u['department']) : ''; ?></option>
                    <?php endwhile; ?>
                </select>
                <small style="color:var(--gray-500); font-size:12px;">Hold Ctrl (Windows) or Cmd (Mac) to select multiple employees.</small>
            </div>
            <button type="submit" class="btn btn-navy">Assign Task</button>
        </form>
    </div>

    <div class="panel" style="padding:0;">
        <h3 style="padding:22px 22px 0;">All Assignments</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Task</th><th>Priority</th><th>Employee</th><th>Deadline</th><th>Status</th><th>Assigned On</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($assignments_result) === 0): ?>
                    <tr><td colspan="7"><div class="empty-state"><div class="big-icon">📌</div><p>No assignments yet. Assign a task above.</p></div></td></tr>
                <?php else: ?>
                    <?php $today = date('Y-m-d'); while ($row = mysqli_fetch_assoc($assignments_result)):
                        $deadline_class = '';
                        if ($row['deadline'] && $row['status'] !== 'Completed') {
                            if (strtotime($row['deadline']) < strtotime($today)) $deadline_class = 'deadline-overdue';
                            elseif (strtotime($row['deadline']) <= strtotime("+2 days", strtotime($today))) $deadline_class = 'deadline-soon';
                        }
                        $badge_class = ['Pending'=>'badge-pending','In Progress'=>'badge-inprogress','Completed'=>'badge-completed'][$row['status']];
                    ?>
                    <tr>
                        <td><strong><?php echo e($row['title']); ?></strong></td>
                        <td><span class="badge badge-<?php echo strtolower($row['priority']); ?>"><?php echo e($row['priority']); ?></span></td>
                        <td><?php echo e($row['full_name']); ?><?php echo $row['department'] ? ' <small style="color:var(--gray-500);">('.e($row['department']).')</small>' : ''; ?></td>
                        <td class="<?php echo $deadline_class; ?>"><?php echo $row['deadline'] ? date('d M Y', strtotime($row['deadline'])) : '—'; ?></td>
                        <td>
                            <form method="POST" action="assignments.php" style="display:inline-flex; align-items:center; gap:6px;">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="assignment_id" value="<?php echo $row['assignment_id']; ?>">
                                <select name="status" onchange="this.form.submit()" style="padding:5px 8px; font-size:12px;">
                                    <?php foreach (['Pending','In Progress','Completed'] as $s): ?>
                                        <option value="<?php echo $s; ?>" <?php echo $row['status']===$s?'selected':''; ?>><?php echo $s; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td><?php echo date('d M Y', strtotime($row['assigned_at'])); ?></td>
                        <td>
                            <div class="action-icons">
                                <a href="assignments.php?remove=<?php echo $row['assignment_id']; ?>" class="delete" onclick="return confirm('Remove this assignment?');">Remove</a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
