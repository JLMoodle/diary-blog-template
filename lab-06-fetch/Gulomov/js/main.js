/* ============================================================
   lab-06-fetch/js/main.js — Лаба 6: fetch() + JSON
   Данные грузятся из data/posts.json; работает фильтр по категориям
   ============================================================ */

const postsContainer = document.getElementById('posts');
const categoryNav = document.getElementById('categories');

let allPosts = [];
let currentCategory = 'all';

/* ---------- 1. Состояния: загрузка / ошибка ---------- */
function showLoading() {
  postsContainer.replaceChildren();
  const p = document.createElement('p');
  p.textContent = 'Загрузка записей…';
  postsContainer.append(p);
}

function showError(msg) {
  postsContainer.replaceChildren();
  const p = document.createElement('p');
  p.textContent = 'Ошибка загрузки: ' + msg;
  postsContainer.append(p);
}

/* ---------- 2. fetch() + async/await ---------- */
async function loadPosts() {
  const res = await fetch('data/posts.json');
  if (!res.ok) throw new Error('HTTP ' + res.status);
  return await res.json();
}

/* ---------- 3. Рендер карточки (textContent, не innerHTML) ---------- */
function renderPost(post) {
  const article = document.createElement('article');
  article.className = 'post';

  const h3 = document.createElement('h3');
  h3.textContent = post.title;
  article.append(h3);

  const time = document.createElement('time');
  time.dateTime = post.date;
  time.textContent = post.date + ' · ' + (post.category || 'без категории');
  article.append(time);

  const p = document.createElement('p');
  p.textContent = post.content;
  article.append(p);

  return article;
}

/* ---------- 4. Список на страницу ---------- */
function renderPosts(posts) {
  postsContainer.replaceChildren();
  if (posts.length === 0) {
    const empty = document.createElement('p');
    empty.textContent = 'Записей пока нет.';
    postsContainer.append(empty);
    return;
  }
  posts.forEach((post) => postsContainer.append(renderPost(post)));
}

/* ---------- 5. Сортировка копии по дате (новая сверху) ---------- */
function sortPostsByDate(list) {
  return [...list].sort((a, b) => (a.date < b.date ? 1 : -1));
}

/* ---------- 6. Фильтр по категории (лаба 4) ---------- */
function filterPosts(list) {
  if (currentCategory === 'all') return list;
  return list.filter((post) => post.category === currentCategory);
}

/* ---------- 7. Категории в сайдбаре: делегирование клика ---------- */
if (categoryNav) {
  categoryNav.addEventListener('click', (event) => {
    const link = event.target.closest('[data-category]');
    if (!link) return;

    currentCategory = link.dataset.category;
    categoryNav.querySelectorAll('a').forEach((item) => item.classList.remove('active'));
    link.classList.add('active');

    renderPosts(sortPostsByDate(filterPosts(allPosts)));
  });
}

/* ---------- 8. Год в подвале ---------- */
const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = String(new Date().getFullYear());

/* ---------- 9. Старт ---------- */
async function start() {
  showLoading();
  try {
    allPosts = await loadPosts();
    renderPosts(sortPostsByDate(allPosts));
  } catch (err) {
    showError(err.message);
  }
}

start();