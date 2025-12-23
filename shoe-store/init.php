<?php
// Инициализация базы данных и тестовых данных

require_once 'includes/config.php';
require_once 'includes/database.php';

echo "<h1>Инициализация базы данных</h1>";

try {

    /* === Папки === */
    if (!is_dir(dirname(DB_PATH))) {
        mkdir(dirname(DB_PATH), 0777, true);
        echo "<p>Создана папка storage</p>";
    }

    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0777, true);
        echo "<p>Создана папка uploads</p>";
    }

    /* === Подключение к БД === */
    $db = Database::connect();
    echo "<p style='color: green;'>✅ База данных подключена</p>";

    /* === ОЧИСТКА ДАННЫХ === */
    $db->exec("DELETE FROM product_images");
    $db->exec("DELETE FROM product_sizes");
    $db->exec("DELETE FROM products");

    echo "<p>🧹 Старые товары удалены</p>";

    /* === НОВЫЕ ТОВАРЫ === */
    $testProducts = [
        [
            'name' => 'Лоферы кожаные Classic',
            'description' => 'Удобные лоферы для повседневной носки и офиса',
            'category' => 'Мужская обувь',
            'brand' => 'Ecco',
            'price' => 7490,
            'color' => 'Темно-коричневый',
            'material' => 'Натуральная кожа'
        ],
        [
            'name' => 'Балетки с заострённым носком',
            'description' => 'Лёгкие балетки для города и работы',
            'category' => 'Женская обувь',
            'brand' => 'Massimo Dutti',
            'price' => 5290,
            'color' => 'Черный',
            'material' => 'Натуральная кожа'
        ],
        [
            'name' => 'Треккинговые ботинки Outdoor Pro',
            'description' => 'Прочные ботинки для походов и активного отдыха',
            'category' => 'Мужская обувь',
            'brand' => 'Salomon',
            'price' => 14990,
            'color' => 'Серый',
            'material' => 'Текстиль / Мембрана'
        ],
        [
            'name' => 'Слипоны городские',
            'description' => 'Минималистичные слипоны для ежедневного использования',
            'category' => 'Унисекс',
            'brand' => 'Vans',
            'price' => 4890,
            'color' => 'Темно-синий',
            'material' => 'Текстиль'
        ],
        [
            'name' => 'Сандалии анатомические',
            'description' => 'Комфортные сандалии с поддержкой стопы',
            'category' => 'Женская обувь',
            'brand' => 'Birkenstock',
            'price' => 6990,
            'color' => 'Коричневый',
            'material' => 'Нубук'
        ],
        [
            'name' => 'Кроссовки детские с липучками',
            'description' => 'Лёгкие и удобные кроссовки для активных детей',
            'category' => 'Детская обувь',
            'brand' => 'Geox',
            'price' => 3790,
            'color' => 'Синий',
            'material' => 'Текстиль / ЭВА'
        ]
    ];

    foreach ($testProducts as $product) {

        $stmt = $db->prepare("
            INSERT INTO products (name, description, category, brand, price, color, material)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $product['name'],
            $product['description'],
            $product['category'],
            $product['brand'],
            $product['price'],
            $product['color'],
            $product['material']
        ]);

        $productId = $db->lastInsertId();

        /* === Размеры === */
        foreach ([36, 37, 38, 39, 40, 41, 42, 43] as $size) {
            $stmt = $db->prepare("
                INSERT INTO product_sizes (product_id, size, quantity)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$productId, $size, rand(3, 20)]);
        }

        /* === Изображения === */
        $images = [
            'https://via.placeholder.com/400x400?text=' . urlencode($product['name']),
            'https://via.placeholder.com/400x400?text=Side+View',
            'https://via.placeholder.com/400x400?text=Back+View'
        ];

        foreach ($images as $i => $url) {
            $stmt = $db->prepare("
                INSERT INTO product_images (product_id, image_url, is_main)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$productId, $url, $i === 0 ? 1 : 0]);
        }
    }

    echo "<p style='color: green;'>✅ Добавлено " . count($testProducts) . " новых товаров</p>";

    /* === Менеджер === */
    $stmt = $db->prepare("
        INSERT OR IGNORE INTO users (email, password, name, role)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        'manager@store.com',
        password_hash('manager123', PASSWORD_BCRYPT),
        'Менеджер',
        'manager'
    ]);

    echo "<p style='color: green;'>✅ Тестовый менеджер готов</p>";

    echo "<p style='font-size: 18px; color: green;'>✔ Инициализация завершена</p>";
    echo "<p><a href='index.php'>Перейти на сайт</a></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Ошибка: {$e->getMessage()}</p>";
}
