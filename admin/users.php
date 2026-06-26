<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin_login();

$page_title = "Manage Employees";
$base_path = '../';
$errors = [];
$success = '';

// ---- Handle Add ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $department = trim($_POST['department'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($full_name === '') $errors[] = "Full name is required.";
    if ($email === '') $errors[] = "Email is required.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";

    if (empty($errors)) {
        $check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        if (mysqli_stmt_num_rows($check) > 0) {
            $errors[] = "An employee with this email already exists.";
        }
        mysqli_stmt_close($check);
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, department, designation, phone) VALUES (?,?,?,?,?,?)");
        mysqli_stmt_bind_param($stmt, "ssssss", $full_name, $email, $hashed, $department, $designation, $phone);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: users.php?added=1");
            exit();
        } else {
            $errors[] = "Failed to add employee.";
        }
        mysqli_stmt_close($stmt);
    }
}

// ---- Handle Edit ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $user_id = (int)$_POST['user_id'];
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if ($full_name === '') $errors[] = "Full name is required.";
    if ($email === '') $errors[] = "Email is required.";

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, email=?, department=?, designation=?, phone=?, status=? WHERE user_id=?");
        mysqli_stmt_bind_param($stmt, "ssssssi", $full_name, $email, $department, $designation, $phone, $status, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: users.php?updated=1");
            exit();
        } else {
            $errors[] = "Failed to update employee.";
        }
        mysqli_stmt_close($stmt);
    }
}

// ---- Handle Delete ----
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: users.php?deleted=1");
    exit();
}

// ---- Search ----
$search = trim($_GET['search'] ?? '');
$where_sql = '';
$params = [];
$types = '';
if ($search !== '') {
    $where_sql = "WHERE full_name LIKE ? OR email LIKE ?";
    $like = "%$search%";
    $params = [$like, $like];
    $types = 'ss';
}

$sql = "SELECT * FROM users $where_sql ORDER BY created_at DESC";
if (count($params) > 0) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}

// For edit modal pre-fill, fetch single user if editing
$edit_user = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $eid);
    mysqli_stmt_execute($stmt);
    $edit_user = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);
}

include '../includes/header.php';
?>
<div class="page-wrap">
    <div class="page-header">
        <div>
            <h1>Manage Employees</h1>
            <p class="subtitle">Add, update, delete, or search employee records.</p>
        </div>
    </div>

    <?php if (isset($_GET['added'])): ?><div class="alert alert-success">Employee added successfully.</div><?php endif; ?>
    <?php if (isset($_GET['updated'])): ?><div class="alert alert-success">Employee updated successfully.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Employee deleted successfully.</div><?php endif; ?>
    <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $err) echo e($err) . "<br>"; ?></div><?php endif; ?>

    <form method="GET" action="users.php" class="toolbar">
        <div class="search-box">
            <input type="text" name="search" placeholder="Search by name or email..." value="<?php echo e($search); ?>">
            <button type="submit" class="btn btn-navy">Search</button>
        </div>
        <?php if ($search): ?><a href="users.php" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
    </form>

    <div class="panel">
        <h3><?php echo $edit_user ? 'Edit Employee' : 'Add New Employee'; ?></h3>
        <form method="POST" action="users.php">
            <input type="hidden" name="action" value="<?php echo $edit_user ? 'edit' : 'add'; ?>">
            <?php if ($edit_user): ?><input type="hidden" name="user_id" value="<?php echo $edit_user['user_id']; ?>"><?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label>Full Name <span class="required">*</span></label>
                    <input type="text" name="full_name" value="<?php echo e($edit_user['full_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <input type="email" name="email" value="<?php echo e($edit_user['email'] ?? ''); ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Department</label>
                    <input type="text" name="department" value="<?php echo e($edit_user['department'] ?? ''); ?>" placeholder="e.g. Engineering">
                </div>
                <div class="form-group">
                    <label>Designation</label>
                    <input type="text" name="designation" value="<?php echo e($edit_user['designation'] ?? ''); ?>" placeholder="e.g. Software Engineer">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" value="<?php echo e($edit_user['phone'] ?? ''); ?>">
                </div>
                <?php if ($edit_user): ?>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active" <?php echo $edit_user['status']==='active'?'selected':''; ?>>Active</option>
                        <option value="inactive" <?php echo $edit_user['status']==='inactive'?'selected':''; ?>>Inactive</option>
                    </select>
                </div>
                <?php else: ?>
                <div class="form-group">
                    <label>Password <span class="required">*</span></label>
                    <input type="password" name="password" placeholder="Min. 6 characters" required>
                </div>
                <?php endif; ?>
            </div>

            <div style="display:flex; gap:12px; margin-top:6px;">
                <button type="submit" class="btn btn-navy"><?php echo $edit_user ? 'Update Employee' : 'Add Employee'; ?></button>
                <?php if ($edit_user): ?><a href="users.php" class="btn btn-outline">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="panel" style="padding:0;">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>#</th><th>Name</th><th>Email</th><th>Department</th><th>Designation</th><th>Phone</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($result) === 0): ?>
                    <tr><td colspan="9"><div class="empty-state"><div class="big-icon">👥</div><p>No employees found.</p></div></td></tr>
                <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td>#<?php echo $row['user_id']; ?></td>
                        <td><strong><?php echo e($row['full_name']); ?></strong></td>
                        <td><?php echo e($row['email']); ?></td>
                        <td><?php echo e($row['department'] ?: '—'); ?></td>
                        <td><?php echo e($row['designation'] ?: '—'); ?></td>
                        <td><?php echo e($row['phone'] ?: '—'); ?></td>
                        <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo e(ucfirst($row['status'])); ?></span></td>
                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <div class="action-icons">
                                <a href="users.php?edit=<?php echo $row['user_id']; ?>" class="edit">Edit</a>
                                <a href="users.php?delete=<?php echo $row['user_id']; ?>" class="delete" onclick="return confirm('Delete this employee? This will also remove their tasks, attendance, and notifications.');">Delete</a>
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
