<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_user_login();

$page_title = "My Attendance";
$base_path = '../';
$user_id = current_user_id();

$unread_count = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS c FROM notifications WHERE (user_id = $user_id OR user_id IS NULL) AND is_read = 0"))['c'];

$today = date('Y-m-d');
$success = '';

// ---- Handle Mark Present ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_present') {
    $stmt = mysqli_prepare($conn, "INSERT INTO attendance (user_id, attendance_date, status) VALUES (?, ?, 'Present')
                                    ON DUPLICATE KEY UPDATE status = 'Present'");
    mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: attendance.php?marked=1");
    exit();
}

// Check if already marked today
$check = mysqli_prepare($conn, "SELECT status FROM attendance WHERE user_id=? AND attendance_date=?");
mysqli_stmt_bind_param($check, "is", $user_id, $today);
mysqli_stmt_execute($check);
$today_record = mysqli_stmt_get_result($check)->fetch_assoc();
mysqli_stmt_close($check);

// History (last 30 days)
$history_stmt = mysqli_prepare($conn, "SELECT * FROM attendance WHERE user_id = ? ORDER BY attendance_date DESC LIMIT 30");
mysqli_stmt_bind_param($history_stmt, "i", $user_id);
mysqli_stmt_execute($history_stmt);
$history_result = mysqli_stmt_get_result($history_stmt);

// Overall stats
$present_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM attendance WHERE user_id=$user_id AND status='Present'"))['c'];
$absent_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM attendance WHERE user_id=$user_id AND status='Absent'"))['c'];
$late_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM attendance WHERE user_id=$user_id AND status='Late'"))['c'];

include '../includes/header.php';
?>
<div class="page-wrap">
    <div class="page-header">
        <div>
            <h1>My Attendance</h1>
            <p class="subtitle">Mark your attendance for today and view your history.</p>
        </div>
    </div>

    <?php if (isset($_GET['marked'])): ?><div class="alert alert-success">Attendance marked for today. Have a great day!</div><?php endif; ?>

    <div class="attendance-today-box <?php echo $today_record ? 'already-marked' : ''; ?>">
        <h3><?php echo date('l, d F Y'); ?></h3>
        <?php if ($today_record): ?>
            <p>You're marked as <strong><?php echo e($today_record['status']); ?></strong> for today.</p>
        <?php else: ?>
            <p>You haven't marked your attendance for today yet.</p>
            <form method="POST" action="attendance.php">
                <input type="hidden" name="action" value="mark_present">
                <button type="submit" class="btn">Mark Present</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="stats-grid">
        <div class="stat-card success"><span class="stat-num"><?php echo $present_total; ?></span><span class="stat-label">Days Present</span></div>
        <div class="stat-card danger"><span class="stat-num"><?php echo $absent_total; ?></span><span class="stat-label">Days Absent</span></div>
        <div class="stat-card black"><span class="stat-num"><?php echo $late_total; ?></span><span class="stat-label">Days Late</span></div>
    </div>

    <div class="panel" style="padding:0;">
        <h3 style="padding:22px 22px 0;">Attendance History (Last 30 Days)</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (mysqli_num_rows($history_result) === 0): ?>
                    <tr><td colspan="2"><div class="empty-state"><p>No attendance records yet.</p></div></td></tr>
                <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($history_result)): ?>
                    <tr>
                        <td><?php echo date('l, d M Y', strtotime($row['attendance_date'])); ?></td>
                        <td><span class="badge badge-<?php echo strtolower($row['status']); ?>"><?php echo e($row['status']); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
