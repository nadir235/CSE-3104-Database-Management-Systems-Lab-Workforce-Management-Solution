<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin_login();

$page_title = "Notifications";
$base_path = '../';
$errors = [];

// ---- Handle Send ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send') {
    $message = trim($_POST['message'] ?? '');
    $target = $_POST['target'] ?? 'all';

    if ($message === '') {
        $errors[] = "Notification message cannot be empty.";
    } else {
        if ($target === 'all') {
            $stmt = mysqli_prepare($conn, "INSERT INTO notifications (user_id, message) VALUES (NULL, ?)");
            mysqli_stmt_bind_param($stmt, "s", $message);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $user_id = (int)$target;
            $stmt = mysqli_prepare($conn, "INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "is", $user_id, $message);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        header("Location: notifications.php?sent=1");
        exit();
    }
}

// ---- Handle Delete ----
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM notifications WHERE notification_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: notifications.php?deleted=1");
    exit();
}

$active_users = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE status='active' ORDER BY full_name");

$history_query = "SELECT n.*, u.full_name
                   FROM notifications n
                   LEFT JOIN users u ON u.user_id = n.user_id
                   ORDER BY n.created_at DESC
                   LIMIT 50";
$history_result = mysqli_query($conn, $history_query);

include '../includes/header.php';
?>
<div class="page-wrap">
    <div class="page-header">
        <div>
            <h1>Notifications</h1>
            <p class="subtitle">Send reminders and announcements to all employees or a specific employee.</p>
        </div>
    </div>

    <?php if (isset($_GET['sent'])): ?><div class="alert alert-success">Notification sent successfully.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Notification deleted.</div><?php endif; ?>
    <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $err) echo e($err) . "<br>"; ?></div><?php endif; ?>

    <div class="panel">
        <h3>Send a Notification</h3>
        <form method="POST" action="notifications.php">
            <input type="hidden" name="action" value="send">
            <div class="form-group">
                <label>Send To</label>
                <select name="target">
                    <option value="all">All Employees (Broadcast)</option>
                    <?php mysqli_data_seek($active_users, 0); while ($u = mysqli_fetch_assoc($active_users)): ?>
                        <option value="<?php echo $u['user_id']; ?>"><?php echo e($u['full_name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Message <span class="required">*</span></label>
                <textarea name="message" placeholder="e.g. Reminder: Weekly standup meeting at 10 AM tomorrow." required></textarea>
            </div>
            <button type="submit" class="btn btn-navy">Send Notification</button>
        </form>
    </div>

    <div class="panel">
        <h3>Recent Notifications (Last 50)</h3>
        <div class="notif-list">
            <?php if (mysqli_num_rows($history_result) === 0): ?>
                <div class="empty-state"><div class="big-icon">🔔</div><p>No notifications sent yet.</p></div>
            <?php else: ?>
                <?php while ($row = mysqli_fetch_assoc($history_result)): ?>
                <div class="notif-item">
                    <div>
                        <div class="notif-text">
                            <strong><?php echo $row['user_id'] ? e($row['full_name']) : 'Broadcast to All Employees'; ?>:</strong>
                            <?php echo e($row['message']); ?>
                        </div>
                        <div class="notif-time">
                            <?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?>
                            <?php echo $row['is_read'] ? ' · Read' : ' · Unread'; ?>
                        </div>
                    </div>
                    <a href="notifications.php?delete=<?php echo $row['notification_id']; ?>" class="action-icons" style="background:#fbe9e7; color:var(--danger); padding:6px 10px; border-radius:6px; font-size:12px; font-weight:600;" onclick="return confirm('Delete this notification?');">Delete</a>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
