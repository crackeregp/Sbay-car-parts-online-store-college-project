<?php
require_once __DIR__ . '/assets/config/db.php';
require_admin();

$success = flash_get('success');
$error = flash_get('error');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $category = $_POST['category'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $image = trim($_POST['image'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);

        $allowedCategories = ['service', 'tool', 'part'];
        if ($name === '' || $description === '' || $image === '' || !in_array($category, $allowedCategories, true) || $price < 0) {
            flash_set('error', 'Please provide valid product data.');
            header('Location: admin.php');
            exit;
        }

        if ($action === 'create') {
            $stmt = $conn->prepare('INSERT INTO products (name, category, description, image, price) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssd', $name, $category, $description, $image, $price);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Product created successfully.');
            header('Location: admin.php');
            exit;
        }

        $stmt = $conn->prepare('UPDATE products SET name = ?, category = ?, description = ?, image = ?, price = ? WHERE id = ?');
        $stmt->bind_param('ssssdi', $name, $category, $description, $image, $price, $productId);
        $stmt->execute();
        $stmt->close();
        flash_set('success', 'Product updated successfully.');
        header('Location: admin.php');
        exit;
    }

    if ($action === 'delete_product') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        if ($productId > 0) {
            $stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
            $stmt->bind_param('i', $productId);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Product deleted.');
        }

        header('Location: admin.php');
        exit;
    }

    if ($action === 'update_user_role') {
        $targetUserId = (int) ($_POST['user_id'] ?? 0);
        $role = $_POST['role'] ?? 'user';
        $allowedRoles = ['admin', 'user'];

        if (!in_array($role, $allowedRoles, true)) {
            flash_set('error', 'Invalid user role.');
            header('Location: admin.php');
            exit;
        }

        if ($targetUserId === (int) $_SESSION['user_id'] && $role !== 'admin') {
            flash_set('error', 'You cannot remove your own admin access.');
            header('Location: admin.php');
            exit;
        }

        $stmt = $conn->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->bind_param('si', $role, $targetUserId);
        $stmt->execute();
        $stmt->close();

        flash_set('success', 'User role updated.');
        header('Location: admin.php');
        exit;
    }

    if ($action === 'delete_user') {
        $targetUserId = (int) ($_POST['user_id'] ?? 0);

        if ($targetUserId === (int) $_SESSION['user_id']) {
            flash_set('error', 'You cannot delete your own account.');
            header('Location: admin.php');
            exit;
        }

        if ($targetUserId > 0) {
            $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
            $stmt->bind_param('i', $targetUserId);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'User deleted.');
        }

        header('Location: admin.php');
        exit;
    }

    if ($action === 'update_order_status') {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $status = $_POST['status'] ?? 'pending';
        $allowedStatuses = ['pending', 'completed', 'cancelled'];

        if (!in_array($status, $allowedStatuses, true)) {
            flash_set('error', 'Invalid order status.');
            header('Location: admin.php');
            exit;
        }

        $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status, $orderId);
        $stmt->execute();
        $stmt->close();

        flash_set('success', 'Order status updated.');
        header('Location: admin.php');
        exit;
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editProduct = null;

