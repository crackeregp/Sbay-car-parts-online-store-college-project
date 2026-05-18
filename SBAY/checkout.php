<?php
require_once __DIR__ . '/assets/config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$cartId = get_open_cart_id($conn, $userId);

$sql = 'SELECT ci.product_id, ci.quantity, p.name, p.price, (ci.quantity * p.price) AS line_total
        FROM cart_items ci
        INNER JOIN products p ON p.id = ci.product_id
        WHERE ci.cart_id = ?';
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $cartId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

$items = [];
$total = 0;
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
    $total += (float) $row['line_total'];
}

if (!$items) {
    flash_set('error', 'Your cart is empty.');
    header('Location: cart.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['shipping_address'] ?? '');
    $payment = $_POST['payment_method'] ?? 'cash_on_delivery';
    $allowedPayments = ['cash_on_delivery', 'card'];

    if ($address === '') {
        $error = 'Shipping address is required.';
    } elseif (!in_array($payment, $allowedPayments, true)) {
        $error = 'Invalid payment method.';
    } else {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('INSERT INTO orders (user_id, cart_id, total_amount, shipping_address, payment_method, status) VALUES (?, ?, ?, ?, ?, ?)');
            $status = 'pending';
            $stmt->bind_param('iidsss', $userId, $cartId, $total, $address, $payment, $status);
            $stmt->execute();
            $orderId = (int) $stmt->insert_id;
            $stmt->close();

            $itemStmt = $conn->prepare('INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($items as $item) {
                $productId = (int) $item['product_id'];
                $name = $item['name'];
                $price = (float) $item['price'];
                $quantity = (int) $item['quantity'];
                $lineTotal = (float) $item['line_total'];

                $itemStmt->bind_param('iisdid', $orderId, $productId, $name, $price, $quantity, $lineTotal);
                $itemStmt->execute();
            }
            $itemStmt->close();

            $stmt = $conn->prepare('UPDATE carts SET status = ? WHERE id = ?');
            $orderedStatus = 'ordered';
            $stmt->bind_param('si', $orderedStatus, $cartId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

            flash_set('success', 'Order placed successfully.');
            header('Location: orders.php');
            exit;
        } catch (Throwable $exception) {
            $conn->rollback();
            $error = 'Unable to place order right now. Please try again.';
        }
    }
}

$cartCount = cart_count($conn, $userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - SBAY</title>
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
        <a href="orders.php">Orders</a>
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

<?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>

<section class="section">
    <div class="section-head">
        <h2>Checkout</h2>
        <p>Complete your order details below.</p>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo e($item['name']); ?></td>
                        <td><?php echo (int) $item['quantity']; ?></td>
                        <td>$<?php echo number_format((float) $item['price'], 2); ?></td>
                        <td>$<?php echo number_format((float) $item['line_total'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="summary">
        <form method="post" class="checkout-form">
            <h3>Total: $<?php echo number_format($total, 2); ?></h3>
            <input class="field" type="text" name="shipping_address" placeholder="Shipping Address" required>
            <select class="field" name="payment_method">
                <option value="cash_on_delivery">Cash on Delivery</option>
                <option value="card">Card</option>
            </select>
            <button type="submit" class="btn btn-primary">Place Order</button>
        </form>
    </div>
</section>

<footer>
    <p>© 2026 SBAY Car Parts. All Rights Reserved.</p>
</footer>

<script src="assets/js/menu.js"></script>
</body>
</html>