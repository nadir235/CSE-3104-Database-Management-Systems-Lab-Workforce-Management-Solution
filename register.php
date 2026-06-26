<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

$errors = [];
$success = '';
$full_name = $email = $department = $designation = $phone = '';
$selected_role = $_GET['role'] ?? $_POST['role'] ?? 'user';
if (!in_array($selected_role, ['admin', 'user'])) $selected_role = 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $selected_role = $_POST['role'] ?? 'user';
    $department = trim($_POST['department'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($full_name === '') $errors[] = "Full name is required.";
    if ($email === '') $errors[] = "Email is required.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm) $errors[] = "Passwords do not match.";
    if (!in_array($selected_role, ['admin', 'user'])) $errors[] = "Invalid role selected.";

    if (empty($errors)) {
        $table = $selected_role === 'admin' ? 'admins' : 'users';
        $stmt = mysqli_prepare($conn, "SELECT email FROM $table WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "An account with this email already exists.";
        }
        mysqli_stmt_close($stmt);
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);

        if ($selected_role === 'admin') {
            $stmt = mysqli_prepare($conn, "INSERT INTO admins (full_name, email, password) VALUES (?,?,?)");
            mysqli_stmt_bind_param($stmt, "sss", $full_name, $email, $hashed);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, department, designation, phone) VALUES (?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, "ssssss", $full_name, $email, $hashed, $department, $designation, $phone);
        }

        if (mysqli_stmt_execute($stmt)) {
            $success = "Account created successfully! You can now log in.";
            $full_name = $email = $department = $designation = $phone = '';
        } else {
            $errors[] = "Something went wrong. Please try again.";
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register | TeamSync Workforce Management</title>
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
            <h2>Create an Account</h2>
            <p class="auth-helper">Register as an Employee or Administrator.</p>

            <div class="role-toggle">
                <a href="register.php?role=user" class="<?php echo $selected_role==='user'?'active':''; ?>">Employee</a>
                <a href="register.php?role=admin" class="<?php echo $selected_role==='admin'?'active':''; ?>">Admin</a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $err) echo e($err) . "<br>"; ?>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo e($success); ?> &nbsp;<a href="login.php?role=<?php echo e($selected_role); ?>" style="text-decoration:underline;">Go to Login</a></div>
            <?php endif; ?>

            <form method="POST" action="register.php" autocomplete="off">
                <input type="hidden" name="role" value="<?php echo e($selected_role); ?>">

                <div class="form-group">
                    <label>Full Name <span class="required">*</span></label>
                    <input type="text" name="full_name" value="<?php echo e($full_name); ?>" placeholder="e.g. Jordan Carter" required>
                </div>

                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <input type="email" name="email" value="<?php echo e($email); ?>" placeholder="name@company.com" required>
                </div>

                <?php if ($selected_role === 'user'): ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Department</label>
                        <input type="text" name="department" value="<?php echo e($department); ?>" placeholder="e.g. Engineering">
                    </div>
                    <div class="form-group">
                        <label>Designation</label>
                        <input type="text" name="designation" value="<?php echo e($designation); ?>" placeholder="e.g. Software Engineer">
                    </div>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" value="<?php echo e($phone); ?>" placeholder="e.g. +1 555 123 4567">
                </div>
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label>Password <span class="required">*</span></label>
                        <input type="password" name="password" placeholder="Min. 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password <span class="required">*</span></label>
                        <input type="password" name="confirm_password" placeholder="Re-enter password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-navy btn-block">Create <?php echo $selected_role==='admin' ? 'Admin' : 'Employee'; ?> Account</button>
            </form>

            <p class="auth-switch">Already have an account? <a href="login.php?role=<?php echo e($selected_role); ?>">Login here</a></p>
        </div>
    </div>
</div>
</body>
</html>
