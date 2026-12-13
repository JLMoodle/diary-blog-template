
// Лабораторная работа №13
// Оптимизация JavaScript

const container = document.getElementById('posts');
const searchInput = document.getElementById('search-input');
const pagination = document.getElementById('pagination-container');
const searchResult = document.getElementById('search-result');
const pageInfo = document.getElementById('page-info');

// Счётчики производительности
const metrics = {
    cardHandlers: 0,
    requests: 0,
    renders: 0,
    skippedRenders: 0,
    domNodes: 0,
    resizeUpdates: 0
};

// Состояние интерфейса
let previousData = '';
let requestController = null;
let requestVersion = 0;


// ======================================
// 1. Debounce
// ======================================

function debounce(fn, delay) {
    let timer;

    function wrapped(...args) {
        clearTimeout(timer);

        timer = setTimeout(() => {
            fn(...args);
        }, delay);
    }

    wrapped.cancel = () => clearTimeout(timer);

    return wrapped;
}


// ======================================
// 2. Throttle через requestAnimationFrame
// ======================================

function throttleRAF(fn) {
    let waiting = false;

    return function (...args) {

        if (waiting) return;

        waiting = true;

        requestAnimationFrame(() => {
            waiting = false;
            fn(...args);
        });
    };
}

window.addEventListener('resize', throttleRAF(() => {

    metrics.resizeUpdates++;

    document.documentElement.style.setProperty(
        '--window-width',
        window.innerWidth + 'px'
    );
}));


// ======================================
// 3. Создание HTML-элементов
// ======================================

function createElement(tag, className, text) {

    const element = document.createElement(tag);

    if (className) {
        element.className = className;
    }

    if (text !== undefined) {
        element.textContent = text;
    }

    return element;
}


// ======================================
// 4. Создание карточки записи
// ======================================

function createPostElement(post) {

    const article = createElement('article', 'post-card');

    article.dataset.category = post.category_slug || '';

    const image = createElement('img', 'post-cover');

    image.src = 'img/cover.svg';
    image.alt = 'Обложка записи';
    image.loading = 'lazy';
    image.width = 800;
    image.height = 200;

    const title = createElement('h3', '', post.title);

    const date = post.created_at
        .substring(0, 10)
        .split('-')
        .reverse()
        .join('.');

    const meta = createElement(
        'p',
        'post-meta',
        (post.author_name || 'Без автора') + ' · ' + date
    );

    const category = createElement(
        'span',
        'category-tag',
        post.category_name || 'Без категории'
    );

    const preview = post.content.length > 250
        ? post.content.slice(0, 250) + '...'
        : post.content;

    const content = createElement('p', '', preview);

    const actions = createElement('div', 'post-actions');


    const links = [
        ['view', 'Читать']
    ];

    // Изменение и удаление доступны только
    // владельцу записи или администратору
    if (post.can_edit === true) {
        links.push(
            ['edit', 'Изменить'],
            ['delete', 'Удалить']
        );
    }


    links.forEach(([action, text]) => {

        const link = createElement(
            'a',
            action === 'delete' ? 'delete-link' : '',
            text
        );

        link.dataset.action = action;

        link.href = 'posts/' + action
            + '.php?id=' + encodeURIComponent(post.id);

        actions.append(link);
    });

    article.append(image, title, meta, category, content, actions);

    return article;
}


// ======================================
// 5. Упрощённый Virtual DOM
// ======================================

function renderPosts(posts) {

    // Сравниваем новые данные с предыдущими
    const currentData = JSON.stringify(posts);

    // Если данные не изменились — DOM не трогаем
    if (currentData === previousData) {
        metrics.skippedRenders++;
        return;
    }

    const fragment = document.createDocumentFragment();

    if (posts.length === 0) {

        fragment.append(
            createElement('p', '', 'Записи не найдены.')
        );

    } else {

        posts.forEach(post => {
            fragment.append(createPostElement(post));
        });
    }

    // Одна операция обновления контейнера
    container.replaceChildren(fragment);

    previousData = currentData;

    metrics.renders++;
    metrics.domNodes = container.querySelectorAll('*').length;
}


