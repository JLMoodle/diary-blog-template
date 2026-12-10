/* ============================================================
   main.js — лабораторная работа №5
   ============================================================ */

/* ---------- 1. Данные (базовые записи) ---------- */
const posts = [
  { id: 1, title: 'Изучение Git', content: 'Описание того, как я начал изучать Git.', category: 'study', date: '2026-09-01', author: 'Erkulov' },
  { id: 2, title: 'Знакомство с HTML', content: 'Изучение HTML и его особенностей.', category: 'study', date: '2026-10-08', author: 'Erkulov' },
  { id: 3, title: 'Организация обучения', content: 'Планирование системного изучения программирования.', category: 'study', date: '2026-09-02', author: 'Erkulov' },
  { id: 4, title: 'Спорт и здоровье', content: 'Важность физической активности для учебы.', category: 'life', date: '2026-09-10', author: 'Erkulov' },
  { id: 5, title: 'Мои хобби', content: 'Чем я занимаюсь в свободное время.', category: 'hobby', date: '2026-09-15', author: 'Erkulov' }
];

const categories = ['study', 'hobby', 'tech', 'life'];

/* ---------- 2. localStorage ---------- */
const STORAGE_KEY = 'diary-blog-user-posts';

function loadUserPosts() {
  const raw = localStorage.getItem(STORAGE_KEY);
  if (!raw) return [];
  try {
    return JSON.parse(raw);
  } catch (e) {
    return [];
  }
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
  container.innerHTML = ''; // Очищаем контейнер перед выводом (безопасно, т.к. это не текст записи)
  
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
  clearErrors(); // Сначала убираем старые ошибки
  
  if (errors.title) {
    const err = document.createElement('p');
    err.className = 'error';
    err.textContent = errors.title;
    document.getElementById('title').after(err);
  }
  if (errors.category) {
    const err = document.createElement('p');
    err.className = 'error';
    err.textContent = errors.category;
    document.getElementById('category').after(err);
  }
  if (errors.content) {
    const err = document.createElement('p');
    err.className = 'error';
    err.textContent = errors.content;
    document.getElementById('content').after(err);
  }
}

function clearErrors() {
  const errors = document.querySelectorAll('.error');
  errors.forEach(err => err.remove());
}

/* ---------- 6. Инициализация ---------- */
const form = document.getElementById('add-post');
const categorySelect = document.getElementById('category');

// Заполняем select категориями
categories.forEach(cat => {
  const opt = document.createElement('option');
  opt.value = cat;
  opt.textContent = cat;
  categorySelect.append(opt);
});

// Год в подвале
const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = String(new Date().getFullYear());

// Объединяем базовые и пользовательские записи, выводим
const userPosts = loadUserPosts();
const allPosts = [...userPosts, ...posts];
renderPosts(allPosts);

/* ---------- 7. Обработка формы ---------- */
form.addEventListener('submit', (event) => {
  event.preventDefault();

  const titleInput = document.getElementById('title');
  const categoryInput = document.getElementById('category');
  const contentInput = document.getElementById('content');

  const data = {
    title: titleInput.value,
    category: categoryInput.value,
    content: contentInput.value
  };

  const errors = validatePost(data);

  if (Object.keys(errors).length > 0) {
    showErrors(errors);
    return;
  }

  clearErrors();

  // Создаем новую запись
  const newPost = {
    id: Date.now(),
    title: data.title.trim(),
    content: data.content.trim(),
    category: data.category,
    date: new Date().toISOString().slice(0, 10),
    author: 'Erkulov'
  };

  // Добавляем в начало массива posts
  posts.unshift(newPost);

  // Сохраняем в localStorage
  const savedPosts = loadUserPosts();
  savedPosts.unshift(newPost);
  saveUserPosts(savedPosts);

  // Перерисовываем и очищаем форму
  renderPosts(posts);
  form.reset();
});