document.addEventListener('DOMContentLoaded', () => {

    document.querySelectorAll('.add-to-cart').forEach(btn => {
        btn.addEventListener('click', async () => {

            const productId = btn.dataset.productId;
            const size = document.getElementById('product-size')?.value;

            if (!size) {
                alert('Выберите размер');
                return;
            }

            try {
                const response = await fetch('/api/cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        size: size,
                        quantity: 1
                    })
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Ошибка сервера');
                }

                alert('Товар добавлен в корзину');

            } catch (e) {
                console.error(e);
                alert('Ошибка соединения');
            }
        });
    });

});
