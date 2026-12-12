
/* ============================================================
   Лабораторная работа №13 — Оптимизация JavaScript
   Делегирование, Debounce, Throttle, DocumentFragment
   ============================================================ */

// Счётчики для анализа оптимизации
const optimizationStats = {
    eventHandlers: 3,
    searchRequests: 0,
    renderedCards: 0
};

/* ---------- 1. Debounce ---------- */
function debounce(fn, delay = 300) {
    let timer = null;

    return function (...args) {
        clearTimeout(timer);

        timer = setTimeout(() => {
            fn.apply(this, args);
        }, delay);
    };
}

/* ---------- 2. Throttle через requestAnimationFrame ---------- */
function throttleRAF(fn) {
    let scheduled = false;

    return function (...args) {
        if (scheduled) return;

        scheduled = true;

        requestAnimationFrame(() => {
            fn.apply(this, args);
            scheduled = false;
        });
    };
}

/* ---------- 3. Создание карточки ---------- */
function createPostElement(post) {
    const card = document.createElement('article');
    card.className = 'post';

    const h3 = document.createElement('h3');
    h3.textContent = post.title;
    card.append(h3);

    const time = document.createElement('time');
    time.dateTime = post.date;
    time.textContent = post.date;
    card.append(time);

    const p = document.createElement('p');
    p.textContent = post.content;
    card.append(p);

    const actions = document.createElement('div');
    actions.className = 'actions';

    ['view', 'edit', 'delete'].forEach(action => {
        const link = document.createElement('a');

        link.href = '#';
        link.dataset.action = action;
        link.dataset.id = post.id;

        const labels = {
            view: 'Читать',
            edit: 'Изменить',
            delete: 'Удалить'
        };

        link.textContent = labels[action];
        actions.append(link);
    });

    card.append(actions);

    return card;
}

/* ---------- 4. Рендер через DocumentFragment ---------- */
function renderPosts(posts) {
    const container = document.getElementById('posts');

    if (!container) return;

    const fragment = document.createDocumentFragment();

    posts.forEach(post => {
        fragment.append(createPostElement(post));
    });

    container.replaceChildren(fragment);

    optimizationStats.renderedCards += posts.length;
}

/* ---------- 5. Делегирование событий ---------- */
function setupDelegation() {
    const container = document.getElementById('posts');

    if (!container) return;

    container.addEventListener('click', function (e) {
        const link = e.target.closest('[data-action]');

        if (!link || !container.contains(link)) return;

        e.preventDefault();

        const action = link.dataset.action;
        const id = link.dataset.id;

        if (action === 'view') {
            alert('Просмотр записи ID: ' + id);
        }

        if (action === 'edit') {
            alert('Редактирование записи ID: ' + id);
        }

        if (action === 'delete') {
            if (confirm('Удалить запись ID ' + id + '?')) {
                alert('Удаление записи ID ' + id + ' (демонстрация)');
            }
        }
    });
}

/* ---------- 6. Поиск с Debounce ---------- */
function setupSearch(posts) {
    const input = document.getElementById('search-input');

    if (!input) return;

    const handler = debounce(function (e) {
        optimizationStats.searchRequests++;

        const query = e.target.value.trim().toLowerCase();

        const filtered = posts.filter(post =>
            post.title.toLowerCase().includes(query) ||
            post.content.toLowerCase().includes(query)
        );

        renderPosts(filtered);

        console.log(
            'Поиск выполнен. Количество запросов:',
            optimizationStats.searchRequests
        );
    }, 300);

    input.addEventListener('input', handler);
}

/* ---------- 7. Throttle для Scroll ---------- */
function setupScrollThrottle() {
    const handler = throttleRAF(() => {
        console.log('Scroll:', window.scrollY);
    });

    window.addEventListener('scroll', handler, { passive: true });
}

/* ---------- 8. Throttle для Resize ---------- */
function setupResizeThrottle() {
    const handler = throttleRAF(() => {
        console.log(
            'Размер окна:',
            window.innerWidth,
            window.innerHeight
        );
    });

    window.addEventListener('resize', handler);
}

/* ---------- 9. Инициализация ---------- */
document.addEventListener('DOMContentLoaded', function () {
    const posts = [
        {
            id: 1,
            title: 'Изучение Git',
            content: 'Описание того, как я начала изучать Git.',
            date: '2026-09-01'
        },
        {
            id: 2,
            title: 'Знакомство с HTML',
            content: 'Изучение HTML и его особенностей.',
            date: '2026-10-08'
        },
        {
            id: 3,
            title: 'Организация обучения',
            content: 'Планирование системного изучения программирования.',
            date: '2026-09-02'
        },
        {
            id: 4,
            title: 'Спорт и здоровье',
            content: 'Важность физической активности для учебы.',
            date: '2026-09-10'
        },
        {
            id: 5,
            title: 'Мои хобби',
            content: 'Чем я занимаюсь в свободное время.',
            date: '2026-09-15'
        }
    ];

    renderPosts(posts);
    setupDelegation();
    setupSearch(posts);
    setupScrollThrottle();
    setupResizeThrottle();

    console.log('Лабораторная работа №13 запущена.');
});