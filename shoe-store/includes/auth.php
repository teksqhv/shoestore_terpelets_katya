<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Получить или создать корзину
 */
function getOrCreateCart($userId = null, $sessionId = null) {
    $db = Database::connect();

    if ($userId) {
        $stmt = $db->prepare("SELECT id FROM carts WHERE user_id = ?");
        $stmt->execute([$userId]);
    } else {
        $stmt = $db->prepare("SELECT id FROM carts WHERE session_id = ?");
        $stmt->execute([$sessionId]);
    }

    $cart = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($cart) {
        return $cart['id'];
    }

    $stmt = $db->prepare("
        INSERT INTO carts (user_id, session_id, created_at)
        VALUES (?, ?, CURRENT_TIMESTAMP)
    ");
    $stmt->execute([$userId, $sessionId]);

    return $db->lastInsertId();
}

/**
 * Слияние корзин при логине
 */
function mergeCarts($userId) {
    $db = Database::connect();
    $sessionId = session_id();

    // Сессионная корзина
    $stmt = $db->prepare("SELECT id FROM carts WHERE session_id = ?");
    $stmt->execute([$sessionId]);
    $sessionCart = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sessionCart) {
        getOrCreateCart($userId, $sessionId);
        return;
    }

    // Корзина пользователя
    $userCartId = getOrCreateCart($userId, null);

    if ($sessionCart['id'] == $userCartId) {
        return;
    }

    // Перенос товаров
    $stmt = $db->prepare("SELECT * FROM cart_items WHERE cart_id = ?");
    $stmt->execute([$sessionCart['id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        $check = $db->prepare("
            SELECT id, quantity FROM cart_items
            WHERE cart_id = ? AND product_id = ? AND size = ?
        ");
        $check->execute([$userCartId, $item['product_id'], $item['size']]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $update = $db->prepare("
                UPDATE cart_items SET quantity = quantity + ?
                WHERE id = ?
            ");
            $update->execute([$item['quantity'], $existing['id']]);
        } else {
            $insert = $db->prepare("
                INSERT INTO cart_items (cart_id, product_id, size, quantity)
                VALUES (?, ?, ?, ?)
            ");
            $insert->execute([
                $userCartId,
                $item['product_id'],
                $item['size'],
                $item['quantity']
            ]);
        }
    }

    // Удаляем старую корзину
    $db->prepare("DELETE FROM carts WHERE id = ?")
       ->execute([$sessionCart['id']]);

    // Привязываем session_id
    $db->prepare("UPDATE carts SET session_id = ? WHERE id = ?")
       ->execute([$sessionId, $userCartId]);
}

/**
 * Логин
 */
function loginUser($email, $password) {
    $db = Database::connect();

    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        return false;
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];

    mergeCarts($user['id']);
    return true;
}

/**
 * Выход
 */
function logoutUser() {
    session_destroy();
    return true;
}
