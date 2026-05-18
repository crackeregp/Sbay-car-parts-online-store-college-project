<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'sbay_store';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function current_user_name(): string
{
    return $_SESSION['full_name'] ?? 'Guest';
}

function current_user_role(): string
{
    return $_SESSION['role'] ?? 'user';
}

function is_admin(): bool
{
    return is_logged_in() && current_user_role() === 'admin';
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash_set('error', 'Access denied. Admin only area.');
        header('Location: index.php');
        exit;
    }
}

function flash_set(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function flash_get(string $key): ?string
{
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $message = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $message;
}

function get_open_cart_id(mysqli $conn, int $userId): int
{
    $stmt = $conn->prepare('SELECT id FROM carts WHERE user_id = ? AND status = ? LIMIT 1');
    $status = 'open';
    $stmt->bind_param('is', $userId, $status);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if ($row) {
        return (int) $row['id'];
    }

    $stmt = $conn->prepare('INSERT INTO carts (user_id, status) VALUES (?, ?)');
    $stmt->bind_param('is', $userId, $status);
    $stmt->execute();
    $cartId = $stmt->insert_id;
    $stmt->close();

    return (int) $cartId;
}

function cart_count(mysqli $conn, int $userId): int
{
    $sql = 'SELECT COALESCE(SUM(ci.quantity), 0) AS total
            FROM carts c
            LEFT JOIN cart_items ci ON ci.cart_id = c.id
            WHERE c.user_id = ? AND c.status = ?';

    $stmt = $conn->prepare($sql);
    $status = 'open';
    $stmt->bind_param('is', $userId, $status);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return (int) ($row['total'] ?? 0);
}

function add_to_cart(mysqli $conn, int $userId, int $productId, int $qty = 1): void
{
    $cartId = get_open_cart_id($conn, $userId);

    $stmt = $conn->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? LIMIT 1');
    $stmt->bind_param('ii', $cartId, $productId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $newQty = (int) $row['quantity'] + $qty;
        $stmt = $conn->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
        $itemId = (int) $row['id'];
        $stmt->bind_param('ii', $newQty, $itemId);
        $stmt->execute();
        $stmt->close();
        return;
    }

    $stmt = $conn->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
    $stmt->bind_param('iii', $cartId, $productId, $qty);
    $stmt->execute();
    $stmt->close();
}
