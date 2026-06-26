<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_user_login();

$page_title = "Notifications";
$base_path = '../';
$user_id = current_user_id();

// ---- Handle mark as read ----
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $nid = (int)$_GET['mark_read'];
    // Only allow marking notifications that belong to this user or are broadcasts
    $stmt = mysqli_prepare($conn, "UPDATE notifications SET is_read=1 WHERE notification_id=? AND (user_id=? OR user_id IS NULL)");
    mysqli_stmt_bind_param($stmt, "ii", $nid, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: notifications.php");
    exit();
}

// ---- Handle mark all as read ----
if (isset($_GET['mark_all_read'])) {
    $stmt = mysqli_prepare($conn, "UPDATE notifications SET is_read=1 WHERE (user_id=? OR user_id IS NULL)");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: notifications.php?all_read=1");
    exit();
}

$unread_count = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS c FROM notifications WHERE (user_id = $user_id OR user_id IS NULL) AND is_read = 0"))['c'];

$stmt = mysqli_prepare($conn, "SELECT * FROM notifications WHERE (user_id = ? OR user_id IS NULL) ORDER BY created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$notif_result = mysqli_stmt_get_result($stmt);

include '../includes/header.php';
?>
<div class="page-wrap">
    <div class="page-header">
        <div>
            <h1>Notifications</h1>
            <p class="subtitle">Stay up to date with reminders and announcements from your admin.</p>
        </div>
        <?php if ($unread_count > 0): ?>
            <a href="notifications.php?mark_all_read=1" class="btn btn-outline">Mark All as Read</a>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['all_read'])): ?><div class="alert alert-success">All notifications marked as read.</div><?php endif; ?>

    <div class="notif-list">
        <?php if (mysqli_num_rows($notif_result) === 0): ?>
            <div class="empty-state"><div class="big-icon">🔔</div><p>No notifications yet.</p></div>
        <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($notif_result)): ?>
            <div class="notif-item <?php echo !$row['is_read'] ? 'unread' : ''; ?>">
                <div>
                    <div class="notif-text"><?php echo e($row['message']); ?></div>
                    <div class="notif-time"><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></div>
                </div>
                <?php if (!$row['is_read']): ?>
                    <a href="notifications.php?mark_read=<?php echo $row['notification_id']; ?>" class="btn btn-navy btn-sm">Mark Read</a>
                <?php else: ?>
                    <span class="badge" style="background:var(--gray-100); color:var(--gray-500);">Read</span>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
