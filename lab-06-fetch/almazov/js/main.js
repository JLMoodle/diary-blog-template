/* Лаба 6 — Fetch API. Базовые записи приходят из data/posts.json, свои — из localStorage. */
const STORAGE_KEY = 'almazov_diary_posts';
const categoryNames = { study: 'Учёба', hobby: 'Хобби', tech: 'Технологии', life: 'Жизнь' };

let currentCategory = '';
let allPosts = [];

/* ---------- данные ---------- */
function loadStoredPosts() {
  try {
    const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
    return Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    return [];
  }
}

function saveStoredPosts(list) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
}

/** Асинхронно грузит записи; при сбое бросает исключение — его ловит вызывающий код. */
async function fetchPosts() {
  const response = await fetch('data/posts.json');
  if (!response.ok) {
    throw new Error(`HTTP ${response.status}`);
  }
  return response.json();
}

function formatDate(iso) {
  return new Date(iso + 'T00:00:00').toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' });
}

function sortPostsByDate(list) {
  return [...list].sort((a, b) => b.date.localeCompare(a.date) || b.id - a.id);
}

function filterByCategory(list, category) {
  return category ? list.filter((post) => post.category === category) : list;
}

/* ---------- DOM ---------- */
function createPostElement(post) {
  const article = document.createElement('article');
  article.className = 'post';

  const badge = document.createElement('span');
  badge.className = 'badge';
  badge.textContent = categoryNames[post.category] || post.category;

  const title = document.createElement('h3');
  title.textContent = post.title;

  const time = document.createElement('time');
  time.dateTime = post.date;
  time.textContent = `${formatDate(post.date)} · ${post.author}`;

  const text = document.createElement('p');
  text.textContent = post.content;

  article.append(badge, title, time, text);
  return article;
}

function renderPosts(list) {
  const container = document.getElementById('posts');
  container.replaceChildren();

  if (list.length === 0) {
    const empty = document.createElement('p');
    empty.className = 'empty';
    empty.textContent = 'Записей нет.';
    container.append(empty);
    return;
  }
  container.append(...list.map(createPostElement));
}

function setStatus(text, isError = false) {
  const status = document.getElementById('status');
  status.textContent = text;
  status.classList.toggle('error-text', isError);
}

function refresh() {
  renderPosts(sortPostsByDate(filterByCategory(allPosts, currentCategory)));
}

/* ---------- валидация формы (из лабы 5) ---------- */
function validatePost(data) {
  const errors = {};
  if (data.title.trim().length < 3) errors.title = 'Заголовок: минимум 3 символа.';
  if (!data.category) errors.category = 'Выберите категорию.';
  if (data.content.trim().length < 20) errors.content = 'Текст: минимум 20 символов.';
  return errors;
}

function showErrors(form, errors) {
  for (const name of ['title', 'category', 'content']) {
    form.elements[name].classList.toggle('error', Boolean(errors[name]));
    form.querySelector(`[data-error-for="${name}"]`).textContent = errors[name] || '';
  }
}

/* ---------- запуск ---------- */
async function init() {
  document.getElementById('year').textContent = new Date().getFullYear();
  const storedPosts = loadStoredPosts();

  setStatus('Загрузка записей…');
  try {
    const remotePosts = await fetchPosts();
    allPosts = [...storedPosts, ...remotePosts];
    setStatus('');
    refresh();
  } catch (error) {
    setStatus('Ошибка загрузки записей. Проверьте, что сайт открыт через веб-сервер.', true);
    allPosts = [...storedPosts];
    refresh();
    return;
  }

  document.querySelectorAll('[data-category]').forEach((link) => {
    link.addEventListener('click', (event) => {
      event.preventDefault();
      currentCategory = link.dataset.category;
      document.querySelectorAll('[data-category]').forEach((a) => a.classList.toggle('active', a === link));
      refresh();
    });
  });

  const form = document.getElementById('post-form');
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const data = {
      title: form.elements.title.value,
      category: form.elements.category.value,
      content: form.elements.content.value,
    };
    const errors = validatePost(data);
    showErrors(form, errors);
    if (Object.keys(errors).length > 0) return;

    storedPosts.unshift({
      id: Date.now(),
      title: data.title.trim(),
      content: data.content.trim(),
      category: data.category,
      date: new Date().toISOString().slice(0, 10),
      author: 'Рудольф',
    });
    saveStoredPosts(storedPosts);
    allPosts = [...storedPosts, ...allPosts.filter((p) => !storedPosts.includes(p))];
    form.reset();
    refresh();
  });
}

init();
