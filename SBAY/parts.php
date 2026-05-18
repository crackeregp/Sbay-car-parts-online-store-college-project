<?php
require_once __DIR__ . '/assets/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product_id'])) {
    if (!is_logged_in()) {
        flash_set('error', 'Please login first to add products to your cart.');
        header('Location: login.php');
        exit;
    }

    add_to_cart($conn, (int) $_SESSION['user_id'], (int) $_POST['add_product_id']);
    flash_set('success', 'Part added to cart.');
    header('Location: parts.php');
    exit;
}

$parts = $conn->query("SELECT id, name, description, image, price FROM products WHERE category = 'part' ORDER BY id ASC");
$success = flash_get('success');
$error = flash_get('error');
$cartCount = is_logged_in() ? cart_count($conn, (int) $_SESSION['user_id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SBAY Car Parts</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="logo" href="index.php">S<span>BAY</span></a>
    <button class="menu-toggle" aria-label="Toggle menu">☰</button>
    <nav class="top-nav">
        <a href="index.php">Home</a>
        <a href="tools.php">Tools</a>
        <a href="parts.php" class="active">Parts</a>
        <a href="orders.php">Orders</a>
        <a href="cart.php">Cart (<?php echo $cartCount; ?>)</a>
        <?php if (is_admin()): ?><a href="admin.php">Admin</a><?php endif; ?>
    </nav>
    <div class="header-actions">
        <?php if (is_logged_in()): ?>
            <?php if (is_admin()): ?>
                <a href="admin.php" class="btn btn-primary">Admin Panel</a>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-outline">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-outline">Login</a>
            <a href="register.php" class="btn btn-primary">Register</a>
        <?php endif; ?>
    </div>
</header>

<?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo e($success); ?></div><?php endif; ?>

<section class="hero hero-parts">
    <div class="hero-content">
        <span class="badge">Garage Ready</span>
        <h1>Premium Parts Built for Daily Reliability</h1>
        <p>From ignition to transmission, discover workshop-grade components with fast shipping and guaranteed fitment support.</p>
        <div class="hero-actions">
            <a href="cart.php" class="btn btn-primary">Shop Best Sellers</a>
            <a href="orders.php" class="btn btn-outline">Track My Order</a>
        </div>
    </div>
</section>

<main class="section">
    <section>
        <div class="section-head">
            <h2>Featured Parts</h2>
            <p>Top picks trusted by mechanics and enthusiasts.</p>
        </div>

        <div class="grid cols-3">
            <?php while ($part = $parts->fetch_assoc()): ?>
                <article class="card">
                    <img src="<?php echo e($part['image']); ?>" alt="<?php echo e($part['name']); ?>">
                    <div class="card-content">
                        <div class="card-top">
                            <h3><?php echo e($part['name']); ?></h3>
                            <span class="price">$<?php echo number_format((float) $part['price'], 0); ?></span>
                        </div>
                        <p><?php echo e($part['description']); ?></p>
                        <form method="post" class="card-actions">
                            <input type="hidden" name="add_product_id" value="<?php echo (int) $part['id']; ?>">
                            <button type="submit" class="btn btn-primary">Add to Cart</button>
                            <a href="cart.php" class="btn btn-light">Details</a>
                        </form>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
    </section>
</main>

<section class="cta">
    <div>
        <h3>Need help picking the right part?</h3>
        <p>Send your car model and production year, and our team will match compatible components.</p>
    </div>
    <a href="login.php" class="btn btn-primary">Chat with Support</a>
</section>

<footer>
    <p>© 2026 SBAY Car Parts. All Rights Reserved.</p>
</footer>

<script src="assets/js/menu.js"></script>
</body>
</html>