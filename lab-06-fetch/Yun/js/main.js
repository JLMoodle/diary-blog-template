
/* ============================================================
   Лабораторная работа №4 — JavaScript
   Данные, переменные, функции и условия
   ============================================================ */

/* ---------- 1. Данные: массив записей ---------- */

let posts = [];

// Загрузка записей с сервера
async function loadPosts() {
  const res = await fetch('data/posts.json');

  if (!res.ok) {
    throw new Error('HTTP ' + res.status);
  }

  return await res.json();
}

// Сообщение о загрузке
function showLoading() {
  const container = document.getElementById('posts');
  container.textContent = '';

  const message = document.createElement('p');
  message.textContent = 'Загрузка записей…';

  container.append(message);
}

// Сообщение об ошибке
function showError(msg) {
  const container = document.getElementById('posts');
  container.textContent = '';

  const message = document.createElement('p');
  message.className = 'error';
  message.textContent = msg;

  container.append(message);
}

/* ---------- 2. Список категорий ---------- */

const categories = ['study', 'hobby', 'technology', 'life'];


/* ---------- 3. Функция вывода записей ---------- */


function createPostElement(post) {
  const card = document.createElement('article');
  card.className = 'post';

  const h3 = document.createElement('h3');
  h3.textContent = post.title;

  const timeEl = document.createElement('time');
  timeEl.dateTime = post.date;
  timeEl.textContent = new Date(post.date).toLocaleDateString('ru-RU');

  const p = document.createElement('p');
  p.textContent = post.content;

  const link = document.createElement('a');
  link.className = 'read-more';
  link.href = '#';
  link.textContent = 'Читать далее →';

  card.append(h3, timeEl, p, link);

  return card;
}


// Вывод всех записей на страницу
function renderPosts(list) {
  const container = document.getElementById('posts');

  container.textContent = '';

  if (list.length === 0) {
    const message = document.createElement('p');
    message.textContent = 'Записей нет.';
    container.append(message);
    return;
  }

  for (const post of list) {
    const card = createPostElement(post);
    container.append(card);
  }
}



/* ---------- 4. Сортировка записей по дате ---------- */

function sortPostsByDate(list) {
  // Создаём копию массива и сортируем её
  return [...list].sort((a, b) => {
    if (a.date < b.date) {
      return 1;
    } else if (a.date > b.date) {
      return -1;
    } else {
      return 0;
    }
  });
}


/* ---------- 5. Фильтрация записей по категории ---------- */

function filterByCategory(list, category) {
  // Если категория не выбрана, возвращаем все записи
  if (category === '') {
    return list;
  }

  // Возвращаем записи только выбранной категории
  return list.filter(post => post.category === category);
}


/* ---------- 6. Запуск программы ---------- */


// Загрузка сохранённых записей
function loadUserPosts() {
  const data = localStorage.getItem('diary-blog-user-posts');

  if (data) {
    return JSON.parse(data);
  }

  return [];
}


// Сохранение пользовательских записей
function saveUserPosts(list) {
  localStorage.setItem(
    'diary-blog-user-posts',
    JSON.stringify(list)
  );
}


/* ---------- 7. Год в подвале ---------- */

const yearEl = document.getElementById('year');

if (yearEl) {
  yearEl.textContent = String(new Date().getFullYear());
}


// Проверка данных формы
function validatePost(title, category, content) {
  const errors = {};

  if (title.length < 3) {
    errors.title = 'Заголовок должен содержать минимум 3 символа.';
  }

  if (category === '') {
    errors.category = 'Выберите категорию.';
  }

  if (content.length < 20) {
    errors.content = 'Текст должен содержать минимум 20 символов.';
  }

  return errors;
}


// Вывод ошибок под полями
function showErrors(errors) {
  document.getElementById('title-error').textContent =
    errors.title || '';

  document.getElementById('category-error').textContent =
    errors.category || '';

  document.getElementById('content-error').textContent =
    errors.content || '';
}


const userPosts = loadUserPosts();

// Запуск программы
async function init() {
  showLoading();

  try {
    const loadedPosts = await loadPosts();

    posts = [...userPosts, ...loadedPosts];

    renderPosts(sortPostsByDate(posts));
  } catch (err) {
    showError('Ошибка загрузки');
    console.error(err);
  }
}

init();


// Получаем форму
const form = document.getElementById('post-form');

// Обработка отправки формы
form.addEventListener('submit', function(e) {
  e.preventDefault();

  const title = document.getElementById('title').value.trim();
  const category = document.getElementById('category').value;
  const content = document.getElementById('content').value.trim();

  const errors = validatePost(title, category, content);

  showErrors(errors);

  if (Object.keys(errors).length > 0) {
    return;
  }

  // Создаём новую запись
  const newPost = {
    id: Date.now(),
    title: title,
    category: category,
    content: content,
    date: new Date().toLocaleDateString('sv-SE'),
    author: 'Yun'
  };

  // Добавляем запись в начало массивов
  posts.unshift(newPost);
  userPosts.unshift(newPost);

  // Сохраняем пользовательские записи
  saveUserPosts(userPosts);

  // Обновляем список на странице
  renderPosts(posts);

  // Очищаем форму и ошибки
  form.reset();
  showErrors({});
});


// Фильтрация записей при нажатии на категорию
const categoryLinks = document.querySelectorAll(
  '#category-list a'
);

for (const link of categoryLinks) {
  link.addEventListener('click', function(e) {
    e.preventDefault();

    const category = link.dataset.category;
    const filteredPosts = filterByCategory(posts, category);

    renderPosts(sortPostsByDate(filteredPosts));
  });
}
