/* Оптимизация JS: DocumentFragment, делегирование, debounce (300ms), throttle (rAF) */

function debounce(fn, delay = 300) {
  let timerId = null;
  return function (...args) {
    clearTimeout(timerId);
    timerId = setTimeout(() => {
      fn.apply(this, args);
    }, delay);
  };
}

function throttleRAF(fn) {
  let scheduled = false;
  let lastArgs = null;
  return function (...args) {
    lastArgs = args;
    if (scheduled) return;
    scheduled = true;
    requestAnimationFrame(() => {
      scheduled = false;
      fn.apply(this, lastArgs);
    });
  };
}

function createActionLink(label, action, id) {
  const link = document.createElement('a');
  link.href = '#';
  link.textContent = label;
  link.dataset.action = action;
  link.dataset.id = String(id);
  return link;
}

function createPostElement(post) {
  const card = document.createElement('article');
  card.className = 'post';
  card.dataset.id = String(post.id);

  const title = document.createElement('h3');
  title.textContent = post.title;

  const time = document.createElement('time');
  time.dateTime = post.date;
  time.textContent = post.date;

  const p = document.createElement('p');
  p.textContent = post.content;

  card.append(title, time, p);

  if (post.image) {
    const img = document.createElement('img');
    img.src = post.image;
    img.alt = post.title;
    img.loading = 'lazy';
    card.append(img);
  }

  const actions = document.createElement('div');
  actions.className = 'actions';
  actions.append(
    createActionLink('Читать', 'view', post.id),
    createActionLink('Изменить', 'edit', post.id),
    createActionLink('Удалить', 'delete', post.id)
  );

  card.append(actions);
  return card;
}

function renderPosts(posts) {
  const container = document.getElementById('posts');
  if (!container) return;

  const fragment = document.createDocumentFragment();
  posts.forEach((post) => {
    fragment.append(createPostElement(post));
  });
  container.replaceChildren(fragment);
}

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
        const card = link.closest('.post');
        if (card) card.remove();
      }
    }
  });
}

function setupSearch(posts) {
  const input = document.getElementById('search-input');
  if (!input) return;

  let searchExecutions = 0;

  const runFilter = (rawQuery) => {
    searchExecutions += 1;
    const q = rawQuery.trim().toLowerCase();
    const filtered = !q
      ? posts
      : posts.filter(
          (post) =>
            post.title.toLowerCase().includes(q) ||
            post.content.toLowerCase().includes(q)
        );
    renderPosts(filtered);
    window.__lab13Stats = Object.assign({}, window.__lab13Stats, {
      searchExecutions,
      lastQuery: q,
      renderedCount: filtered.length,
    });
  };

  const debouncedFilter = debounce((e) => runFilter(e.target.value), 300);
  input.addEventListener('input', debouncedFilter);
}

function setupScrollThrottle() {
  let rafFrames = 0;
  const onScroll = throttleRAF(() => {
    rafFrames += 1;
    window.__lab13Stats = Object.assign({}, window.__lab13Stats, {
      scrollY: window.scrollY,
      rafFrames,
    });
  });
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll, { passive: true });
}

document.addEventListener('DOMContentLoaded', () => {
  const posts = [
    { id: 1, title: 'Изучение Git', content: 'Описание того, как я начал изучать Git.', date: '2026-09-01' },
    { id: 2, title: 'Знакомство с HTML', content: 'Изучение HTML и его особенностей.', date: '2026-10-08' },
    { id: 3, title: 'Организация обучения', content: 'Планирование системного изучения программирования.', date: '2026-09-02' },
    { id: 4, title: 'Спорт и здоровье', content: 'Важность физической активности для учёбы.', date: '2026-09-10' },
    { id: 5, title: 'Мои хобби', content: 'Чем я занимаюсь в свободное время.', date: '2026-09-15' },
  ];

  renderPosts(posts);
  setupDelegation();
  setupSearch(posts);
  setupScrollThrottle();
});
