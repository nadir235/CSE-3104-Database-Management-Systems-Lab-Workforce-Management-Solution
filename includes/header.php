<?php
// Expects $page_title and $base_path ('' for root pages, '../' for admin/user subfolder pages)
if (!isset($page_title)) { $page_title = "Workforce Management Solution"; }
if (!isset($base_path)) { $base_path = ''; }
$role = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($page_title); ?> | Workforce Management</title>
<link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
</head>
<body>

<?php if ($role): ?>
<header class="navbar">
    <div class="navbar-left">
        <div class="logo-badge">
            <svg viewBox="0 0 64 64" class="logo-icon" xmlns="http://www.w3.org/2000/svg">
                <circle cx="22" cy="20" r="8" fill="none" stroke="#1f3a93" stroke-width="2.5"/>
                <path d="M10 42 C10 32 14 28 22 28 C30 28 34 32 34 42" fill="none" stroke="#1f3a93" stroke-width="2.5" stroke-linecap="round"/>
                <circle cx="44" cy="16" r="6" fill="none" stroke="#ffffff" stroke-width="2.2"/>
                <path d="M34 36 C34 28 38 25 44 25 C50 25 54 28 54 36" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round"/>
                <rect x="6" y="46" width="52" height="6" rx="2" fill="#1f3a93"/>
            </svg>
        </div>
        <div class="brand-text">
            <span class="brand-name">TeamSync</span>
            <span class="brand-sub">Workforce Management</span>
        </div>
    </div>

    <?php if ($role === 'admin'): ?>
    <nav class="navbar-links">
        <a href="<?php echo $base_path; ?>admin/dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='dashboard.php')?'active':''; ?>">Dashboard</a>
        <a href="<?php echo $base_path; ?>admin/users.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='users.php')?'active':''; ?>">Employees</a>
        <a href="<?php echo $base_path; ?>admin/tasks.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='tasks.php')?'active':''; ?>">Tasks</a>
        <a href="<?php echo $base_path; ?>admin/assignments.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='assignments.php')?'active':''; ?>">Assignments</a>
        <a href="<?php echo $base_path; ?>admin/attendance.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='attendance.php')?'active':''; ?>">Attendance</a>
        <a href="<?php echo $base_path; ?>admin/notifications.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='notifications.php')?'active':''; ?>">Notifications</a>
    </nav>
    <?php elseif ($role === 'user'): ?>
    <nav class="navbar-links">
        <a href="<?php echo $base_path; ?>user/dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='dashboard.php')?'active':''; ?>">My Tasks</a>
        <a href="<?php echo $base_path; ?>user/attendance.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='attendance.php')?'active':''; ?>">Attendance</a>
        <a href="<?php echo $base_path; ?>user/notifications.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='notifications.php')?'active':''; ?>">
            Notifications
            <?php if (!empty($unread_count)): ?><span class="notif-dot"><?php echo $unread_count; ?></span><?php endif; ?>
        </a>
    </nav>
    <?php endif; ?>

    <div class="navbar-right">
        <span class="user-chip">
            <span class="role-dot role-<?php echo e($role); ?>"></span>
            <?php echo e($_SESSION['full_name'] ?? ''); ?>
            <small>(<?php echo e(ucfirst($role)); ?>)</small>
        </span>
        <a href="<?php echo $base_path; ?>logout.php" class="btn-logout">Logout</a>
    </div>
</header>
<?php endif; ?>
