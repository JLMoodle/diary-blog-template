/* ============================================================
   js/main.js — лаба 13: оптимизация JavaScript (автор: Алиев Махмуд)
   1) делегирование событий: один обработчик на #posts-container;
   2) debounce для живого поиска (300 мс) + отмена устаревших запросов;
   3) throttle через requestAnimationFrame для scroll;
   4) рендер через DocumentFragment и один replaceChildren.
   Подключается с defer, поэтому DOM к запуску уже разобран.
   ============================================================ */

const SEARCH_DELAY_MS = 300;
const MIN_QUERY_LENGTH = 3; // FULLTEXT в InnoDB не ищет слова короче 3 символов

/* ---------- Вспомогательные функции ---------- */

// Debounce: функция выполнится, только когда ввод «успокоился» на wait мс
function debounce(func, wait) {
  let timer = null;
  return function debounced(...args) {
    clearTimeout(timer);
    timer = setTimeout(() => func.apply(this, args), wait);
  };
}

// Throttle: не чаще одного раза на кадр анимации (последний вызов не теряется)
function throttleRaf(func) {
  let scheduled = false;
  return function throttled(...args) {
    if (scheduled) return;
    scheduled = true;
    requestAnimationFrame(() => {
      scheduled = false;
      func.apply(this, args);
    });
  };
}

/* ---------- Карточка записи (DOM, без innerHTML) ---------- */

function createPostElement(post) {
  const article = document.createElement('article');
  article.className = 'post';
  article.dataset.id = String(post.id);

  const title = document.createElement('h3');
  const titleLink = document.createElement('a');
  titleLink.href = `posts/view.php?id=${post.id}`;
  titleLink.textContent = post.title;
  title.append(titleLink);

  const time = document.createElement('time');
  time.dateTime = post.created_at;
  time.textContent = post.created_at;

  const excerpt = document.createElement('p');
  excerpt.className = 'excerpt';
  excerpt.textContent = post.excerpt;

  const full = document.createElement('p');
  full.className = 'full';
  full.hidden = true;
  full.textContent = post.content;

  const category = document.createElement('span');
  category.className = 'category';
  category.textContent = `${post.category_name} · ${post.author_name}`;

  const actions = document.createElement('p');
  actions.className = 'actions';

  const toggle = document.createElement('button');
  toggle.type = 'button';
  toggle.className = 'btn-small';
  toggle.dataset.action = 'toggle';
  toggle.dataset.id = String(post.id);
  toggle.setAttribute('aria-expanded', 'false');
  toggle.textContent = 'Показать полностью';

  actions.append(toggle);

  // Кнопки изменения и удаления — только если сервер разрешил (автор или администратор)
  if (post.can_modify) {
    const edit = document.createElement('a');
    edit.href = `posts/edit.php?id=${post.id}`;
    edit.textContent = 'Изменить';

    const remove = document.createElement('a');
    remove.href = `posts/delete.php?id=${post.id}`;
    remove.dataset.action = 'delete';
    remove.dataset.id = String(post.id);
    remove.textContent = 'Удалить';

    actions.append(edit, remove);
  }
  article.append(title, time, excerpt, full, category, actions);
  return article;
}

// Все карточки собираются в памяти (fragment) и вставляются за ОДНО касание DOM
function renderPosts(container, posts) {
  const fragment = document.createDocumentFragment();

  if (posts.length === 0) {
    const empty = document.createElement('p');
    empty.className = 'empty';
    empty.textContent = 'Записей не найдено.';
    fragment.append(empty);
  } else {
    for (const post of posts) {
      fragment.append(createPostElement(post));
    }
  }

  container.replaceChildren(fragment);
}

/* ---------- Запуск ---------- */

const container = document.getElementById('posts-container');

if (container !== null) {
  /* 1. Делегирование: один обработчик на контейнер вместо трёх на каждую карточку.
        Работает и для карточек, которые появятся позже (результаты поиска). */
  container.addEventListener('click', (event) => {
    const target = event.target.closest('[data-action]');
    if (target === null || !container.contains(target)) return;

    const article = target.closest('article');

    if (target.dataset.action === 'toggle' && article !== null) {
      const full = article.querySelector('.full');
      const excerpt = article.querySelector('.excerpt');
      const open = full.hidden; // сейчас скрыт -> раскрываем
      full.hidden = !open;
      excerpt.hidden = open;
      target.setAttribute('aria-expanded', String(open));
      target.textContent = open ? 'Свернуть' : 'Показать полностью';
    } else if (target.dataset.action === 'delete') {
      if (!window.confirm('Удалить эту запись? Действие нельзя отменить.')) {
        event.preventDefault(); // остаёмся на странице
      }
    }
  });

  /* 2. Живой поиск: debounce + отмена предыдущего запроса */
  const searchInput = document.getElementById('search-input');
  const status = document.getElementById('search-status');
  const pagination = document.getElementById('pagination');
  const initialNodes = [...container.childNodes]; // серверная разметка — для сброса поиска
  let currentRequest = null;

  function showStatus(text) {
    status.hidden = text === '';
    status.textContent = text;
  }

  function restoreInitial() {
    container.replaceChildren(...initialNodes);
    if (pagination !== null) pagination.hidden = false;
    showStatus('');
  }

  async function liveSearch(query) {
    if (currentRequest !== null) currentRequest.abort(); // устаревший запрос не нужен
    currentRequest = new AbortController();
    const { signal } = currentRequest;

    try {
      const params = new URLSearchParams({ q: query });
      const response = await fetch(`api/posts.php?${params}`, { signal });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error ?? `HTTP ${response.status}`);

      renderPosts(container, data.posts);
      if (pagination !== null) pagination.hidden = true;
      showStatus(`Найдено записей: ${data.total}` + (data.pages > 1 ? ` (показаны первые ${data.posts.length})` : ''));
    } catch (error) {
      if (error.name === 'AbortError') return; // это не ошибка: пришёл более новый ввод
      showStatus('Не удалось выполнить поиск. Попробуйте ещё раз.');
    }
  }

  const onSearchInput = debounce(() => {
    const query = searchInput.value.trim();

    if (query === '') {
      if (currentRequest !== null) currentRequest.abort();
      restoreInitial();
    } else if (query.length < MIN_QUERY_LENGTH) {
      showStatus(`Для поиска нужно минимум ${MIN_QUERY_LENGTH} символа.`);
    } else {
      liveSearch(query);
    }
  }, SEARCH_DELAY_MS);

  if (searchInput !== null && status !== null) {
    searchInput.addEventListener('input', onSearchInput);
  }
}

/* 3. Кнопка «Наверх»: scroll не чаще одного раза за кадр */
const toTop = document.getElementById('to-top');

if (toTop !== null) {
  const updateToTop = throttleRaf(() => {
    toTop.hidden = window.scrollY < 400;
  });
  window.addEventListener('scroll', updateToTop, { passive: true });
  toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  updateToTop();
}
