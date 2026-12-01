
/* ============================================================
   Лабораторная работа №6 — Fetch API
   Загрузка записей из data/posts.json
   ============================================================ */

const postsContainer = document.getElementById('posts');
const categoryNav = document.getElementById('categories');

let allPosts = [];
let currentCategory = 'all';

/* ---------- 1. Сообщение о загрузке ---------- */
function showLoading() {
  const message = document.createElement('p');
  message.textContent = 'Загрузка записей…';
  postsContainer.replaceChildren(message);
}

function showError(msg) {
  const message = document.createElement('p');
  message.textContent = 'Ошибка загрузки: ' + msg;
  postsContainer.replaceChildren(message);
}

/* ---------- 3. Загрузка данных через Fetch API ---------- */
async function loadPosts() {
  showLoading();

  try {
    const response = await fetch('data/posts.json');

    if (!response.ok) {
      throw new Error('HTTP ' + response.status);
    }

    const posts = await response.json();

    allPosts = posts;
    renderPosts(sortPostsByDate(filterPosts(allPosts)));

  } catch (error) {
    showError(error.message);
  }
}

/* ---------- 4. Создание карточки записи ---------- */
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

  if (post.author) {
    const author = document.createElement('small');
    author.textContent = 'Автор: ' + post.author;
    article.append(author);
  }

  return article;
}

/* ---------- 5. Вывод записей на страницу ---------- */
function renderPosts(posts) {
  postsContainer.replaceChildren();

  if (posts.length === 0) {
    const empty = document.createElement('p');
    empty.textContent = 'Записей пока нет.';
    postsContainer.append(empty);
    return;
  }

  posts.forEach((post) => {
    postsContainer.append(renderPost(post));
  });
}

/* ---------- 6. Сортировка по дате ---------- */
function sortPostsByDate(list) {
  return [...list].sort((a, b) => (a.date < b.date ? 1 : -1));
}

/* ---------- 7. Фильтр по категории ---------- */
function filterPosts(list) {
  if (currentCategory === 'all') {
    return list;
  }

  return list.filter((post) => post.category === currentCategory);
}

/* ---------- 8. Обработка нажатия на категорию ---------- */
if (categoryNav) {
  categoryNav.addEventListener('click', (event) => {
    const link = event.target.closest('[data-category]');

    if (!link) return;

    currentCategory = link.dataset.category;

    categoryNav.querySelectorAll('a').forEach((item) => {
      item.classList.remove('active');
    });

    link.classList.add('active');

    renderPosts(sortPostsByDate(filterPosts(allPosts)));
  });
}

/* ---------- 9. Текущий год в подвале ---------- */
const yearEl = document.getElementById('year');

if (yearEl) {
  yearEl.textContent = String(new Date().getFullYear());
}

/* ---------- 10. Запуск загрузки ---------- */
loadPosts();
