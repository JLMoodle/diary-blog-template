/* ============================================================
   js/main.js — лаба 6: Fetch API и JSON (автор: Алиев Махмуд)
   Записи грузятся асинхронно из data/posts.json (имитация API),
   поверх них — записи из localStorage (лаба 5). Карточки строятся
   через DOM, события — через addEventListener.
   ============================================================ */

/* ---------- 1. Данные ---------- */
const STORAGE_KEY = 'aliev-diary-posts';
const POSTS_URL = 'data/posts.json';

let basePosts = []; // заполняется после fetch
const categories = {
  study: 'Учёба',
  tech: 'Технологии',
  hobby: 'Хобби',
  life: 'Жизнь'
};

/* ---------- 2. localStorage ---------- */
// Читает пользовательские записи; при пустом хранилище или повреждённом JSON возвращает [].
function loadSavedPosts() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    const data = raw === null ? [] : JSON.parse(raw);
    return Array.isArray(data) ? data : [];
  } catch (error) {
    return [];
  }
}

function savePosts(list) {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
  } catch (error) {
    // хранилище недоступно (приватный режим, переполнение) — работаем без сохранения
  }
}

// Единый список: сохранённые записи + записи из posts.json (после загрузки)
let savedPosts = loadSavedPosts();
let allPosts = [...savedPosts];
let currentCategory = '';

/* ---------- 3. Сортировка и фильтр (из лабы 4) ---------- */
function sortPostsByDate(list) {
  return [...list].sort((a, b) => (a.date < b.date ? 1 : a.date > b.date ? -1 : b.id - a.id));
}

function filterByCategory(list, category) {
  if (category === '') return list;
  return list.filter((post) => post.category === category);
}

/* ---------- 4. Карточка записи через DOM ---------- */
function createPostCard(post) {
  const article = document.createElement('article');
  article.className = 'post';
  article.id = 'post-' + post.id;

  const title = document.createElement('h3');
  title.textContent = post.title;

  const time = document.createElement('time');
  time.setAttribute('datetime', post.date);
  time.textContent = post.date;

  const text = document.createElement('p');
  text.textContent = post.content;

  const badge = document.createElement('span');
  badge.className = 'category';
  badge.textContent = categories[post.category] ?? post.category;

  article.append(title, time, text, badge);
  return article;
}

function renderPosts(list) {
  const container = document.getElementById('posts');
  if (container === null) return;

  container.replaceChildren();

  if (list.length === 0) {
    const empty = document.createElement('p');
    empty.className = 'empty';
    empty.textContent = 'Записей нет.';
    container.append(empty);
    return;
  }

  for (const post of list) {
    container.append(createPostCard(post));
  }
}

/* ---------- 4a. Статус загрузки ---------- */
function showStatus(message, isError = false) {
  const container = document.getElementById('posts');
  if (container === null) return;

  container.replaceChildren();
  const status = document.createElement('p');
  status.className = isError ? 'status status-error' : 'status';
  status.setAttribute('role', isError ? 'alert' : 'status');
  status.textContent = message;
  container.append(status);

  if (isError) {
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.textContent = 'Повторить загрузку';
    retry.addEventListener('click', loadPosts);
    container.append(retry);
  }
}

/* ---------- 4b. Загрузка из JSON через fetch ---------- */
async function loadPosts() {
  showStatus('Загрузка записей…');

  try {
    const response = await fetch(POSTS_URL);
    if (!response.ok) {
      throw new Error('HTTP ' + response.status);
    }

    const data = await response.json();
    if (!Array.isArray(data)) {
      throw new Error('Ожидался массив записей');
    }

    basePosts = data;
    allPosts = [...savedPosts, ...basePosts];
    refresh();
  } catch (error) {
    // сеть недоступна, файла нет, JSON повреждён
    showStatus('Ошибка загрузки записей. Проверьте, что страница открыта через веб-сервер.', true);
  }
}

function refresh() {
  renderPosts(sortPostsByDate(filterByCategory(allPosts, currentCategory)));
}

/* ---------- 5. Меню категорий ---------- */
for (const link of document.querySelectorAll('aside a[data-category]')) {
  link.addEventListener('click', (event) => {
    event.preventDefault();
    currentCategory = link.dataset.category;
    refresh();
  });
}

/* ---------- 6. Форма: select с категориями ---------- */
const form = document.getElementById('add-post');

if (form !== null) {
  const select = document.getElementById('category');

  const placeholder = document.createElement('option');
  placeholder.value = '';
  placeholder.textContent = 'Выберите категорию…';
  select.append(placeholder);

  for (const [code, name] of Object.entries(categories)) {
    const option = document.createElement('option');
    option.value = code;
    option.textContent = name;
    select.append(option);
  }

  /* ---------- 7. Валидация ---------- */
  function setError(fieldId, message) {
    const field = document.getElementById(fieldId);
    document.getElementById(fieldId + '-error').textContent = message;
    field.classList.toggle('error', message !== '');
  }

  // Возвращает true, если форма заполнена правильно; ошибки показывает у полей
  function validateForm(values) {
    let valid = true;

    if (values.title.length < 3) {
      setError('title', 'Заголовок — минимум 3 символа');
      valid = false;
    } else {
      setError('title', '');
    }

    if (values.category === '' || !(values.category in categories)) {
      setError('category', 'Выберите категорию');
      valid = false;
    } else {
      setError('category', '');
    }

    if (values.content.length < 20) {
      setError('content', 'Текст — минимум 20 символов');
      valid = false;
    } else {
      setError('content', '');
    }

    return valid;
  }

  function todayISO() {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${now.getFullYear()}-${month}-${day}`;
  }

  /* ---------- 8. Отправка формы ---------- */
  form.addEventListener('submit', (event) => {
    event.preventDefault();

    const values = {
      title: form.elements.title.value.trim(),
      category: form.elements.category.value,
      content: form.elements.content.value.trim()
    };

    if (!validateForm(values)) return; // форма с ошибками в список не попадает

    const nextId = Math.max(0, ...allPosts.map((post) => post.id)) + 1;
    const newPost = {
      id: nextId,
      title: values.title,
      content: values.content,
      category: values.category,
      date: todayISO(),
      author: 'Алиев Махмуд'
    };

    savedPosts = [newPost, ...savedPosts];
    savePosts(savedPosts);
    allPosts = [newPost, ...allPosts];

    form.reset();
    currentCategory = '';
    refresh();
  });
}

/* ---------- 9. Запуск и год в подвале ---------- */
if (document.getElementById('posts') !== null) {
  loadPosts();
}

const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = String(new Date().getFullYear());
