/**
 * js/main.js — клиентская логика (лаба 13, оптимизированная версия).
 *  1. Делегирование событий: ОДИН обработчик клика на #posts-container (и один на кнопку «наверх»).
 *  2. Debounce 300 мс для живого поиска: пока пользователь печатает, запросы не уходят.
 *  3. Throttle через requestAnimationFrame для scroll/resize.
 *  4. Рендер через DocumentFragment: одна вставка в DOM вместо перерисовки через innerHTML +=.
 *  5. Скрипт подключён с defer, картинки — loading="lazy".
 */
(function () {
  'use strict';

  /* ---------- утилиты ---------- */

  /** Выполняет func, только когда ввод «успокоился» на wait мс. */
  function debounce(func, wait) {
    let timer = 0;
    return function (...args) {
      clearTimeout(timer);
      timer = setTimeout(() => func.apply(this, args), wait);
    };
  }

  /** Не чаще одного вызова за кадр (requestAnimationFrame); последние аргументы не теряются. */
  function throttleRaf(func) {
    let scheduled = false;
    return function (...args) {
      if (scheduled) return;
      scheduled = true;
      requestAnimationFrame(() => {
        scheduled = false;
        func.apply(this, args);
      });
    };
  }

  /* ---------- DOM ---------- */

  const API = document.body.dataset.api;
  const container = document.getElementById('posts-container');
  const searchInput = document.getElementById('search-input');
  const pagination = document.querySelector('.pagination');
  const statusLine = document.getElementById('live-status');
  const toTop = document.querySelector('[data-action="to-top"]');
  if (!container) return;

  /** Карточка записи, собранная через DOM (textContent — данные не превращаются в HTML). */
  function createPostElement(post) {
    const article = document.createElement('article');
    article.className = 'post';

    const cover = document.createElement('img');
    cover.className = 'cover';
    cover.src = post.cover;
    cover.alt = '';
    cover.width = 72;
    cover.height = 72;
    cover.loading = 'lazy';

    const badge = document.createElement('span');
    badge.className = 'badge';
    badge.textContent = post.category;

    const title = document.createElement('h3');
    const titleLink = document.createElement('a');
    titleLink.href = post.view_url;
    titleLink.textContent = post.title;
    title.append(titleLink);

    const time = document.createElement('time');
    time.dateTime = post.date;
    time.textContent = `${post.date_label} · ${post.author}`;

    const text = document.createElement('p');
    text.className = 'excerpt';
    text.textContent = post.excerpt;
    text.dataset.full = post.content;

    const actions = document.createElement('div');
    actions.className = 'post-actions';
    actions.append(
      link('btn', post.view_url, 'Читать'),
      link('btn btn-light', post.edit_url, 'Изменить'),
      link('btn btn-danger', post.delete_url, 'Удалить'),
      actionButton('expand', 'Развернуть'),
      actionButton('copy-link', 'Копировать ссылку', post.view_url),
    );

    article.append(cover, badge, title, time, text, actions);
    return article;
  }

  function link(className, href, label) {
    const a = document.createElement('a');
    a.className = className;
    a.href = href;
    a.textContent = label;
    return a;
  }

  function actionButton(action, label, href) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-light';
    button.dataset.action = action;
    if (href) button.dataset.href = href;
    button.textContent = label;
    return button;
  }

  /** Все карточки собираются в памяти (DocumentFragment) и вставляются ОДНИМ вызовом. */
  function renderPosts(posts) {
    const fragment = document.createDocumentFragment();
    if (posts.length === 0) {
      const empty = document.createElement('p');
      empty.className = 'empty';
      empty.textContent = 'Записей не найдено.';
      fragment.append(empty);
    } else {
      for (const post of posts) fragment.append(createPostElement(post));
    }
    container.replaceChildren(fragment);
  }

  /* ---------- 1. Делегирование событий ---------- */

  container.addEventListener('click', (event) => {
    const target = event.target.closest('[data-action]');
    if (!target || !container.contains(target)) return;

    const card = target.closest('.post');
    switch (target.dataset.action) {
      case 'expand': {
        const text = card.querySelector('.excerpt');
        const expanded = target.dataset.expanded === '1';
        if (!text.dataset.short) text.dataset.short = text.textContent;
        text.textContent = expanded ? text.dataset.short : text.dataset.full;
        target.dataset.expanded = expanded ? '0' : '1';
        target.textContent = expanded ? 'Развернуть' : 'Свернуть';
        break;
      }
      case 'copy-link': {
        const absolute = new URL(target.dataset.href, location.href).href;
        navigator.clipboard?.writeText(absolute).then(() => {
          target.textContent = 'Ссылка скопирована';
          setTimeout(() => { target.textContent = 'Копировать ссылку'; }, 1500);
        });
        break;
      }
    }
  });

  if (toTop) {
    toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  }

  /* ---------- 2. Живой поиск с debounce ---------- */

  const originalNodes = [...container.children].map((node) => node.cloneNode(true));
  let controller = null;

  async function liveSearch() {
    const query = searchInput.value.trim();

    if (controller) controller.abort();            // отменяем устаревший запрос
    if (query === '') {                            // поле очищено — возвращаем серверную выдачу
      container.replaceChildren(...originalNodes.map((node) => node.cloneNode(true)));
      if (pagination) pagination.hidden = false;
      if (statusLine) statusLine.textContent = '';
      return;
    }

    controller = new AbortController();
    try {
      const response = await fetch(`${API}?q=${encodeURIComponent(query)}`, { signal: controller.signal });
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const data = await response.json();
      renderPosts(data.posts);
      if (pagination) pagination.hidden = true;
      if (statusLine) statusLine.textContent = `Найдено записей: ${data.total}`;
    } catch (error) {
      if (error.name !== 'AbortError' && statusLine) statusLine.textContent = 'Не удалось выполнить поиск.';
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', debounce(liveSearch, 300));
  }

  /* ---------- 3. Throttle для scroll/resize ---------- */

  const updateToTop = throttleRaf(() => {
    if (toTop) toTop.classList.toggle('visible', window.scrollY > 400);
  });
  window.addEventListener('scroll', updateToTop, { passive: true });
  window.addEventListener('resize', updateToTop);
  updateToTop();
})();
