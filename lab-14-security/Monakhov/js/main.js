/* ============================================================
   js/main.js — оптимизация интерфейса (лаба 13, Валентин Монахов).
   1) делегирование: ОДИН обработчик клика на #posts;
   2) debounce 300 мс для живого поиска;
   3) throttle прокрутки через requestAnimationFrame;
   4) рендер списка через DocumentFragment + один replaceChildren.
   Для замеров «до/после» есть переключатели в адресе страницы:
     ?naive        — обработчик на каждой кнопке (без делегирования)
     ?nodebounce   — поиск на каждое нажатие клавиши
     ?nothrottle   — расчёты прокрутки на каждое событие scroll
   ============================================================ */
'use strict';

const params = new URLSearchParams(location.search);
const MODE = {
  delegation: !params.has('naive'),
  debounce: !params.has('nodebounce'),
  throttle: !params.has('nothrottle'),
};
const DEBOUNCE_MS = 300;

/* ---------- Счётчики для замеров ---------- */
const metrics = {
  listeners: 0,     // сколько раз вызвали addEventListener
  inputEvents: 0,   // события input в поле поиска
  searchCalls: 0,   // реальные запуски поиска
  requests: 0,      // запросы к api/posts.php
  scrollEvents: 0,  // события scroll
  scrollFrames: 0,  // реальные пересчёты (раз на кадр)
  clicks: 0,        // обработанные клики по кнопкам
};
window.diaryMetrics = metrics;

function listen(target, type, handler, options) {
  target.addEventListener(type, handler, options);
  metrics.listeners++;
}

const posts = document.getElementById('posts');
const searchInput = document.getElementById('search');
const searchForm = document.getElementById('search-form');
const liveStatus = document.getElementById('live-status');
const pagination = [document.getElementById('pagination'), document.getElementById('page-info')];
const metricsBox = document.getElementById('metrics');

function showMetrics() {
  if (!metricsBox) return;
  const nodes = posts ? posts.querySelectorAll('*').length : 0;
  metricsBox.textContent =
    `Замеры JS: слушателей ${metrics.listeners}, DOM-узлов в #posts ${nodes}, ` +
    `input ${metrics.inputEvents}, поисков ${metrics.searchCalls}, запросов ${metrics.requests}, ` +
    `scroll ${metrics.scrollEvents} → пересчётов ${metrics.scrollFrames}`;
}

/* ---------- Закладки («лайки») в localStorage ---------- */
const LIKES_KEY = 'diary_lab13_likes';
function loadLikes() {
  try { return new Set(JSON.parse(localStorage.getItem(LIKES_KEY)) || []); }
  catch (err) { return new Set(); }
}
const likes = loadLikes();
function paintLike(button) {
  const on = likes.has(button.dataset.id);
  button.setAttribute('aria-pressed', String(on));
  button.firstChild.textContent = on ? '♥ ' : '♡ ';
  button.querySelector('.like-label').textContent = on ? 'В закладках' : 'В закладки';
}

/* ---------- 1. Действия по data-action ---------- */
function handleAction(trigger) {
  metrics.clicks++;
  const id = trigger.dataset.id;
  const card = trigger.closest('article.post');

  if (trigger.dataset.action === 'like') {
    likes.has(id) ? likes.delete(id) : likes.add(id);
    localStorage.setItem(LIKES_KEY, JSON.stringify([...likes]));
    paintLike(trigger);
  } else if (trigger.dataset.action === 'toggle') {
    const collapsed = card.classList.toggle('collapsed');
    trigger.textContent = collapsed ? 'Развернуть' : 'Свернуть';
    trigger.setAttribute('aria-expanded', String(!collapsed));
  }
  console.log(`[click] действие «${trigger.dataset.action}» над записью ${id}`);
  showMetrics();
}

/* Делегирование: один слушатель на контейнер. closest() находит кнопку,
   даже если карточку добавили уже после навешивания обработчика. */
function onPostsClick(event) {
  const trigger = event.target.closest('[data-action]');
  if (!trigger || !posts.contains(trigger)) return;
  handleAction(trigger);
}

/* «Как было»: обработчик на каждую кнопку (только для замера, ?naive) */
function bindNaive(root) {
  root.querySelectorAll('[data-action]').forEach((button) => {
    listen(button, 'click', () => handleAction(button));
  });
}

/* ---------- 2. Debounce ---------- */
function debounce(fn, delay = DEBOUNCE_MS) {
  let timerId;
  return (...args) => {
    clearTimeout(timerId);
    timerId = setTimeout(() => fn(...args), delay);
  };
}

/* ---------- 4. Рендер через DocumentFragment ---------- */
function el(tag, className, text) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text !== undefined) node.textContent = text;   // только textContent: XSS невозможен
  return node;
}

