<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin_login();

$page_title = "Manage Tasks";
$base_path = '../';
$errors = [];

// ---- Handle Add ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';
    $deadline = $_POST['deadline'] ?? '';

    if ($title === '') $errors[] = "Task title is required.";
    if (!in_array($priority, ['Low','Medium','High'])) $errors[] = "Invalid priority.";

    if (empty($errors)) {
        $deadline = $deadline === '' ? null : $deadline;
        $created_by = current_admin_id();
        $stmt = mysqli_prepare($conn, "INSERT INTO tasks (title, description, priority, deadline, created_by) VALUES (?,?,?,?,?)");
        mysqli_stmt_bind_param($stmt, "sssss", $title, $description, $priority, $deadline, $created_by);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: tasks.php?added=1");
            exit();
        } else {
            $errors[] = "Failed to add task.";
        }
        mysqli_stmt_close($stmt);
    }
}

// ---- Handle Edit ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $task_id = (int)$_POST['task_id'];
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';
    $deadline = $_POST['deadline'] ?? '';

    if ($title === '') $errors[] = "Task title is required.";

    if (empty($errors)) {
        $deadline = $deadline === '' ? null : $deadline;
        $stmt = mysqli_prepare($conn, "UPDATE tasks SET title=?, description=?, priority=?, deadline=? WHERE task_id=?");
        mysqli_stmt_bind_param($stmt, "ssssi", $title, $description, $priority, $deadline, $task_id);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: tasks.php?updated=1");
            exit();
        } else {
            $errors[] = "Failed to update task.";
        }
        mysqli_stmt_close($stmt);
    }
}

// ---- Handle Delete ----
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM tasks WHERE task_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: tasks.php?deleted=1");
    exit();
}

// ---- Search ----
$search = trim($_GET['search'] ?? '');
$where_sql = '';
$params = [];
$types = '';
if ($search !== '') {
    $where_sql = "WHERE title LIKE ? OR description LIKE ?";
    $like = "%$search%";
    $params = [$like, $like];
    $types = 'ss';
}

$today = date('Y-m-d');
$sql = "SELECT t.*,
        (SELECT COUNT(*) FROM assignments a WHERE a.task_id = t.task_id) AS assignee_count
        FROM tasks t $where_sql ORDER BY t.created_at DESC";
if (count($params) > 0) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}

$edit_task = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM tasks WHERE task_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $eid);
    mysqli_stmt_execute($stmt);
    $edit_task = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);
}

include '../includes/header.php';
?>
<div class="page-wrap">
    <div class="page-header">
        <div>
            <h1>Manage Tasks</h1>
            <p class="subtitle">Add, update, delete, or search tasks. Assign them to employees from the Assignments page.</p>
        </div>
        <a href="assignments.php" class="btn btn-outline">Go to Assignments →</a>
    </div>

    <?php if (isset($_GET['added'])): ?><div class="alert alert-success">Task added successfully.</div><?php endif; ?>
    <?php if (isset($_GET['updated'])): ?><div class="alert alert-success">Task updated successfully.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Task deleted successfully.</div><?php endif; ?>
    <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $err) echo e($err) . "<br>"; ?></div><?php endif; ?>

    <form method="GET" action="tasks.php" class="toolbar">
        <div class="search-box">
            <input type="text" name="search" placeholder="Search by title or description..." value="<?php echo e($search); ?>">
            <button type="submit" class="btn btn-navy">Search</button>
        </div>
        <?php if ($search): ?><a href="tasks.php" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
    </form>

    <div class="panel">
        <h3><?php echo $edit_task ? 'Edit Task' : 'Add New Task'; ?></h3>
        <form method="POST" action="tasks.php">
            <input type="hidden" name="action" value="<?php echo $edit_task ? 'edit' : 'add'; ?>">
            <?php if ($edit_task): ?><input type="hidden" name="task_id" value="<?php echo $edit_task['task_id']; ?>"><?php endif; ?>

            <div class="form-group">
                <label>Task Title <span class="required">*</span></label>
                <input type="text" name="title" value="<?php echo e($edit_task['title'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description"><?php echo e($edit_task['description'] ?? ''); ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Priority</label>
                    <select name="priority">
                        <?php foreach (['Low','Medium','High'] as $p): ?>
                            <option value="<?php echo $p; ?>" <?php echo (($edit_task['priority'] ?? 'Medium')===$p)?'selected':''; ?>><?php echo $p; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Deadline</label>
                    <input type="date" name="deadline" value="<?php echo e($edit_task['deadline'] ?? ''); ?>">
                </div>
            </div>

            <div style="display:flex; gap:12px; margin-top:6px;">
                <button type="submit" class="btn btn-navy"><?php echo $edit_task ? 'Update Task' : 'Add Task'; ?></button>
                <?php if ($edit_task): ?><a href="tasks.php" class="btn btn-outline">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="panel" style="padding:0;">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>#</th><th>Title</th><th>Priority</th><th>Deadline</th><th>Assigned To</th><th>Created</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($result) === 0): ?>
                    <tr><td colspan="7"><div class="empty-state"><div class="big-icon">📋</div><p>No tasks found.</p></div></td></tr>
                <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($result)):
                        $row_class = '';
                        $deadline_class = '';
                        $deadline_note = '';
                        if ($row['deadline']) {
                            if (strtotime($row['deadline']) < strtotime($today)) {
                                $row_class = 'row-overdue'; $deadline_class = 'deadline-overdue'; $deadline_note = ' (Overdue)';
                            } elseif (strtotime($row['deadline']) <= strtotime("+2 days", strtotime($today))) {
                                $row_class = 'row-soon'; $deadline_class = 'deadline-soon'; $deadline_note = ' (Soon)';
                            }
                        }
                    ?>
                    <tr class="<?php echo $row_class; ?>">
                        <td>#<?php echo $row['task_id']; ?></td>
                        <td><strong><?php echo e($row['title']); ?></strong></td>
                        <td><span class="badge badge-<?php echo strtolower($row['priority']); ?>"><?php echo e($row['priority']); ?></span></td>
                        <td class="<?php echo $deadline_class; ?>"><?php echo $row['deadline'] ? date('d M Y', strtotime($row['deadline'])).$deadline_note : '—'; ?></td>
                        <td><?php echo $row['assignee_count']; ?> employee(s)</td>
                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <div class="action-icons">
                                <a href="tasks.php?edit=<?php echo $row['task_id']; ?>" class="edit">Edit</a>
                                <a href="tasks.php?delete=<?php echo $row['task_id']; ?>" class="delete" onclick="return confirm('Delete this task? This will remove all its assignments too.');">Delete</a>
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
