const basePosts = [
    {
        "id": "music",
        "title": "Ещё один круг",
        "category": "Музыка",
        "date": "2026-11-23",
        "content": "Самое обидное в короткой дороге — когда ты уже у подъезда, а в наушниках только начался лучший кусок трека.",
        "continuation": "Есть два варианта: выключить на полуслове или сделать круг вокруг дома. У второго есть минус. На обратном пути может начаться ещё один хороший трек.",
        "author": "Макар Смышляев"
    },
    {
        "id": "photos",
        "title": "Луна размером с пиксель",
        "category": "Фотоплёнка",
        "date": "2026-11-22",
        "content": "Глазами видишь огромную луну над крышей. Достаёшь телефон — и вот у тебя на чёрном фоне белая точка.",
        "continuation": "Такую фотку легко удалить. А потом замечаешь в нижнем углу вывеску магазина и сразу вспоминаешь, откуда смотрел. Ради этого угла пусть лежит.",
        "author": "Макар Смышляев"
    },
    {
        "id": "notes",
        "title": "Важная мысль в час ночи",
        "category": "Заметки",
        "date": "2026-11-21",
        "content": "Если ночью записать «утром пойму», утром у тебя будет ровно одна зацепка. Почерк твой.",
        "continuation": "Предлагаю правило для ночных заметок: оставлять хотя бы одно существительное. «Утром пойму про чайник» — уже какое-то начало расследования.",
        "author": "Макар Смышляев"
    },
    {
        "id": "playlist",
        "title": "Плейлист на одну остановку",
        "category": "Музыка",
        "date": "2026-11-20",
        "content": "Пока выбирал песню для короткой поездки, автобус уже подъехал к моей остановке.",
        "continuation": "На обратном пути включил первый трек ещё до посадки. Успел и припев, и свою остановку.",
        "author": "Макар Смышляев"
    },
    {
        "id": "light",
        "title": "Свет в окне напротив",
        "category": "Фотоплёнка",
        "date": "2026-11-19",
        "content": "На снимке вечернего двора одно окно получилось ярче всех фонарей.",
        "continuation": "Приблизил кадр в поисках лампы. Оказалось, стекло поймало последние минуты заката.",
        "author": "Макар Смышляев"
    }
];

const board = document.querySelector('#posts');
const windows = document.querySelector('#windows');
const categoryButtons = document.querySelectorAll('[data-category]');
const icons = { 'Музыка': 'music', 'Фотоплёнка': 'photos', 'Заметки': 'notes' };
const dateFormat = new Intl.DateTimeFormat('ru', { dateStyle: 'long', timeZone: 'UTC' });
let topLayer = 0;

function sortPostsByDate(list) {
    return [...list].sort((left, right) => right.date.localeCompare(left.date));
}

function filterByCategory(list, category) {
    if (!category) return list;
    return list.filter(post => post.category === category);
}

function element(tag, text) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    return node;
}

function postDate(post) {
    const time = element('time', dateFormat.format(new Date(post.date)));
    time.dateTime = post.date;
    return time;
}

function renderPosts(list) {
    board.replaceChildren();
    if (list.length === 0) {
        board.append(element('p', 'Записей нет.'));
        return;
    }
    for (const post of list) board.append(createPostElement(post));
    layoutIcons();
}

function createPostElement(post) {
    const card = element('article');
    card.classList.add('file', icons[post.category] || 'notes');
    const heading = element('h3');
    const button = element('button');
    button.dataset.post = post.id;
    const icon = element('span');
    icon.className = 'preview';
    icon.setAttribute('aria-hidden', 'true');
    button.append(icon, element('span', post.title));
    button.addEventListener('click', () => openPost(post));
    heading.append(button);
    card.append(heading, postDate(post));
    card.dataset.id = post.id;
    attachIconDrag(button, card, post.id);
    return card;
}

function raiseWindow(panel) {
    panel.style.zIndex = ++topLayer;
}

