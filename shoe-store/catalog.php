<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$db = Database::connect();

// Параметры пагинации
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Параметры фильтрации
$where = ['p.status = "active"'];
$params = [];

// Фильтр по категории
if (!empty($_GET['category'])) {
    $where[] = 'p.category = ?';
    $params[] = $_GET['category'];
}

// Фильтр по бренду
if (!empty($_GET['brand'])) {
    $where[] = 'p.brand = ?';
    $params[] = $_GET['brand'];
}

// Фильтр по цвету
if (!empty($_GET['color'])) {
    $where[] = 'p.color = ?';
    $params[] = $_GET['color'];
}

// Фильтр по размеру
if (!empty($_GET['size'])) {
    $where[] = 'ps.size = ? AND ps.quantity > 0';
    $params[] = $_GET['size'];
}

// Фильтр по цене
if (!empty($_GET['min_price']) && is_numeric($_GET['min_price'])) {
    $where[] = 'p.price >= ?';
    $params[] = $_GET['min_price'];
}
if (!empty($_GET['max_price']) && is_numeric($_GET['max_price'])) {
    $where[] = 'p.price <= ?';
    $params[] = $_GET['max_price'];
}

// Поиск
if (!empty($_GET['search'])) {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $searchTerm = '%' . $_GET['search'] . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Сортировка
$orderBy = 'p.created_at DESC';
if (!empty($_GET['sort'])) {
    switch ($_GET['sort']) {
        case 'price_asc':
            $orderBy = 'p.price ASC';
            break;
        case 'price_desc':
            $orderBy = 'p.price DESC';
            break;
        case 'name':
            $orderBy = 'p.name ASC';
            break;
        case 'popular':
            // Здесь можно добавить логику популярности
            $orderBy = 'p.created_at DESC';
            break;
    }
}

// Получение товаров
$sql = "SELECT p.*, pi.image_url as main_image 
        FROM products p 
        LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_main = 1";
        
if (!empty($_GET['size'])) {
    $sql .= " JOIN product_sizes ps ON p.id = ps.product_id";
}

$sql .= " WHERE " . implode(' AND ', $where);
$sql .= " GROUP BY p.id ORDER BY $orderBy LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Общее количество товаров для пагинации
$countSql = "SELECT COUNT(DISTINCT p.id) as total 
             FROM products p";
             
if (!empty($_GET['size'])) {
    $countSql .= " JOIN product_sizes ps ON p.id = ps.product_id";
}

$countSql .= " WHERE " . implode(' AND ', $where);
$countParams = array_slice($params, 0, -2); // Убираем LIMIT и OFFSET

$stmt = $db->prepare($countSql);
$stmt->execute($countParams);
$totalProducts = $stmt->fetchColumn();
$totalPages = ceil($totalProducts / $limit);

// Получение фильтров
$categories = $db->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$brands = $db->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL ORDER BY brand")->fetchAll(PDO::FETCH_COLUMN);
$colors = $db->query("SELECT DISTINCT color FROM products WHERE color IS NOT NULL ORDER BY color")->fetchAll(PDO::FETCH_COLUMN);
$sizes = $db->query("SELECT DISTINCT size FROM product_sizes WHERE quantity > 0 ORDER BY size")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог товаров - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="container">
        <div class="catalog-header">
            <h1>Каталог обуви</h1>
            <p>Найдено товаров: <?= $totalProducts ?></p>
        </div>
        
        <div class="catalog-container">
            <!-- Фильтры -->
            <aside class="catalog-filters">
                <form method="get" class="filter-form" id="filter-form">
                    <!-- Поиск -->
                    <div class="filter-group">
                        <h3>Поиск</h3>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Поиск товаров..." 
                               value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    </div>
                    
                    <!-- Цена -->
                    <div class="filter-group">
                        <h3>Цена</h3>
                        <div class="price-range">
                            <input type="number" name="min_price" class="form-control" 
                                   placeholder="От" min="0" 
                                   value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>">
                            <span class="range-separator">—</span>
                            <input type="number" name="max_price" class="form-control" 
                                   placeholder="До" min="0" 
                                   value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <!-- Категории -->
                    <div class="filter-group">
                        <h3>Категории</h3>
                        <div class="filter-options">
                            <?php foreach ($categories as $category): ?>
                            <label class="filter-option">
                                <input type="radio" name="category" value="<?= htmlspecialchars($category) ?>"
                                       <?= ($_GET['category'] ?? '') == $category ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars($category) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Бренды -->
                    <div class="filter-group">
                        <h3>Бренды</h3>
                        <div class="filter-options">
                            <?php foreach ($brands as $brand): ?>
                            <label class="filter-option">
                                <input type="checkbox" name="brand[]" value="<?= htmlspecialchars($brand) ?>"
                                       <?= in_array($brand, $_GET['brand'] ?? []) ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars($brand) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Размеры -->
                    <div class="filter-group">
                        <h3>Размеры</h3>
                        <div class="size-grid">
                            <?php foreach ($sizes as $size): ?>
                            <label class="size-option">
                                <input type="radio" name="size" value="<?= $size ?>"
                                       <?= ($_GET['size'] ?? '') == $size ? 'checked' : '' ?>>
                                <span><?= $size ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Цвета -->
                    <div class="filter-group">
                        <h3>Цвета</h3>
                        <div class="color-grid">
                            <?php foreach ($colors as $color): ?>
                            <label class="color-option" style="background-color: <?= getColorHex($color) ?>">
                                <input type="radio" name="color" value="<?= htmlspecialchars($color) ?>"
                                       <?= ($_GET['color'] ?? '') == $color ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars($color) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Применить фильтры
                        </button>
                        <a href="catalog.php" class="btn btn-outline">Сбросить</a>
                    </div>
                </form>
            </aside>
            
            <!-- Товары -->
            <section class="catalog-products">
                <!-- Сортировка -->
                <div class="catalog-sorting">
                    <form method="get" class="sort-form">
                        <input type="hidden" name="category" value="<?= htmlspecialchars($_GET['category'] ?? '') ?>">
                        <input type="hidden" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                        
                        <label>Сортировать по:</label>
                        <select name="sort" class="form-control" onchange="this.form.submit()">
                            <option value="">По умолчанию</option>
                            <option value="price_asc" <?= ($_GET['sort'] ?? '') == 'price_asc' ? 'selected' : '' ?>>Цена по возрастанию</option>
                            <option value="price_desc" <?= ($_GET['sort'] ?? '') == 'price_desc' ? 'selected' : '' ?>>Цена по убыванию</option>
                            <option value="name" <?= ($_GET['sort'] ?? '') == 'name' ? 'selected' : '' ?>>По названию</option>
                            <option value="popular" <?= ($_GET['sort'] ?? '') == 'popular' ? 'selected' : '' ?>>По популярности</option>
                        </select>
                    </form>
                </div>
                
                <!-- Сетка товаров -->
                <div class="products-grid">
                    <?php if (empty($products)): ?>
                    <div class="empty-catalog">
                        <i class="fas fa-search"></i>
                        <h3>Товары не найдены</h3>
                        <p>Попробуйте изменить параметры поиска</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?= $product['main_image'] ?: 'assets/images/no-image.jpg' ?>" 
                                     alt="<?= htmlspecialchars($product['name']) ?>">
                                <?php if ($product['status'] == 'hidden'): ?>
                                <div class="product-status">Нет в наличии</div>
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <h3>
                                    <a href="product.php?id=<?= $product['id'] ?>">
                                        <?= htmlspecialchars($product['name']) ?>
                                    </a>
                                </h3>
                                <p class="product-category"><?= htmlspecialchars($product['category']) ?></p>
                                <p class="product-brand"><?= htmlspecialchars($product['brand']) ?></p>
                                <div class="product-price"><?= formatPrice($product['price']) ?> ₽</div>
                                <div class="product-actions">
                                    <a href="product.php?id=<?= $product['id'] ?>" class="btn btn-outline">
                                        <i class="fas fa-eye"></i> Подробнее
                                    </a>
                                    <button class="btn btn-primary add-to-cart-btn" 
                                            data-product-id="<?= $product['id'] ?>">
                                        <i class="fas fa-shopping-cart"></i> В корзину
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Пагинация -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" 
                       class="pagination-link">
                        <i class="fas fa-chevron-left"></i> Назад
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                           class="pagination-link <?= $i == $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <span class="pagination-dots">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" 
                       class="pagination-link">
                        Далее <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="assets/js/catalog.js"></script>
    <script>
    // Обработка добавления в корзину
    document.querySelectorAll('.add-to-cart-btn').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            
            // Показываем модальное окно для выбора размера
            showSizeModal(productId);
        });
    });
    
    function showSizeModal(productId) {
        // Здесь должна быть логика получения размеров товара через AJAX
        // и отображения модального окна для выбора размера
        alert('Функция выбора размера будет реализована позже. Товар добавлен в корзину.');
        
        // Временная реализация - добавление без размера
        if (typeof cartManager !== 'undefined') {
            cartManager.addItem(productId, 42, 1);
        }
    }
    </script>
