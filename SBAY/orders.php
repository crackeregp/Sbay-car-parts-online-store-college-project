<?php
require_once __DIR__ . '/assets/config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$success = flash_get('success');
$error = flash_get('error');

$sql = 'SELECT o.id, o.total_amount, o.status, o.created_at,
               COALESCE(SUM(oi.quantity), 0) AS total_items
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE o.user_id = ?
        GROUP BY o.id, o.total_amount, o.status, o.created_at
        ORDER BY o.id DESC';

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $userId);
$stmt->execute();
$orders = $stmt->get_result();
$stmt->close();

$rows = [];
while ($order = $orders->fetch_assoc()) {
    $rows[] = $order;
}

$cartCount = cart_count($conn, $userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SBAY Orders</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="site-header">
    <a class="logo" href="index.php">S<span>BAY</span></a>
    <button class="menu-toggle" aria-label="Toggle menu">☰</button>
    <nav class="top-nav">
        <a href="index.php">Home</a>
        <a href="tools.php">Tools</a>
        <a href="parts.php">Parts</a>
        <a href="orders.php" class="active">Orders</a>
        <a href="cart.php">Cart (<?php echo $cartCount; ?>)</a>
        <?php if (is_admin()): ?><a href="admin.php">Admin</a><?php endif; ?>
    </nav>
    <div class="header-actions">
        <?php if (is_admin()): ?>
            <a href="admin.php" class="btn btn-primary">Admin Panel</a>
        <?php endif; ?>
        <a href="logout.php" class="btn btn-outline">Logout</a>
    </div>
</header>

<?php if ($success): ?><div class="alert alert-success"><?php echo e($success); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>

<section class="hero hero-orders">
    <div class="hero-content">
        <span class="badge">Order Center</span>
        <h1>Your Orders</h1>
        <p>Track all your purchases and order progress in one place.</p>
    </div>
</section>

<?php if (!$rows): ?>
    <div class="empty">
        <h3>No orders yet</h3>
        <p>After checkout, your orders will be displayed here.</p>
        <br>
        <a href="parts.php" class="btn btn-primary">Shop Now</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $order): ?>
                    <tr>
                        <td><a href="order_details.php?id=<?php echo (int) $order['id']; ?>">#<?php echo (int) $order['id']; ?></a></td>
                        <td><?php echo e(current_user_name()); ?></td>
                        <td><?php echo (int) $order['total_items']; ?></td>
                        <td>$<?php echo number_format((float) $order['total_amount'], 2); ?></td>
                        <td><?php echo e(date('Y-m-d', strtotime($order['created_at']))); ?></td>
                        <td><span class="status <?php echo e($order['status']); ?>"><?php echo e(ucfirst($order['status'])); ?></span></td>
                        <td><a href="order_details.php?id=<?php echo (int) $order['id']; ?>" class="btn btn-light">Open</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<footer>
    <p>© 2026 SBAY Car Parts. All Rights Reserved.</p>
</footer>

<script src="assets/js/menu.js"></script>
</body>
</html>