function closeWindow(panel, post) {
    panel.remove();
    const remaining = [...windows.children].sort((a, b) => b.style.zIndex - a.style.zIndex);
    const nextFocus = remaining[0] || board.querySelector('[data-post="' + post.id + '"]')
        || document.querySelector('[aria-pressed="true"]');
    nextFocus.focus();
}

function openPost(post) {
    const id = 'window-' + post.id;
    const existing = document.getElementById(id);
    if (existing) {
        raiseWindow(existing);
        existing.focus();
        return;
    }
    const panel = element('section');
    panel.className = 'window';
    panel.id = id;
    panel.tabIndex = -1;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-labelledby', id + '-title');
    // Reuse a free position when an earlier window has been closed.
    const used = new Set([...windows.children].map(node => Number(node.dataset.slot)));
    let slot = 0;
    while (used.has(slot)) slot++;
    panel.dataset.slot = slot;
    panel.style.setProperty('--slot', slot);
    const bar = element('header');
    bar.className = 'bar';
    const close = element('button', '×');
    close.setAttribute('aria-label', 'Закрыть запись');
    close.addEventListener('click', () => closeWindow(panel, post));
    bar.append(element('span', post.category), close);
    const paper = element('div');
    paper.className = 'paper';
    const title = element('h2', post.title);
    title.id = id + '-title';
    const details = element('details');
    details.append(element('summary', 'Продолжение записи'), element('p', post.continuation));
    paper.append(postDate(post), title, element('p', post.content));
    if (post.continuation) paper.append(details);
    panel.append(bar, paper);
    panel.addEventListener('pointerdown', () => raiseWindow(panel));
    panel.addEventListener('focusin', () => raiseWindow(panel));
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeWindow(panel, post);
    });
    windows.append(panel);
    attachWindowDrag(bar, panel);
    panel.focus();
}

for (const button of categoryButtons) {
    button.addEventListener('click', () => {
        for (const item of categoryButtons) item.setAttribute('aria-pressed', String(item === button));
        renderPosts(sortPostsByDate(filterByCategory(posts, button.dataset.category)));
    });
}
const postsKey = 'diary-blog-user-posts';
const positionKey = 'diary-blog-icon-positions';

function readSaved(key, fallback) {
    try {
        return JSON.parse(localStorage.getItem(key)) ?? fallback;
    } catch {
        return fallback;
    }
}

const saved = readSaved(postsKey, []);
const userPosts = Array.isArray(saved) ? saved.filter(post =>
    post && post.id && typeof post.title === 'string' && typeof post.content === 'string'
    && Object.hasOwn(icons, post.category) && Number.isFinite(Date.parse(post.date))) : [];
const posts = [...userPosts, ...basePosts];
const positions = new Map(Object.entries(readSaved(positionKey, {})));
const desktop = matchMedia('(min-width: 769px)');
const statusLine = document.querySelector('#status');

function limit(value, max) {
    return Math.max(0, Math.min(value, Math.max(0, max)));
}

function layoutIcons() {
    if (!desktop.matches) return;
    const columns = Math.max(2, Math.floor(board.clientWidth / 180));
    const rows = Math.ceil(posts.length / columns);
    board.style.setProperty('--board-height', Math.max(475, rows * 245) + 'px');
    for (const card of board.querySelectorAll('.file')) {
        const id = card.dataset.id;
        const index = posts.findIndex(post => String(post.id) === id);
        const xRange = board.clientWidth - card.offsetWidth;
        const yRange = board.clientHeight - card.offsetHeight;
        const savedPoint = positions.get(id);
        const col = index % columns;
        const x = savedPoint ? savedPoint.x * xRange : col * board.clientWidth / columns;
        const y = savedPoint ? savedPoint.y * yRange : Math.floor(index / columns) * 245 + (col % 2) * 48;
        card.style.left = limit(x, xRange) + 'px';
        card.style.top = limit(y, yRange) + 'px';
    }
}

