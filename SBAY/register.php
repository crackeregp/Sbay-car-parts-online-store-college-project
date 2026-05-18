<?php
require_once __DIR__ . '/assets/config/db.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $error = 'Please fill all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please use a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            $error = 'This email is already registered.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user';
            $stmt = $conn->prepare('INSERT INTO users (full_name, email, role, password_hash) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $fullName, $email, $role, $passwordHash);
            $stmt->execute();
            $stmt->close();

            flash_set('success', 'Registration complete. Please login.');
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SBAY Register</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">

<div class="auth-wrap">
    <div class="auth-image register"></div>
    <div class="auth-form">
        <div class="logo">S<span>BAY</span></div>
        <h2>Create Your Account</h2>

        <?php if ($error): ?><div class="alert alert-error alert-inline"><?php echo e($error); ?></div><?php endif; ?>

        <form method="post">
            <input class="field" type="text" name="full_name" placeholder="Full Name" required>
            <input class="field" type="email" name="email" placeholder="Email" required>
            <input class="field" type="password" name="password" placeholder="Password" required>
            <input class="field" type="password" name="confirm_password" placeholder="Confirm Password" required>
            <button class="btn btn-primary btn-block" type="submit">Register</button>
        </form>

        <div class="auth-links">
            <a href="login.php">Already have an account? Login</a>
            <a href="index.php">Back to home</a>
        </div>
    </div>
</div>

</body>
</html>