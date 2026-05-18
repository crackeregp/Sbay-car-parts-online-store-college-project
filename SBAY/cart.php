<?php
require_once __DIR__ . '/assets/config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['remove_item_id'])) {
        $itemId = (int) $_POST['remove_item_id'];
        $stmt = $conn->prepare('DELETE ci FROM cart_items ci INNER JOIN carts c ON c.id = ci.cart_id WHERE ci.id = ? AND c.user_id = ? AND c.status = ?');
        $status = 'open';
        $stmt->bind_param('iis', $itemId, $userId, $status);
        $stmt->execute();
        $stmt->close();
        flash_set('success', 'Item removed from cart.');
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['update_item_id'], $_POST['quantity'])) {
        $itemId = (int) $_POST['update_item_id'];
        $quantity = max(1, (int) $_POST['quantity']);

        $stmt = $conn->prepare('UPDATE cart_items ci INNER JOIN carts c ON c.id = ci.cart_id SET ci.quantity = ? WHERE ci.id = ? AND c.user_id = ? AND c.status = ?');
        $status = 'open';
        $stmt->bind_param('iiis', $quantity, $itemId, $userId, $status);
        $stmt->execute();
        $stmt->close();

        flash_set('success', 'Cart updated.');
        header('Location: cart.php');
        exit;
    }
}

$cartId = get_open_cart_id($conn, $userId);

$sql = 'SELECT ci.id AS cart_item_id, ci.quantity, p.name, p.image, p.price,
               (ci.quantity * p.price) AS line_total
        FROM cart_items ci
        INNER JOIN products p ON p.id = ci.product_id
        WHERE ci.cart_id = ?
        ORDER BY ci.id DESC';

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $cartId);
$stmt->execute();
$items = $stmt->get_result();
$stmt->close();

$rows = [];
$total = 0;
while ($item = $items->fetch_assoc()) {
    $rows[] = $item;
    $total += (float) $item['line_total'];
}

$success = flash_get('success');
$error = flash_get('error');
$cartCount = cart_count($conn, $userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SBAY Cart</title>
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
        <a href="cart.php" class="active">Cart (<?php echo $cartCount; ?>)</a>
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
<?php if ($success): ?><div class="alert alert-success"><?php echo e($success); ?></div><?php endif; ?>

<?php if (!$rows): ?>
    <div class="empty">
        <h3>Your cart is empty</h3>
        <p>Start by adding parts or tools to your cart.</p>
        <br>
        <a href="parts.php" class="btn btn-primary">Browse Parts</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Image</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Total</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?php echo e($row['name']); ?></td>
                        <td><img src="<?php echo e($row['image']); ?>" alt="<?php echo e($row['name']); ?>" width="60"></td>
                        <td>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="update_item_id" value="<?php echo (int) $row['cart_item_id']; ?>">
                                <input class="field qty-field" type="number" name="quantity" min="1" value="<?php echo (int) $row['quantity']; ?>">
                                <button type="submit" class="btn btn-light">Update</button>
                            </form>
                        </td>
                        <td>$<?php echo number_format((float) $row['price'], 2); ?></td>
                        <td>$<?php echo number_format((float) $row['line_total'], 2); ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="remove_item_id" value="<?php echo (int) $row['cart_item_id']; ?>">
                                <button type="submit" class="btn btn-primary">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="summary">
        <h3>Order Summary: $<?php echo number_format($total, 2); ?></h3>
        <a href="checkout.php" class="btn btn-primary">Checkout</a>
    </div>
<?php endif; ?>

<footer>
    <p>© 2026 SBAY Car Parts. All Rights Reserved.</p>
</footer>

<script src="assets/js/menu.js"></script>
</body>
</html>