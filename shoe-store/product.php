<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

if (!isset($_GET['id'])) {
    http_response_code(404);
    exit('Товар не найден');
}

$productId = (int)$_GET['id'];
$db = Database::connect();

/* === Товар === */
$stmt = $db->prepare("
    SELECT p.*, 
           (SELECT image_url FROM product_images 
            WHERE product_id = p.id AND is_main = 1 LIMIT 1) AS image
    FROM products p
    WHERE p.id = ? AND p.status = 'active'
");
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    http_response_code(404);
    exit('Товар не найден');
}

/* === Размеры === */
$stmt = $db->prepare("
    SELECT size, quantity 
    FROM product_sizes 
    WHERE product_id = ? AND quantity > 0
    ORDER BY size
");
$stmt->execute([$productId]);
$sizes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= e($product['name']) ?> — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="container">

    <div class="product-page">

        <div class="product-image">
            <img src="<?= $product['image'] ?: 'assets/images/no-image.jpg' ?>"
                 alt="<?= e($product['name']) ?>">
        </div>

        <div class="product-info">

            <h1><?= e($product['name']) ?></h1>

            <?php if ($product['brand']): ?>
                <div class="product-brand"><?= e($product['brand']) ?></div>
            <?php endif; ?>

            <div class="product-price">
                <?= formatPrice($product['price']) ?> ₽
            </div>

            <!-- ВЫБОР РАЗМЕРА -->
            <div class="product-sizes">
                <label for="product-size">Размер:</label>

                <select id="product-size">
                    <option value="">Выберите размер</option>
                    <?php foreach ($sizes as $size): ?>
                        <option value="<?= e($size['size']) ?>">
                            <?= e($size['size']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- КНОПКА ДОБАВЛЕНИЯ -->
            <button
                class="btn btn-primary add-to-cart"
                data-product-id="<?= $product['id'] ?>"
            >
                Добавить в корзину
            </button>

        </div>
    </div>

</main>

<?php include 'includes/footer.php'; ?>

<script src="assets/js/main.js"></script>
</body>
</html>
