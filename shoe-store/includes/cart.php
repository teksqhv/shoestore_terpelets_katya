<?php

function getOrCreateCart($userId = null) {
    $db = Database::connect();
    $sessionId = session_id();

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

    $stmt = $db->prepare("INSERT INTO carts (user_id, session_id) VALUES (?, ?)");
    $stmt->execute([$userId, $sessionId]);

    return $db->lastInsertId();
}


function addToCart($cartId, $productId, $quantity = 1) {
    $db = Database::connect();

    // проверяем товар
    $stmt = $db->prepare("
        SELECT id, status 
        FROM products 
        WHERE id = ? AND status = 'active'
    ");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        return ['success' => false, 'error' => 'Товар недоступен'];
    }

    // есть ли уже в корзине
    $stmt = $db->prepare("
        SELECT id, quantity 
        FROM cart_items 
        WHERE cart_id = ? AND product_id = ?
    ");
    $stmt->execute([$cartId, $productId]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($item) {
        $stmt = $db->prepare("
            UPDATE cart_items 
            SET quantity = quantity + ? 
            WHERE id = ?
        ");
        $stmt->execute([$quantity, $item['id']]);
    } else {
        $stmt = $db->prepare("
            INSERT INTO cart_items (cart_id, product_id, quantity) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$cartId, $productId, $quantity]);
    }

    return ['success' => true];
}

function getCartItems($cartId) {
    $db = Database::connect();

    $stmt = $db->prepare("
        SELECT 
            ci.id,
            ci.product_id,
            ci.size,
            ci.quantity,
            p.name,
            p.price,
            p.brand,
            (
                SELECT image_url 
                FROM product_images 
                WHERE product_id = p.id AND is_main = 1 
                LIMIT 1
            ) AS image
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        WHERE ci.cart_id = ?
        ORDER BY ci.id DESC
    ");
    $stmt->execute([$cartId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updateCartItemQuantity($cartItemId, $quantity) {
    $db = Database::connect();

    if ($quantity <= 0) {
        $stmt = $db->prepare("DELETE FROM cart_items WHERE id = ?");
        $stmt->execute([$cartItemId]);
        return ['success' => true];
    }

    $stmt = $db->prepare("
        UPDATE cart_items 
        SET quantity = ? 
        WHERE id = ?
    ");
    $stmt->execute([$quantity, $cartItemId]);

    return ['success' => true];
}

function removeFromCart($cartItemId) {
    $db = Database::connect();
    $stmt = $db->prepare("DELETE FROM cart_items WHERE id = ?");
    return $stmt->execute([$cartItemId]);
}

function clearCart($cartId) {
    $db = Database::connect();
    $stmt = $db->prepare("DELETE FROM cart_items WHERE cart_id = ?");
    return $stmt->execute([$cartId]);
}

function getCartTotal($cartId) {
    $db = Database::connect();

    $stmt = $db->prepare("
        SELECT SUM(ci.quantity * p.price) AS total
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        WHERE ci.cart_id = ?
    ");
    $stmt->execute([$cartId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row['total'] ? (float)$row['total'] : 0;
}
