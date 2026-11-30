
/* =====================================================
   Лабораторная работа №5
   JavaScript: DOM, формы, события, localStorage
   ===================================================== */

/* ---------- 1. Начальные записи ---------- */

const posts = [
  {
    id: 1,
    title: 'Моя учёба',
    category: 'study',
    date: '2026-11-25',
    content: 'Сегодня я изучала новые темы по информационным технологиям.'
  },
  {
    id: 2,
    title: 'Современные технологии',
    category: 'tech',
    date: '2026-11-26',
    content: 'Технологии помогают людям получать знания и обмениваться информацией.'
  },
  {
    id: 3,
    title: 'Мои увлечения',
    category: 'hobby',
    date: '2026-11-27',
    content: 'В свободное время интересно узнавать что-то новое.'
  },
  {
    id: 4,
    title: 'Новый день',
    category: 'life',
    date: '2026-11-28',
    content: 'Каждый день приносит новые возможности и впечатления.'
  },
  {
    id: 5,
    title: 'Изучение JavaScript',
    category: 'tech',
    date: '2026-11-29',
    content: 'JavaScript используется для создания интерактивных сайтов.'
  }
];

const categories = ['study', 'hobby', 'tech', 'life'];

/* ---------- 2. Работа с localStorage ---------- */

const STORAGE_KEY = 'diary-blog-user-posts';

function loadUserPosts() {
  const saved = localStorage.getItem(STORAGE_KEY);

  if (!saved) {
    return [];
  }

  try {
    const data = JSON.parse(saved);
    return Array.isArray(data) ? data : [];
  } catch (error) {
    console.error('Ошибка загрузки записей:', error);
    return [];
  }
}

function saveUserPosts(list) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
}

/* ---------- 3. Создание карточки через DOM ---------- */

function createPostElement(post) {
  const card = document.createElement('article');
  card.className = 'post';

  const h3 = document.createElement('h3');
  h3.textContent = post.title;
  card.append(h3);

  const category = document.createElement('span');
  category.textContent = 'Категория: ' + post.category;
  card.append(category);

  const timeEl = document.createElement('time');
  timeEl.dateTime = post.date;
  timeEl.textContent = post.date;
  card.append(timeEl);

  const p = document.createElement('p');
  p.textContent = post.content;
  card.append(p);

  return card;
}

/* ---------- 4. Отображение записей ---------- */

function renderPosts(list) {
  const container = document.getElementById('posts');

  container.replaceChildren();

  if (list.length === 0) {
    const empty = document.createElement('p');
    empty.textContent = 'Записей нет. Добавьте первую.';
    container.append(empty);
    return;
  }

  list.forEach(post => {
    container.append(createPostElement(post));
  });
}

/* ---------- 5. Проверка введённых данных ---------- */

function validatePost(data) {
  const errors = {};

  if (data.title.trim().length < 3) {
    errors.title = 'Заголовок — минимум 3 символа';
  }

  if (!data.category) {
    errors.category = 'Выберите категорию';
  }

  if (data.content.trim().length < 20) {
    errors.content = 'Текст — минимум 20 символов';
  }

  return errors;
}

/* ---------- 6. Отображение ошибок ---------- */

function showErrors(errors) {
  clearErrors();

  for (const field in errors) {
    const input = document.getElementById(field);
    const errorMessage = document.getElementById(field + '-error');

    input.classList.add('error');
    errorMessage.textContent = errors[field];
  }
}

function clearErrors() {
  const fields = ['title', 'category', 'content'];

  fields.forEach(field => {
    const input = document.getElementById(field);
    const errorMessage = document.getElementById(field + '-error');

    input.classList.remove('error');
    errorMessage.textContent = '';
  });
}

/* ---------- 7. Инициализация страницы ---------- */

const form = document.getElementById('add-post');
const categorySelect = document.getElementById('category');

const firstOption = document.createElement('option');
firstOption.value = '';
firstOption.textContent = 'Выберите категорию';
categorySelect.append(firstOption);

categories.forEach(cat => {
  const opt = document.createElement('option');

  opt.value = cat;
  opt.textContent = cat;

  categorySelect.append(opt);
});

const yearEl = document.getElementById('year');

if (yearEl) {
  yearEl.textContent = String(new Date().getFullYear());
}

/* ---------- 8. Загрузка сохранённых записей ---------- */

const userPosts = loadUserPosts();

posts.unshift(...userPosts);

renderPosts(posts);

/* ---------- 9. Добавление новой записи ---------- */

form.addEventListener('submit', (event) => {

  event.preventDefault();

  const data = {
    title: document.getElementById('title').value,
    category: categorySelect.value,
    content: document.getElementById('content').value
  };

  const errors = validatePost(data);

  if (Object.keys(errors).length > 0) {
    showErrors(errors);
    return;
  }

  clearErrors();

  const newPost = {
    id: Date.now(),
    title: data.title.trim(),
    category: data.category,
    date: new Date().toISOString().slice(0, 10),
    content: data.content.trim()
  };

  userPosts.unshift(newPost);
  posts.unshift(newPost);

  saveUserPosts(userPosts);

  form.reset();

  renderPosts(posts);

});
