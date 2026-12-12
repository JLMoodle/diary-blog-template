// 1. Вспомогательная функция debounce (задержка)
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// 2. Вспомогательная функция throttle (для scroll/resize)
function throttle(func) {
    let isThrottled = false;
    let savedArgs = null;
    let savedThis = null;

    return function wrapper() {
        if (isThrottled) {
            savedArgs = arguments;
            savedThis = this;
            return;
        }

        func.apply(this, arguments);
        isThrottled = true;

        requestAnimationFrame(() => {
            isThrottled = false;
            if (savedArgs) {
                wrapper.apply(savedThis, savedArgs);
                savedArgs = savedThis = null;
            }
        });
    };
}

// 3. Делегирование событий для кнопок (Удалить, Изменить, Читать)
document.addEventListener('DOMContentLoaded', () => {
    const postsContainer = document.getElementById('posts-container');

    if (postsContainer) {
        postsContainer.addEventListener('click', (e) => {
            // Ищем ближайший элемент с атрибутом data-action
            const actionTarget = e.target.closest('[data-action]');
            
            if (!actionTarget) return;

            const action = actionTarget.dataset.action;
            const id = actionTarget.dataset.id;

            if (action === 'delete') {
                // Для удаления просим подтверждение
                if (confirm('Вы уверены, что хотите удалить эту запись?')) {
                    window.location.href = `posts/delete.php?id=${id}`;
                }
            } else if (action === 'edit') {
                window.location.href = `posts/edit.php?id=${id}`;
            } else if (action === 'view') {
                window.location.href = `posts/view.php?id=${id}`;
            }
        });
    }

    // 4. Debounce для поиска
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        // При вводе текста ждем 300 мс и потом отправляем форму
        searchInput.addEventListener('input', debounce(function() {
            // Находим ближайшую форму и отправляем её
            this.closest('form').submit();
        }, 500)); // 500 мс для удобства (пока печатаете, форма не улетает)
    }

    // 5. Throttling для scroll (просто для примера в консоли)
    window.addEventListener('scroll', throttle(() => {
        console.log('Scroll event fired (throttled)');
    }));
});