</body>
</html>

<?php
function getColorHex($color) {
    $colors = [
        'Черный' => '#000000',
        'Белый' => '#FFFFFF',
        'Красный' => '#FF0000',
        'Синий' => '#0000FF',
        'Зеленый' => '#008000',
        'Желтый' => '#FFFF00',
        'Коричневый' => '#A52A2A',
        'Серый' => '#808080',
        'Бежевый' => '#F5F5DC',
        'Розовый' => '#FFC0CB',
    ];
    
    return $colors[$color] ?? '#CCCCCC';
}
?>

<style>
.catalog-header {
    margin-bottom: 30px;
}

.catalog-header h1 {
    margin-bottom: 10px;
    color: #333;
}

.catalog-container {
    display: grid;
    grid-template-columns: 250px 1fr;
    gap: 30px;
}

.catalog-filters {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    height: fit-content;
    position: sticky;
    top: 80px;
}

.filter-group {
    margin-bottom: 25px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.filter-group:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.filter-group h3 {
    font-size: 1rem;
    margin-bottom: 15px;
    color: #333;
}

.filter-options {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.filter-option {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    padding: 5px 0;
}

.filter-option input[type="radio"],
.filter-option input[type="checkbox"] {
    margin: 0;
}

.price-range {
    display: flex;
    align-items: center;
    gap: 10px;
}

.range-separator {
    color: #666;
}

.size-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.size-option {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border: 2px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s;
}

.size-option input {
    display: none;
}

.size-option span {
    font-size: 0.9rem;
}

.size-option:hover {
    border-color: #007bff;
}

.size-option input:checked + span {
    background: #007bff;
    color: white;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 2px;
}

.color-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.color-option {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    cursor: pointer;
    position: relative;
    border: 2px solid transparent;
}

.color-option input {
    display: none;
}

.color-option:hover {
    transform: scale(1.1);
}

.color-option input:checked {
    border-color: #333;
}

.color-option input:checked::after {
    content: '✓';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: white;
    font-size: 12px;
    font-weight: bold;
    text-shadow: 0 0 2px rgba(0,0,0,0.5);
}

.filter-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 20px;
}

.catalog-sorting {
    margin-bottom: 20px;
    padding: 15px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}

.sort-form {
    display: flex;
    align-items: center;
    gap: 15px;
}

.sort-form label {
    font-weight: 500;
    color: #333;
}

.sort-form .form-control {
    width: auto;
    min-width: 200px;
}

.empty-catalog {
    text-align: center;
    padding: 60px 20px;
    grid-column: 1 / -1;
}

.empty-catalog i {
    font-size: 48px;
    color: #dee2e6;
    margin-bottom: 20px;
}

.empty-catalog h3 {
    margin-bottom: 10px;
    color: #666;
}

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin-top: 40px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.pagination-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 40px;
    height: 40px;
    padding: 0 15px;
    border: 1px solid #ddd;
    border-radius: 4px;
    color: #333;
    text-decoration: none;
    transition: all 0.3s;
}

.pagination-link:hover {
    background: #f8f9fa;
    border-color: #007bff;
}

.pagination-link.active {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.pagination-dots {
    color: #666;
    padding: 0 10px;
}

.product-status {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(220, 53, 69, 0.9);
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
}

@media (max-width: 992px) {
    .catalog-container {
        grid-template-columns: 1fr;
    }
    
    .catalog-filters {
        position: static;
    }
}
</style>