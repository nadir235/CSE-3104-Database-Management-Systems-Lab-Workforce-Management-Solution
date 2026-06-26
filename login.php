<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

if (is_logged_in()) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: user/dashboard.php");
    }
    exit();
}

$error = '';
$email = '';
$selected_role = $_GET['role'] ?? 'user';
if (!in_array($selected_role, ['admin', 'user'])) $selected_role = 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $selected_role = $_POST['role'] ?? 'user';

    if ($email === '' || $password === '') {
        $error = "Please enter both email and password.";
    } elseif ($selected_role === 'admin') {
        $stmt = mysqli_prepare($conn, "SELECT admin_id, full_name, email, password FROM admins WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $admin = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['full_name'] = $admin['full_name'];
            $_SESSION['email'] = $admin['email'];
            $_SESSION['role'] = 'admin';
            header("Location: admin/dashboard.php");
            exit();
        } else {
            $error = "Invalid admin email or password.";
        }
    } else {
        $stmt = mysqli_prepare($conn, "SELECT user_id, full_name, email, password, status FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'inactive') {
                $error = "Your account has been deactivated. Please contact your administrator.";
            } else {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = 'user';
                header("Location: user/dashboard.php");
                exit();
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | TeamSync Workforce Management</title>
<link rel="stylesheet" href="assets/css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-banner">
            <svg viewBox="0 0 64 64" class="logo-icon" xmlns="http://www.w3.org/2000/svg">
                <circle cx="22" cy="20" r="8" fill="none" stroke="#1f3a93" stroke-width="2.5"/>
                <path d="M10 42 C10 32 14 28 22 28 C30 28 34 32 34 42" fill="none" stroke="#1f3a93" stroke-width="2.5" stroke-linecap="round"/>
                <circle cx="44" cy="16" r="6" fill="none" stroke="#ffffff" stroke-width="2.2"/>
                <path d="M34 36 C34 28 38 25 44 25 C50 25 54 28 54 36" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round"/>
                <rect x="6" y="46" width="52" height="6" rx="2" fill="#1f3a93"/>
            </svg>
            <h1>TeamSync</h1>
            <p>Workforce Management Solution</p>
        </div>
        <div class="auth-body">
            <h2>Welcome Back</h2>
            <p class="auth-helper">Login to access your dashboard.</p>

            <div class="role-toggle">
                <a href="login.php?role=user" class="<?php echo $selected_role==='user'?'active':''; ?>">Employee</a>
                <a href="login.php?role=admin" class="<?php echo $selected_role==='admin'?'active':''; ?>">Admin</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['registered'])): ?>
                <div class="alert alert-success">Account created. Please login.</div>
            <?php endif; ?>

            <form method="POST" action="login.php" autocomplete="off">
                <input type="hidden" name="role" value="<?php echo e($selected_role); ?>">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo e($email); ?>" placeholder="<?php echo $selected_role==='admin' ? 'e.g. admin@999' : 'name@company.com'; ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn btn-navy btn-block">Login as <?php echo $selected_role==='admin' ? 'Admin' : 'Employee'; ?></button>
            </form>

            <p class="auth-switch">Don't have an account? <a href="register.php?role=<?php echo e($selected_role); ?>">Register here</a></p>

            <div class="alert alert-info" style="margin-top:18px;">
                <strong>First time setup?</strong> Run <code>setup_admin.php</code> once
                (see README) to safely create demo logins, or use Register above.
            </div>
        </div>
    </div>
</div>
</body>
</html>
