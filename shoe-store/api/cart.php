<?php
require_once '../includes/config.php';
require_once '../includes/database.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$data = json_decode(file_get_contents('php://input'), true);

if (
    empty($data['product_id']) ||
    empty($data['size']) ||
    empty($data['quantity'])
) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Неверные данные']);
    exit;
}

$db = Database::connect();
$sessionId = session_id();
$productId = (int)$data['product_id'];
$size = $data['size'];
$quantity = (int)$data['quantity'];

try {
    // Проверяем, есть ли товар уже в корзине
    $stmt = $db->prepare("
        SELECT id, quantity
        FROM cart_items
        WHERE session_id = ? AND product_id = ? AND size = ?
    ");
    $stmt->execute([$sessionId, $productId, $size]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($item) {
        // Обновляем количество
        $stmt = $db->prepare("
            UPDATE cart_items
            SET quantity = quantity + ?
            WHERE id = ?
        ");
        $stmt->execute([$quantity, $item['id']]);
    } else {
        // Вставляем новый товар
        $stmt = $db->prepare("
            INSERT INTO cart_items (session_id, product_id, size, quantity)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$sessionId, $productId, $size, $quantity]);
    }

    echo json_encode(['success' => true]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Ошибка сервера',
        'debug' => $e->getMessage()
    ]);
}
