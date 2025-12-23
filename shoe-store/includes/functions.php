<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isManager() {
    return isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'manager' || $_SESSION['user_role'] === 'admin');
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}

function requireManager() {
    requireLogin();
    if (!isManager()) {
        header('Location: index.php');
        exit;
    }
}

function formatPrice($price) {
    return number_format($price, 0, '.', ' ');
}

function getCartCount() {
    if (isLoggedIn()) {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT SUM(ci.quantity) as total 
            FROM carts c 
            JOIN cart_items ci ON c.id = ci.cart_id 
            WHERE c.user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?: 0;
    } else {
        // Для неавторизованных - из localStorage
        return 0; // Будет обновлено JS
    }
}

function getCurrentCartId() {
    if (isLoggedIn()) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT id FROM carts WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $cart = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cart) {
            // Создаем новую корзину
            $stmt = $db->prepare("INSERT INTO carts (user_id) VALUES (?)");
            $stmt->execute([$_SESSION['user_id']]);
            return $db->lastInsertId();
        }
        
        return $cart['id'];
    }
    return null;
}

function getProduct($id) {
    $db = Database::connect();
    $stmt = $db->prepare("
        SELECT p.*, 
               GROUP_CONCAT(DISTINCT pi.image_url) as images,
               GROUP_CONCAT(DISTINCT ps.size || ':' || ps.quantity) as sizes
        FROM products p
        LEFT JOIN product_images pi ON p.id = pi.product_id
        LEFT JOIN product_sizes ps ON p.id = ps.product_id
        WHERE p.id = ? AND p.status = 'active'
        GROUP BY p.id
    ");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
}
?>