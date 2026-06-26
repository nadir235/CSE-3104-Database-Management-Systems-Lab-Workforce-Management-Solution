<?php
/**
 * ONE-TIME SETUP SCRIPT
 * Run this once in your browser:
 *   http://localhost/workforce_management/setup_admin.php
 * to safely create a default Admin and Employee account with properly
 * hashed passwords. After running it successfully, you may delete this file.
 *
 * Default accounts created:
 *   Admin    -> email: admin@999                  | password: Admin@999
 *   Employee -> email: j.carter@workforce.com      | password: Employee@999
 */
require_once 'includes/db_connect.php';

$messages = [];

function create_admin($conn, $full_name, $email, $plain_password, &$messages) {
    $check = mysqli_prepare($conn, "SELECT admin_id FROM admins WHERE email = ?");
    mysqli_stmt_bind_param($check, "s", $email);
    mysqli_stmt_execute($check);
    mysqli_stmt_store_result($check);

    $hash = password_hash($plain_password, PASSWORD_BCRYPT);

    if (mysqli_stmt_num_rows($check) > 0) {
        $update = mysqli_prepare($conn, "UPDATE admins SET password = ? WHERE email = ?");
        mysqli_stmt_bind_param($update, "ss", $hash, $email);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        $messages[] = "Admin account <strong>$email</strong> already existed — password reset to <strong>$plain_password</strong>.";
    } else {
        $insert = mysqli_prepare($conn, "INSERT INTO admins (full_name, email, password) VALUES (?,?,?)");
        mysqli_stmt_bind_param($insert, "sss", $full_name, $email, $hash);
        mysqli_stmt_execute($insert);
        mysqli_stmt_close($insert);
        $messages[] = "Created admin account <strong>$email</strong> with password <strong>$plain_password</strong>.";
    }
    mysqli_stmt_close($check);
}

function create_employee($conn, $full_name, $email, $plain_password, $department, $designation, &$messages) {
    $check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($check, "s", $email);
    mysqli_stmt_execute($check);
    mysqli_stmt_store_result($check);

    $hash = password_hash($plain_password, PASSWORD_BCRYPT);

    if (mysqli_stmt_num_rows($check) > 0) {
        $update = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ?");
        mysqli_stmt_bind_param($update, "ss", $hash, $email);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        $messages[] = "Employee account <strong>$email</strong> already existed — password reset to <strong>$plain_password</strong>.";
    } else {
        $insert = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, department, designation) VALUES (?,?,?,?,?)");
        mysqli_stmt_bind_param($insert, "sssss", $full_name, $email, $hash, $department, $designation);
        mysqli_stmt_execute($insert);
        mysqli_stmt_close($insert);
        $messages[] = "Created employee account <strong>$email</strong> with password <strong>$plain_password</strong>.";
    }
    mysqli_stmt_close($check);
}

create_admin($conn, 'System Administrator', 'admin@999', 'Admin@999', $messages);
create_employee($conn, 'Jordan Carter', 'j.carter@workforce.com', 'Employee@999', 'Engineering', 'Software Engineer', $messages);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Setup | TeamSync</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="padding:40px; max-width:700px; margin:0 auto; font-family:Inter,sans-serif;">
    <h1 style="margin-bottom:20px;">Setup Complete</h1>
    <div class="alert alert-success">
        <?php foreach ($messages as $m) echo $m . "<br>"; ?>
    </div>
    <div class="alert alert-warning">
        For security, please delete <strong>setup_admin.php</strong> from your project folder now that setup is done.
    </div>
    <a href="login.php" class="btn btn-navy">Go to Login</a>
</body>
</html>