function createPostElement(post) {
  const card = el('article', 'post');
  card.dataset.id = post.id;

  const cover = el('img', 'cover');
  Object.assign(cover, { src: `/img/cover-${post.category}.svg`, alt: '', width: 120, height: 80, loading: 'lazy' });

  const title = el('h3');
  const link = el('a', '', post.title);
  link.href = `posts/view.php?id=${post.id}`;
  title.append(link);

  const time = el('time', '', post.date_label);
  time.dateTime = post.date;

  const actions = el('p', 'actions');
  const read = el('a', '', 'Читать');
  read.href = `posts/view.php?id=${post.id}`;
  const edit = el('a', '', 'Изменить');
  edit.href = `posts/edit.php?id=${post.id}`;
  const del = el('a', 'danger', 'Удалить');
  del.href = `posts/delete.php?id=${post.id}`;

  const like = el('button', 'btn-like');
  like.type = 'button';
  like.dataset.action = 'like';
  like.dataset.id = post.id;
  like.append(document.createTextNode('♡ '), el('span', 'like-label', 'В закладки'));
  paintLike(like);

  const toggle = el('button', 'btn-toggle', 'Свернуть');
  toggle.type = 'button';
  toggle.dataset.action = 'toggle';
  toggle.dataset.id = post.id;
  toggle.setAttribute('aria-expanded', 'true');

  actions.append(read, el('span', 'comments-count', `Комментариев: ${post.comments_count}`), like, toggle);
  if (post.can_edit) actions.append(edit, del);   // права решает сервер (api/posts.php)

  card.append(cover, title, time, el('span', 'tag', post.category_name));
  if (post.author_name) card.append(el('span', 'author', `Автор: ${post.author_name}`));
  card.append(el('p', 'content', post.content), actions);
  return card;
}

function renderPosts(list) {
  const fragment = document.createDocumentFragment();
  if (list.length === 0) {
    fragment.append(el('p', 'empty', 'Записей не найдено.'));
  } else {
    list.forEach((post) => fragment.append(createPostElement(post)));
  }
  if (!MODE.delegation) bindNaive(fragment);
  posts.replaceChildren(fragment);          // одно касание живого DOM
}

/* ---------- Живой поиск ---------- */
const initialNodes = posts ? [...posts.children] : [];   // серверная разметка для сброса поиска
let controller = null;

function setPaginationHidden(hidden) {
  pagination.forEach((node) => { if (node) node.hidden = hidden; });
}

async function runSearch() {
  const q = searchInput.value.trim();
  metrics.searchCalls++;
  console.log(`[search] запуск поиска №${metrics.searchCalls}: «${q}»`);

  if (controller) controller.abort();       // старый запрос больше не нужен
  if (q === '') {
    posts.replaceChildren(...initialNodes);
    setPaginationHidden(false);
    liveStatus.hidden = true;
    showMetrics();
    return;
  }

  controller = new AbortController();
  const url = new URL('/api/posts.php', location.origin);
  url.searchParams.set('q', q);
  const category = searchForm.elements.category ? searchForm.elements.category.value : '';
  if (category) url.searchParams.set('category', category);

  metrics.requests++;
  try {
    const response = await fetch(url, { signal: controller.signal });
    if (!response.ok) throw new Error('HTTP ' + response.status);
    const data = await response.json();
    renderPosts(data.posts);
    setPaginationHidden(true);
    liveStatus.hidden = false;
    liveStatus.textContent = `Найдено записей: ${data.total}` +
      (data.total > data.posts.length ? ` (показаны первые ${data.posts.length})` : '');
  } catch (err) {
    if (err.name !== 'AbortError') {
      liveStatus.hidden = false;
      liveStatus.textContent = 'Не удалось выполнить поиск. Нажмите «Поиск» или повторите позже.';
    }
  }
  showMetrics();
}

if (searchInput) {
  const handler = MODE.debounce ? debounce(runSearch, DEBOUNCE_MS) : runSearch;
  listen(searchInput, 'input', () => {
    metrics.inputEvents++;
    console.log(`[input] событие №${metrics.inputEvents}: «${searchInput.value}»`);
    handler();
  });
}

/* ---------- 3. Throttle прокрутки через requestAnimationFrame ---------- */
const progress = document.getElementById('progress');
const toTop = document.getElementById('to-top');

function updateScrollUi() {
  metrics.scrollFrames++;
  const max = document.documentElement.scrollHeight - window.innerHeight;
  const ratio = max > 0 ? window.scrollY / max : 0;
  progress.style.width = `${Math.round(ratio * 100)}%`;
  toTop.hidden = window.scrollY < 400;
}

let frameQueued = false;
function onScroll() {
  metrics.scrollEvents++;
  if (!MODE.throttle) { updateScrollUi(); showMetrics(); return; }
  if (frameQueued) return;                  // кадр уже запланирован — пропускаем событие
  frameQueued = true;
  requestAnimationFrame(() => {
    frameQueued = false;
    updateScrollUi();
    showMetrics();
  });
}
listen(window, 'scroll', onScroll, { passive: true });
listen(window, 'resize', onScroll, { passive: true });
listen(toTop, 'click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

/* ---------- Старт ---------- */
if (posts) {
  if (MODE.delegation) listen(posts, 'click', onPostsClick);   // ОДИН слушатель на все карточки
  else bindNaive(posts);
  posts.querySelectorAll('.btn-like').forEach(paintLike);
}
showMetrics();
console.log(`[init] режим: делегирование=${MODE.delegation}, debounce=${MODE.debounce}, throttle=${MODE.throttle}; слушателей: ${metrics.listeners}`);