// The movement threshold separates clicks from drags.
function attachDrag(handle, start, finish) {
    let drag;
    let swallowClick = false;
    handle.addEventListener('pointerdown', event => {
        if (event.button !== 0 || !event.isPrimary) return;
        swallowClick = false;
        const move = start(event);
        if (!move) return;
        handle.setPointerCapture(event.pointerId);
        drag = { id: event.pointerId, x: event.clientX, y: event.clientY, move, active: false };
    });
    handle.addEventListener('pointermove', event => {
        if (!drag || drag.id !== event.pointerId) return;
        if (!event.buttons) { drag = null; return; }
        const dx = event.clientX - drag.x;
        const dy = event.clientY - drag.y;
        if (!drag.active && Math.hypot(dx, dy) < 5) return;
        drag.active = true;
        drag.move(dx, dy);
    });
    function end(event) {
        if (!drag || drag.id !== event.pointerId) return;
        swallowClick = drag.active;
        if (drag.active && finish) finish();
        drag = null;
    }
    handle.addEventListener('pointerup', end);
    handle.addEventListener('pointercancel', end);
    handle.addEventListener('click', event => {
        if (swallowClick && event.detail) {
            event.stopImmediatePropagation();
            swallowClick = false;
        }
    }, true);
}

function attachIconDrag(button, card, id) {
    attachDrag(button, () => {
        if (!desktop.matches) return;
        const x = card.offsetLeft;
        const y = card.offsetTop;
        return (dx, dy) => {
            card.style.left = limit(x + dx, board.clientWidth - card.offsetWidth) + 'px';
            card.style.top = limit(y + dy, board.clientHeight - card.offsetHeight) + 'px';
        };
    }, () => {
        positions.set(String(id), {
            x: card.offsetLeft / Math.max(1, board.clientWidth - card.offsetWidth),
            y: card.offsetTop / Math.max(1, board.clientHeight - card.offsetHeight)
        });
        try { localStorage.setItem(positionKey, JSON.stringify(Object.fromEntries(positions))); }
        catch { statusLine.textContent = 'Браузер не смог сохранить раскладку.'; }
    });
}

function attachWindowDrag(bar, panel) {
    attachDrag(bar, event => {
        if (event.target.closest('button')) return;
        const rect = panel.getBoundingClientRect();
        return (dx, dy) => {
            panel.style.left = limit(rect.left + dx, innerWidth - panel.offsetWidth) + 'px';
            panel.style.top = limit(rect.top + dy, innerHeight - panel.offsetHeight) + 'px';
        };
    });
}

window.addEventListener('resize', () => {
    layoutIcons();
    for (const panel of windows.children) {
        if (!panel.style.left) continue;
        panel.style.left = limit(panel.offsetLeft, innerWidth - panel.offsetWidth) + 'px';
        panel.style.top = limit(panel.offsetTop, innerHeight - panel.offsetHeight) + 'px';
    }
});

const form = document.querySelector('form');
form.addEventListener('submit', event => {
    event.preventDefault();
    const title = form.elements.title.value.trim();
    const category = form.elements.category.value;
    const content = form.elements.content.value.trim();
    const errors = {
        title: title.length < 3 ? 'Введите минимум 3 символа.' : '',
        category: Object.hasOwn(icons, category) ? '' : 'Выберите категорию.',
        content: content.length < 20 ? 'Введите минимум 20 символов.' : ''
    };
    for (const [field, message] of Object.entries(errors)) {
        document.getElementById(field + '-error').textContent = message;
        form.elements[field].setAttribute('aria-invalid', String(Boolean(message)));
    }
    const invalid = Object.keys(errors).find(field => errors[field]);
    if (invalid) { form.elements[invalid].focus(); return; }

    const now = new Date();
    const date = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    const post = { id: Date.now(), title, category, content, date, author: 'Макар Смышляев' };
    try {
        localStorage.setItem(postsKey, JSON.stringify([post, ...userPosts]));
    } catch {
        statusLine.textContent = 'Браузер не смог сохранить запись. Текст остался в форме.';
        return;
    }
    userPosts.unshift(post);
    posts.unshift(post);
    form.reset();
    form.closest('details').open = false;
    categoryButtons[0].click();
    board.querySelector('button').focus();
    statusLine.textContent = 'Запись сохранена.';
});
renderPosts(sortPostsByDate(posts));
