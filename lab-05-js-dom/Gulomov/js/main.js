/* ============================================================
   main.js — скелет лабы 5. DOM, форма, события, localStorage.
   Скелет конкретного index.html уже в папке lab-05-js-dom.
   ============================================================ */

/* ---------- 1. Данные (копия результата лабы 4) ---------- */
const posts = [
  {
    id: 1,
    title: 'Как я учу JavaScript',
    content: 'Начал с переменных и функций, пока всё понятно.',
    category: 'study',
    date: '2026-12-01',
    author: 'Амирбек Гуломов'
  },
  {
    id: 2,
    title: 'Мой рабочий стол',
    content: 'Навёл порядок на столе, стало удобнее работать.',
    category: 'life',
    date: '2026-11-15',
    author: 'Амирбек Гуломов'
  },
  {
    id: 3,
    title: 'Первая вёрстка на CSS',
    content: 'Сделал страницу блога со своими стилями.',
    category: 'tech',
    date: '2026-11-25',
    author: 'Амирбек Гуломов'
  },
  {
    id: 4,
    title: 'Чем занимаюсь в свободное время',
    content: 'Люблю изучать что-то новое после учёбы.',
    category: 'hobby',
    date: '2026-10-20',
    author: 'Амирбек Гуломов'
  },
  {
    id: 5,
    title: 'Git на практике',
    content: 'Научился делать commit, pull и push в общий репозиторий.',
    category: 'study',
    date: '2026-12-05',
    author: 'Амирбек Гуломов'
  }
];

const categories = ['study', 'hobby', 'tech', 'life'];

/* ---------- 2. localStorage ---------- */
const STORAGE_KEY = 'diary-blog-user-posts';

function loadUserPosts() {
  const raw = localStorage.getItem(STORAGE_KEY);
  return raw ? JSON.parse(raw) : [];
}

function saveUserPosts(list) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
}
/* ---------- 3. DOM-построение карточки (БЕЗ innerHTML) ---------- */
function createPostElement(post) {
  const card = document.createElement('article');
  card.className = 'post';

  const h3 = document.createElement('h3');
  h3.textContent = post.title;
  card.append(h3);

  const timeEl = document.createElement('time');
  timeEl.dateTime = post.date;
  timeEl.textContent = post.date;
  card.append(timeEl);

  const p = document.createElement('p');
  p.textContent = post.content;
  card.append(p);

  return card;
}

/* ---------- 4. Рендер ---------- */
function renderPosts(list) {
  const container = document.getElementById('posts');
  container.innerHTML = '';            // очистка старых карточек
  if (list.length === 0) {
    const empty = document.createElement('p');
    empty.textContent = 'Записей нет. Добавьте первую';
    container.append(empty);
    return;
  }
  list.forEach(post => container.append(createPostElement(post)));
}

/* ---------- 5. Валидация формы ---------- */
function validatePost(data) {
  const errors = {};
  if (data.title.trim().length < 3) errors.title = 'Заголовок — минимум 3 символа';
  if (!data.category) errors.category = 'Выберите категорию';
  if (data.content.trim().length < 20) errors.content = 'Текст — минимум 20 символов';
  return errors;
}

function showErrors(errors) {
  for (const key in errors) {
    const field = document.getElementById(key);
    field.classList.add('error');
    const msg = document.createElement('p');
    msg.className = 'error';
    msg.textContent = errors[key];
    field.after(msg);
  }
}

function clearErrors() {
  document.querySelectorAll('p.error').forEach(el => el.remove());
  document.querySelectorAll('.error').forEach(el => el.classList.remove('error'));
}

/* ---------- 6. Инициализация ---------- */
const form = document.getElementById('add-post');
const categorySelect = document.getElementById('category');

categories.forEach(cat => {
  const opt = document.createElement('option');
  opt.value = cat;
  opt.textContent = cat;
  categorySelect.append(opt);
});

const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = String(new Date().getFullYear());

posts.unshift(...loadUserPosts());
renderPosts(posts);

form.addEventListener('submit', (event) => {
  event.preventDefault();
  clearErrors();

  const data = {
    title: document.getElementById('title').value,
    category: document.getElementById('category').value,
    content: document.getElementById('content').value
  };

  const errors = validatePost(data);
  if (Object.keys(errors).length > 0) {
    showErrors(errors);
    return;
  }

  const newPost = {
    id: Date.now(),
    title: data.title.trim(),
    category: data.category,
    content: data.content.trim(),
    date: new Date().toISOString().slice(0, 10)
  };

  posts.unshift(newPost);
  saveUserPosts([newPost, ...loadUserPosts()]);
  renderPosts(posts);
  form.reset();
});