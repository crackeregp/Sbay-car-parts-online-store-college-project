<?php
require_once __DIR__ . '/assets/config/db.php';
require_login();

$orderId = (int) ($_GET['id'] ?? 0);
if ($orderId <= 0) {
    flash_set('error', 'Invalid order request.');
    header('Location: orders.php');
    exit;
}

$sql = 'SELECT o.id, o.user_id, o.total_amount, o.shipping_address, o.payment_method, o.status, o.created_at,
               u.full_name AS customer_name, u.email AS customer_email
        FROM orders o
        INNER JOIN users u ON u.id = o.user_id
        WHERE o.id = ?
        LIMIT 1';

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    flash_set('error', 'Order not found.');
    header('Location: orders.php');
    exit;
}

$currentUserId = (int) $_SESSION['user_id'];
if (!is_admin() && (int) $order['user_id'] !== $currentUserId) {
    flash_set('error', 'You are not allowed to view this order.');
    header('Location: orders.php');
    exit;
}

$itemsSql = 'SELECT product_name, unit_price, quantity, line_total
             FROM order_items
             WHERE order_id = ?
             ORDER BY id ASC';
$stmt = $conn->prepare($itemsSql);
$stmt->bind_param('i', $orderId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

$items = [];
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

$cartCount = is_logged_in() ? cart_count($conn, (int) $_SESSION['user_id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order Details - SBAY</title>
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

<section class="section">
    <div class="section-head">
        <h2>Order #<?php echo (int) $order['id']; ?> Details</h2>
        <p>Placed on <?php echo e(date('Y-m-d H:i', strtotime($order['created_at']))); ?></p>
    </div>

    <div class="panel panel-full">
        <div class="table-actions">
            <span><strong>Customer:</strong> <?php echo e($order['customer_name']); ?> (<?php echo e($order['customer_email']); ?>)</span>
            <span><strong>Status:</strong> <span class="status <?php echo e($order['status']); ?>"><?php echo e(ucfirst($order['status'])); ?></span></span>
            <span><strong>Payment:</strong> <?php echo e(str_replace('_', ' ', $order['payment_method'])); ?></span>
        </div>
        <p><strong>Shipping Address:</strong> <?php echo e($order['shipping_address']); ?></p>
    </div>

    <div class="table-wrap table-wrap-embedded">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Unit Price</th>
                    <th>Quantity</th>
                    <th>Line Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo e($item['product_name']); ?></td>
                        <td>$<?php echo number_format((float) $item['unit_price'], 2); ?></td>
                        <td><?php echo (int) $item['quantity']; ?></td>
                        <td>$<?php echo number_format((float) $item['line_total'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="summary">
        <h3>Total: $<?php echo number_format((float) $order['total_amount'], 2); ?></h3>
        <a href="orders.php" class="btn btn-primary">Back to Orders</a>
    </div>
</section>

<footer>
    <p>© 2026 SBAY Car Parts. All Rights Reserved.</p>
</footer>

<script src="assets/js/menu.js"></script>
</body>
</html>
