<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';
require_once 'includes/cart.php';

// Устанавливаем заголовок JSON
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Метод не поддерживается');
    }
    
    $productId = intval($_POST['product_id'] ?? 0);
    $size = $_POST['size'] ?? '';
    $quantity = intval($_POST['quantity'] ?? 1);
    
    if ($productId <= 0) {
        throw new Exception('Не указан товар');
    }
    
    if (empty($size)) {
        throw new Exception('Не указан размер');
    }
    
    if ($quantity <= 0) {
        throw new Exception('Некорректное количество');
    }
    
    // Получаем или создаем корзину
    if (isLoggedIn()) {
        $cartId = getOrCreateCart($_SESSION['user_id']);
    } else {
        $sessionId = session_id();
        $cartId = getOrCreateCart(null, $sessionId);
    }
    
    // Добавляем товар в корзину
    $result = addToCart($cartId, $productId, $size, $quantity);
    
    if ($result['success']) {
        $response['success'] = true;
        $response['message'] = 'Товар добавлен в корзину';
        
        // Получаем обновленное количество товаров в корзине
        $cartItems = getCartItems($cartId);
        $totalCount = 0;
        foreach ($cartItems as $item) {
            $totalCount += $item['quantity'];
        }
        $response['cart_count'] = $totalCount;
    } else {
        $response['message'] = $result['error'];
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>