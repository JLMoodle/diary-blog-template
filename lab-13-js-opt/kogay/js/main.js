/* ============================================================
   main.js — лабораторная работа №13 (оптимизация)
   ============================================================ */

/* ---------- 1. Debounce ---------- */
function debounce(fn, delay = 300) {
  let timer = null;
  return function (...args) {
    clearTimeout(timer);
    timer = setTimeout(() => fn.apply(this, args), delay);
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

/* ---------- 3. Рендер через DocumentFragment ---------- */
function renderPosts(posts) {
  const container = document.getElementById('posts');
  const fragment = document.createDocumentFragment();

  posts.forEach(post => {
    const card = document.createElement('article');
    card.className = 'post';

    const h3 = document.createElement('h3');
    h3.textContent = post.title;
    card.append(h3);

    const img = document.createElement('img');
    img.src = 'assets/photo-icon.svg';
    img.alt = 'Изображение записи';
    img.loading = 'lazy';
    card.append(img);

    const time = document.createElement('time');
    time.dateTime = post.date;
    time.textContent = post.date;
    card.append(time);

    const p = document.createElement('p');
    p.textContent = post.content;
    card.append(p);

    // Кнопки действий (для делегирования)
    const actions = document.createElement('div');
    actions.className = 'actions';

    const viewBtn = document.createElement('a');
    viewBtn.href = '#';
    viewBtn.textContent = 'Читать';
    viewBtn.dataset.action = 'view';
    viewBtn.dataset.id = post.id;
    actions.append(viewBtn);

    const editBtn = document.createElement('a');
    editBtn.href = '#';
    editBtn.textContent = 'Изменить';
    editBtn.dataset.action = 'edit';
    editBtn.dataset.id = post.id;
    actions.append(editBtn);

    const delBtn = document.createElement('a');
    delBtn.href = '#';
    delBtn.textContent = 'Удалить';
    delBtn.dataset.action = 'delete';
    delBtn.dataset.id = post.id;
    actions.append(delBtn);

    card.append(actions);
    fragment.append(card);
  });

  // Один раз вставляем всё в DOM
  container.replaceChildren(fragment);
}

/* ---------- 4. Делегирование событий ---------- */
function setupDelegation() {
  const container = document.getElementById('posts');
  if (!container) return;

  container.addEventListener('click', (e) => {
    const link = e.target.closest('[data-action]');
    if (!link) return;

    e.preventDefault();
    const action = link.dataset.action;
    const id = link.dataset.id;

    if (action === 'view') {
      alert('Просмотр записи ID: ' + id);
    } else if (action === 'edit') {
      alert('Редактирование записи ID: ' + id);
    } else if (action === 'delete') {
      if (confirm('Удалить запись ID ' + id + '?')) {
        alert('Удалено (имитация)');
      }
    }
  });
}

/* ---------- 5. Живой поиск с debounce ---------- */
function setupSearch(posts) {
  const input = document.getElementById('search-input');
  if (!input) return;

  const handler = debounce((e) => {
    const q = e.target.value.trim().toLowerCase();
    const filtered = posts.filter(post =>
      post.title.toLowerCase().includes(q) ||
      post.content.toLowerCase().includes(q)
    );
    renderPosts(filtered);
  }, 300);

  input.addEventListener('input', handler);
}

/* ---------- 6. Троттлинг для scroll ---------- */
function setupScrollThrottle() {
  const handler = throttleRAF(() => {
    console.log('throttled:', window.scrollY);
  });

  window.addEventListener('scroll', handler);
  window.addEventListener('resize', handler);
}

/* ---------- 7. Инициализация ---------- */
document.addEventListener('DOMContentLoaded', () => {
  // Демо-данные (для лабы 13 не нужна БД)
  const posts = [
    { id: 1, title: 'Изучение Git', content: 'Описание того, как я начал изучать Git.', date: '2026-09-01' },
    { id: 2, title: 'Знакомство с HTML', content: 'Изучение HTML и его особенностей.', date: '2026-10-08' },
    { id: 3, title: 'Организация обучения', content: 'Планирование системного изучения программирования.', date: '2026-09-02' },
    { id: 4, title: 'Спорт и здоровье', content: 'Важность физической активности для учебы.', date: '2026-09-10' },
    { id: 5, title: 'Мои хобби', content: 'Чем я занимаюсь в свободное время.', date: '2026-09-15' },
  ];

  renderPosts(posts);
  setupDelegation();
  setupSearch(posts);
  setupScrollThrottle();
});