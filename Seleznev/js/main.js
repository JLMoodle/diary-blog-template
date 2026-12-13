/**
 * Debounce — выполнение функции после паузы в действиях пользователя.
 */
function debounce(callback, delay = 300) {
    let timeoutId;

    return function (...args) {
        clearTimeout(timeoutId);

        const context = this;

        timeoutId = setTimeout(() => {
            callback.apply(context, args);
        }, delay);
    };
}
/**
 * Throttle — ограничение частоты выполнения через requestAnimationFrame.
 */
function throttle(callback) {
    let framePending = false;

    return function (...args) {
        if (framePending) {
            return;
        }

        framePending = true;

        const context = this;

        requestAnimationFrame(() => {
            framePending = false;
            callback.apply(context, args);
        });
    };
}
/**
 * Создание HTML-элемента для одной публикации.
 */
function createPostElement(post) {
    const id = Number(post.id);

    const article = document.createElement('article');
    article.className = 'post';

    const title = document.createElement('h3');
    const titleLink = createActionLink(
        'view',
        'Читать',
        id,
        post.title
    );

    title.append(titleLink);

    const time = document.createElement('time');
    time.dateTime = post.created_at;
    time.textContent = post.created_at;

    const content = document.createElement('p');
    const text = String(post.content || '');
    const characters = Array.from(text);

    content.textContent = characters.length > 200
        ? characters.slice(0, 200).join('') + '…'
        : text;

    article.append(title, time, content);

    article.append(
        createMetaLine('Категория', post.category_name || 'Без категории'),
        createMetaLine('Автор', post.author_name || 'Автор не указан'),
        createMetaLine('Комментарии', String(Number(post.comments_count) || 0))
    );

    const actions = document.createElement('p');

    // Ссылка на просмотр доступна всем посетителям.
    actions.append(
        createActionLink('view', 'Читать', id)
    );

    // Редактирование и удаление доступны только владельцу или администратору.
    if (post.can_manage === true) {
        actions.append(document.createTextNode(' · '));

        actions.append(
            createActionLink('edit', 'Изменить', id)
        );

        actions.append(document.createTextNode(' · '));

        actions.append(
            createActionLink('delete', 'Удалить', id)
        );
    }

    article.append(actions);

    // Поддержка ленивой загрузки, если у публикации есть изображение.
    if (
        typeof post.image_url === 'string' &&
        /^(https?:\/\/|\/)/i.test(post.image_url)
    ) {
        const image = document.createElement('img');

        image.src = post.image_url;
        image.alt = post.title || 'Изображение публикации';
        image.loading = 'lazy';

        article.prepend(image);
    }

    return article;
}
/**
 * Создание ссылки действия.
 */
function createActionLink(action, label, id, text = label) {
    const routes = {
        view: '/posts/view.php',
        edit: '/posts/edit.php',
        delete: '/posts/delete.php'
    };

    const link = document.createElement('a');

    link.href = `${routes[action]}?id=${encodeURIComponent(id)}`;
    link.dataset.action = action;
    link.dataset.id = String(id);
    link.textContent = text;

    return link;
}


/**
 * Создание строки метаданных публикации.
 */
function createMetaLine(label, value) {
    const paragraph = document.createElement('p');
    const strong = document.createElement('strong');

    strong.textContent = `${label}:`;

    paragraph.append(
        strong,
        document.createTextNode(` ${value}`)
    );

    return paragraph;
}
/**
 * Пакетное отображение публикаций.
 */
function renderPosts(posts, container) {
    const fragment = document.createDocumentFragment();

    if (posts.length === 0) {
        const message = document.createElement('p');

        message.className = 'empty';
        message.textContent = 'Записей не найдено.';

        fragment.append(message);
    } else {
        posts.forEach(post => {
            fragment.append(createPostElement(post));
        });
    }

    container.replaceChildren(fragment);
}
document.addEventListener('DOMContentLoaded', () => {

    // Находим контейнер публикаций
    const postsContainer = document.getElementById('posts');

    if (postsContainer) {

        // Делегирование событий: один обработчик на весь контейнер
        postsContainer.addEventListener('click', event => {

            const actionTarget = event.target.closest('[data-action]');

            if (!actionTarget || !postsContainer.contains(actionTarget)) {
                return;
            }

            const action = actionTarget.dataset.action;
            const id = Number(actionTarget.dataset.id);

            const routes = {
                view: '/posts/view.php',
                edit: '/posts/edit.php',
                delete: '/posts/delete.php'
            };

            if (!routes[action] || !Number.isSafeInteger(id) || id <= 0) {
                return;
            }

            event.preventDefault();

            window.location.href = `${routes[action]}?id=${id}`;
        });


        // Получаем массив публикаций из JSON
        const postsData = document.getElementById('posts-data');

        if (postsData) {
            try {
                const posts = JSON.parse(postsData.textContent);

                if (Array.isArray(posts)) {
                    renderPosts(posts, postsContainer);
                }

            } catch (error) {
                console.error('Ошибка чтения публикаций:', error);
            }
        }
    }


    // Debounce для поиска
    const searchInput = document.getElementById('search-input');

    if (searchInput) {
        const searchForm = searchInput.closest('form');

        if (searchForm) {
            searchInput.addEventListener(
                'input',
                debounce(() => {
                    searchForm.requestSubmit();
                }, 300)
            );
        }
    }


    // Обработчик прокрутки и изменения размера окна
    function updateViewportState() {
        document.body.classList.toggle(
            'is-scrolled',
            window.scrollY > 100
        );
    }

    const throttledViewportUpdate = throttle(updateViewportState);

    window.addEventListener(
        'scroll',
        throttledViewportUpdate,
        { passive: true }
    );

    window.addEventListener(
        'resize',
        throttledViewportUpdate
    );

    updateViewportState();

});