if ($editId > 0) {
    $stmt = $conn->prepare('SELECT id, name, category, description, image, price FROM products WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editProduct = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$products = $conn->query('SELECT id, name, category, description, image, price FROM products ORDER BY id DESC');
$users = $conn->query('SELECT id, full_name, email, role, created_at FROM users ORDER BY id DESC');

$ordersSql = 'SELECT o.id, o.user_id, u.full_name AS customer_name, o.total_amount, o.status, o.created_at,
                     COALESCE(SUM(oi.quantity), 0) AS total_items
              FROM orders o
              INNER JOIN users u ON u.id = o.user_id
              LEFT JOIN order_items oi ON oi.order_id = o.id
              GROUP BY o.id, o.user_id, u.full_name, o.total_amount, o.status, o.created_at
              ORDER BY o.id DESC';
$orders = $conn->query($ordersSql);

$cartCount = cart_count($conn, (int) $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel - SBAY</title>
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
        <a href="admin.php" class="active">Admin</a>
    </nav>
    <div class="header-actions">
        <a href="logout.php" class="btn btn-outline">Logout</a>
    </div>
</header>

<?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo e($success); ?></div><?php endif; ?>

<section class="hero hero-orders">
    <div class="hero-content">
        <span class="badge">Admin Only</span>
        <h1>Control Panel</h1>
        <p>Manage products and keep the storefront up to date.</p>
    </div>
</section>

<section class="section">
    <div class="admin-switcher">
        <button type="button" class="btn btn-light admin-switch-btn is-active" data-target="products">Show Products</button>
        <button type="button" class="btn btn-light admin-switch-btn" data-target="users">Show Users</button>
        <button type="button" class="btn btn-light admin-switch-btn" data-target="orders">Show Orders</button>
    </div>
</section>

<section class="admin-grid">
    <article class="panel admin-section" data-section="products-form">
        <h3><?php echo $editProduct ? 'Edit Product' : 'Add Product'; ?></h3>
        <form method="post" class="panel-form">
            <input type="hidden" name="action" value="<?php echo $editProduct ? 'update' : 'create'; ?>">
            <input type="hidden" name="product_id" value="<?php echo (int) ($editProduct['id'] ?? 0); ?>">

            <input class="field" type="text" name="name" placeholder="Product name" value="<?php echo e($editProduct['name'] ?? ''); ?>" required>

            <div class="panel-form-row">
                <select class="field" name="category" required>
                    <option value="service" <?php echo (($editProduct['category'] ?? '') === 'service') ? 'selected' : ''; ?>>Service</option>
                    <option value="tool" <?php echo (($editProduct['category'] ?? '') === 'tool') ? 'selected' : ''; ?>>Tool</option>
                    <option value="part" <?php echo (($editProduct['category'] ?? '') === 'part') ? 'selected' : ''; ?>>Part</option>
                </select>
                <input class="field" type="number" step="0.01" min="0" name="price" placeholder="Price" value="<?php echo e((string) ($editProduct['price'] ?? '')); ?>" required>
            </div>

            <input class="field" type="text" name="image" placeholder="Image path (assets/images/...)" value="<?php echo e($editProduct['image'] ?? ''); ?>" required>
            <textarea class="field" name="description" placeholder="Description" rows="4" required><?php echo e($editProduct['description'] ?? ''); ?></textarea>

            <div class="actions">
                <button type="submit" class="btn btn-primary"><?php echo $editProduct ? 'Update' : 'Create'; ?></button>
                <?php if ($editProduct): ?>
                    <a href="admin.php" class="btn btn-light">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </article>

    <article class="panel admin-section" data-section="products-list">
        <h3>Products</h3>
        <div class="table-wrap table-wrap-embedded">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($product = $products->fetch_assoc()): ?>
                        <tr>
                            <td data-label="ID"><?php echo (int) $product['id']; ?></td>
                            <td data-label="Name"><?php echo e($product['name']); ?></td>
                            <td data-label="Category"><?php echo e(ucfirst($product['category'])); ?></td>
                            <td data-label="Price">$<?php echo number_format((float) $product['price'], 2); ?></td>
                            <td data-label="Actions">
                                <div class="actions">
                                    <a href="admin.php?edit=<?php echo (int) $product['id']; ?>" class="btn btn-light">Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="action" value="delete_product">
                                        <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                                        <button type="submit" class="btn btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="panel panel-full admin-section admin-hidden" data-section="users">
        <h3>Users</h3>
        <div class="table-wrap table-wrap-embedded">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td data-label="ID"><?php echo (int) $user['id']; ?></td>
                            <td data-label="Name"><?php echo e($user['full_name']); ?></td>
                            <td data-label="Email"><?php echo e($user['email']); ?></td>
                            <td data-label="Role"><?php echo e($user['role']); ?></td>
                            <td data-label="Joined"><?php echo e(date('Y-m-d', strtotime($user['created_at']))); ?></td>
                            <td data-label="Actions">
                                <div class="table-actions">
                                    <form method="post" class="table-actions">
                                        <input type="hidden" name="action" value="update_user_role">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                                        <select name="role" class="field status-select">
                                            <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                            <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                        <button type="submit" class="btn btn-light">Save Role</button>
                                    </form>

                                    <?php if ((int) $user['id'] !== (int) $_SESSION['user_id']): ?>
                                        <form method="post" onsubmit="return confirm('Delete this user?');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                                            <button type="submit" class="btn btn-danger">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <span>Current admin</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="panel panel-full admin-section admin-hidden" data-section="orders">
        <h3>Orders</h3>
        <div class="table-wrap table-wrap-embedded">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td data-label="Order ID">#<?php echo (int) $order['id']; ?></td>
                            <td data-label="Customer"><?php echo e($order['customer_name']); ?></td>
                            <td data-label="Items"><?php echo (int) $order['total_items']; ?></td>
                            <td data-label="Total">$<?php echo number_format((float) $order['total_amount'], 2); ?></td>
                            <td data-label="Date"><?php echo e(date('Y-m-d', strtotime($order['created_at']))); ?></td>
                            <td data-label="Status"><span class="status <?php echo e($order['status']); ?>"><?php echo e(ucfirst($order['status'])); ?></span></td>
                            <td data-label="Actions">
                                <div class="table-actions">
                                    <form method="post" class="table-actions">
                                        <input type="hidden" name="action" value="update_order_status">
                                        <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                        <select name="status" class="field status-select">
                                            <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <button type="submit" class="btn btn-light">Save</button>
                                    </form>
                                    <a href="order_details.php?id=<?php echo (int) $order['id']; ?>" class="btn btn-primary">Details</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<footer>
    <p>© 2026 SBAY Car Parts. All Rights Reserved.</p>
</footer>

<script src="assets/js/menu.js"></script>
<script>
    (function () {
        const switchButtons = document.querySelectorAll('.admin-switch-btn');
        const sections = document.querySelectorAll('.admin-section');

        function showSection(target) {
            switchButtons.forEach((button) => {
                button.classList.toggle('is-active', button.dataset.target === target);
            });

            sections.forEach((section) => {
                const sectionType = section.dataset.section;
                if (target === 'products') {
                    const isProduct = sectionType === 'products-form' || sectionType === 'products-list';
                    section.classList.toggle('admin-hidden', !isProduct);
                    return;
                }

                section.classList.toggle('admin-hidden', sectionType !== target);
            });
        }

        switchButtons.forEach((button) => {
            button.addEventListener('click', function () {
                showSection(this.dataset.target);
            });
        });

        showSection('products');
    })();
</script>
</body>
</html>