// ======================================
// 6. Делегирование событий
// ======================================

if (container) {

    container.addEventListener('click', event => {

        const link = event.target.closest('[data-action]');

        if (!link || !container.contains(link)) return;

        console.log('Действие:', link.dataset.action);

        if (event.ctrlKey || event.metaKey ||
            event.shiftKey || event.altKey) return;

        event.preventDefault();

        window.location.href = link.href;
    });

    metrics.cardHandlers = 1;
}


// ======================================
// 7. Формирование пагинации
// ======================================

function renderPagination(page, totalPages) {

    const fragment = document.createDocumentFragment();

    const params = new URLSearchParams(window.location.search);

    function addLink(number, text, active = false) {

        params.set('page', number);

        const link = createElement(
            'a',
            active ? 'active' : '',
            text
        );

        link.href = 'index.php?' + params.toString();

        fragment.append(link);
    }

    if (totalPages > 1) {

        if (page > 1) {
            addLink(page - 1, '‹ Назад');
        }

        for (let i = 1; i <= totalPages; i++) {
            addLink(i, String(i), i === page);
        }

        if (page < totalPages) {
            addLink(page + 1, 'Вперёд ›');
        }
    }

    const nav = createElement('div', 'pagination');

    nav.append(fragment);

    pagination.replaceChildren(nav);
}


// ======================================
// 8. Получение записей через Fetch
// ======================================

async function loadPosts() {

    if (requestController) {
        requestController.abort();
    }

    requestController = new AbortController();

    const version = ++requestVersion;
    const params = new URLSearchParams(window.location.search);

    metrics.requests++;

    try {

        const response = await fetch(
            'api/posts.php?' + params.toString(),
            {
               signal: requestController.signal,
               cache: 'no-store'
            }
        );

        if (!response.ok) {
            throw new Error('Ошибка HTTP');
        }

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message);
        }

        if (version !== requestVersion) return;

        renderPosts(data.posts);

        searchResult.textContent =
            'Найдено записей: ' + data.totalPosts;

        pageInfo.textContent =
            'Страница ' + data.page + ' из ' + data.totalPages;

        renderPagination(data.page, data.totalPages);

        console.log('Статистика:', { ...metrics });

    } catch (error) {

        if (error.name !== 'AbortError') {
            searchResult.textContent = 'Ошибка загрузки записей';
            console.error(error);
        }
    }
}


// ======================================
// 9. Живой поиск с debounce 300 мс
// ======================================

if (searchInput) {

    const searchForm = searchInput.closest('form');

    function runSearch() {

        const params = new URLSearchParams(window.location.search);

        const q = searchInput.value.trim();

        if (q) {
            params.set('q', q);
        } else {
            params.delete('q');
        }

        params.set('page', '1');

        history.replaceState(
            null,
            '',
            'index.php?' + params.toString()
        );

        loadPosts();
    }

    const delayedSearch = debounce(runSearch, 300);

    searchInput.addEventListener('input', () => {

        requestVersion++;

        if (requestController) {
            requestController.abort();
        }

        delayedSearch();
    });

    searchForm.addEventListener('submit', event => {

        event.preventDefault();

        delayedSearch.cancel();

        runSearch();
    });
}


// ======================================
// 10. Статистика производительности
// ======================================

if (container) {

    metrics.domNodes =
        container.querySelectorAll('*').length;
}

window.showMetrics = function () {
    console.table(metrics);
};

window.resetMetrics = function () {

    metrics.requests = 0;
    metrics.renders = 0;
    metrics.skippedRenders = 0;
    metrics.resizeUpdates = 0;
};

console.log('Оптимизированный блог загружен');
