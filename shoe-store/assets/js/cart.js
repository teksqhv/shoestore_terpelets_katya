const CART_API = '/shoe-store/api/cart/cart.php';

async function addToCart(productId, size, quantity = 1) {
    try {
        const response = await ajaxRequest(CART_API, {
            method: 'POST',
            data: {
                action: 'add',
                product_id: productId,
                size: size,
                quantity: quantity
            }
        });

        if (!response.success) {
            alert(response.error || 'Ошибка добавления в корзину');
            return;
        }

        updateCartCount(response.count);
    } catch (e) {
        alert('Система корзины не загружена. Пожалуйста, обновите страницу.');
        console.error(e);
    }
}

async function loadCart() {
    try {
        const response = await ajaxRequest(CART_API);

        if (!response.success) return;

        updateCartCount(response.count);
    } catch (e) {
        console.error(e);
    }
}

function updateCartCount(count) {
    const el = document.querySelector('.cart-count');
    if (el) el.textContent = count;
}

document.addEventListener('DOMContentLoaded', loadCart);
