<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin_login();

$page_title = "Attendance Tracking";
$base_path = '../';
$errors = [];

// ---- Handle Mark/Edit attendance (admin can set status for any user/date) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark') {
    $user_id = (int)$_POST['user_id'];
    $att_date = $_POST['attendance_date'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'Present';

    if (!in_array($status, ['Present','Absent','Late'])) {
        $errors[] = "Invalid attendance status.";
    } else {
        // Upsert: if a record exists for this user+date, update it; otherwise insert
        $stmt = mysqli_prepare($conn, "INSERT INTO attendance (user_id, attendance_date, status) VALUES (?,?,?)
                                        ON DUPLICATE KEY UPDATE status = VALUES(status)");
        mysqli_stmt_bind_param($stmt, "iss", $user_id, $att_date, $status);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: attendance.php?marked=1");
            exit();
        } else {
            $errors[] = "Failed to save attendance.";
        }
        mysqli_stmt_close($stmt);
    }
}

// ---- Filters ----
$filter_date = $_GET['date'] ?? date('Y-m-d');
$filter_user = $_GET['user_id'] ?? '';

$where = ["a.attendance_date = ?"];
$params = [$filter_date];
$types = 's';
if ($filter_user !== '' && is_numeric($filter_user)) {
    $where[] = "a.user_id = ?";
    $params[] = (int)$filter_user;
    $types .= 'i';
}
$where_sql = "WHERE " . implode(" AND ", $where);

// Get attendance for selected date, LEFT JOIN so users with no record still show as "Not Marked"
$sql = "SELECT u.user_id, u.full_name, u.department, a.status, a.attendance_id
        FROM users u
        LEFT JOIN attendance a ON a.user_id = u.user_id AND a.attendance_date = ?
        WHERE u.status = 'active'" . ($filter_user !== '' && is_numeric($filter_user) ? " AND u.user_id = ?" : "") . "
        ORDER BY u.full_name";

$stmt = mysqli_prepare($conn, $sql);
if ($filter_user !== '' && is_numeric($filter_user)) {
    mysqli_stmt_bind_param($stmt, "si", $filter_date, $filter_user);
} else {
    mysqli_stmt_bind_param($stmt, "s", $filter_date);
}
mysqli_stmt_execute($stmt);
$attendance_result = mysqli_stmt_get_result($stmt);

$all_users = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE status='active' ORDER BY full_name");

// Overall stats for the selected date
$present_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM attendance WHERE attendance_date='$filter_date' AND status='Present'"))['c'];
$absent_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM attendance WHERE attendance_date='$filter_date' AND status='Absent'"))['c'];
$late_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM attendance WHERE attendance_date='$filter_date' AND status='Late'"))['c'];

include '../includes/header.php';
?>
<div class="page-wrap">
    <div class="page-header">
        <div>
            <h1>Attendance Tracking</h1>
            <p class="subtitle">View and manage employee attendance records.</p>
        </div>
    </div>

    <?php if (isset($_GET['marked'])): ?><div class="alert alert-success">Attendance saved successfully.</div><?php endif; ?>
    <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $err) echo e($err) . "<br>"; ?></div><?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card success"><span class="stat-num"><?php echo $present_count; ?></span><span class="stat-label">Present</span></div>
        <div class="stat-card danger"><span class="stat-num"><?php echo $absent_count; ?></span><span class="stat-label">Absent</span></div>
        <div class="stat-card black"><span class="stat-num"><?php echo $late_count; ?></span><span class="stat-label">Late</span></div>
    </div>

    <form method="GET" action="attendance.php" class="toolbar">
        <div class="filter-bar">
            <label style="font-size:13px; font-weight:600;">Date:</label>
            <input type="date" name="date" value="<?php echo e($filter_date); ?>" onchange="this.form.submit()" style="width:auto;">
            <select name="user_id" onchange="this.form.submit()">
                <option value="">All Employees</option>
                <?php mysqli_data_seek($all_users, 0); while ($u = mysqli_fetch_assoc($all_users)): ?>
                    <option value="<?php echo $u['user_id']; ?>" <?php echo ($filter_user==$u['user_id'])?'selected':''; ?>><?php echo e($u['full_name']); ?></option>
                <?php endwhile; ?>
            </select>
        </div>
    </form>

    <div class="panel" style="padding:0;">
        <h3 style="padding:22px 22px 0;">Attendance for <?php echo date('d M Y', strtotime($filter_date)); ?></h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Employee</th><th>Department</th><th>Status</th><th>Mark / Update</th></tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($attendance_result) === 0): ?>
                    <tr><td colspan="4"><div class="empty-state"><div class="big-icon">🗓️</div><p>No employees found.</p></div></td></tr>
                <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($attendance_result)):
                        $status = $row['status'] ?? null;
                        $badge_class = $status ? 'badge-'.strtolower($status) : '';
                    ?>
                    <tr>
                        <td><strong><?php echo e($row['full_name']); ?></strong></td>
                        <td><?php echo e($row['department'] ?? '—'); ?></td>
                        <td><?php echo $status ? '<span class="badge '.$badge_class.'">'.e($status).'</span>' : '<span class="badge" style="background:var(--gray-100); color:var(--gray-500);">Not Marked</span>'; ?></td>
                        <td>
                            <form method="POST" action="attendance.php" style="display:flex; gap:8px; align-items:center;">
                                <input type="hidden" name="action" value="mark">
                                <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                                <input type="hidden" name="attendance_date" value="<?php echo e($filter_date); ?>">
                                <select name="status" style="padding:6px 8px; font-size:12.5px; width:auto;">
                                    <option value="Present" <?php echo $status==='Present'?'selected':''; ?>>Present</option>
                                    <option value="Absent" <?php echo $status==='Absent'?'selected':''; ?>>Absent</option>
                                    <option value="Late" <?php echo $status==='Late'?'selected':''; ?>>Late</option>
                                </select>
                                <button type="submit" class="btn btn-navy btn-sm">Save</button>
                            </form>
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
