<?php
require_once __DIR__ . '/assets/config/db.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter email and password.';
    } else {
        $stmt = $conn->prepare('SELECT id, full_name, email, role, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'] ?? 'user';

            flash_set('success', 'Welcome back, ' . $user['full_name'] . '.');
            header('Location: index.php');
            exit;
        }

        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SBAY Login</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">

<div class="auth-wrap">
    <div class="auth-image login"></div>
    <div class="auth-form">
        <div class="logo">S<span>BAY</span></div>
        <h2>Login to Your Account</h2>

        <?php if ($error): ?><div class="alert alert-error alert-inline"><?php echo e($error); ?></div><?php endif; ?>

        <form method="post">
            <input class="field" type="email" name="email" placeholder="Email" required>
            <input class="field" type="password" name="password" placeholder="Password" required>
            <button class="btn btn-primary btn-block" type="submit">Login</button>
        </form>

        <div class="auth-links">
            <a href="register.php">Create account</a>
            <a href="index.php">Back to home</a>
        </div>
    </div>
</div>

</body>
</html>