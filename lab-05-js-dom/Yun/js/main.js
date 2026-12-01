
/* ============================================================
   Лабораторная работа №4 — JavaScript
   Данные, переменные, функции и условия
   ============================================================ */

/* ---------- 1. Данные: массив записей ---------- */

const posts = [
  {
    id: 1,
    title: 'Мой путь в информационных технологиях',
    content: 'Обучение по специальности ИСиТ открыло для меня много нового. Я постепенно знакомлюсь с программированием, базами данных и разработкой информационных систем.',
    category: 'study',
    date: '2026-11-10',
    author: 'Yun'
  },
  {
    id: 2,
    title: 'Первые шаги в JavaScript',
    content: 'Сегодня я начала изучать JavaScript. Сначала работа с переменными и функциями кажется непривычной, но с каждой практической работой становится понятнее.',
    category: 'technology',
    date: '2026-11-15',
    author: 'Yun'
  },
  {
    id: 3,
    title: 'Как я организую учебное время',
    content: 'Чтобы успевать выполнять лабораторные и самостоятельные работы, я стараюсь заранее распределять задачи и не откладывать всё на последний день.',
    category: 'life',
    date: '2026-11-12',
    author: 'Yun'
  },
  {
    id: 4,
    title: 'Зачем студенту GitHub',
    content: 'GitHub помогает хранить проекты, отслеживать изменения в коде и работать над заданиями. Во время лабораторных работ я постепенно учусь пользоваться Git и GitHub.',
    category: 'study',
    date: '2026-11-17',
    author: 'Yun'
  },
  {
    id: 5,
    title: 'Технологии и свободное время',
    content: 'Мне интересно узнавать о новых технологиях, программах и возможностях искусственного интеллекта. Даже в свободное время можно найти что-нибудь полезное для развития.',
    category: 'hobby',
    date: '2026-11-08',
    author: 'Yun'
  }
];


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


// Получаем ранее сохранённые записи
const userPosts = loadUserPosts();

// Объединяем пользовательские и базовые записи
posts.unshift(...userPosts);

// Выводим записи при загрузке страницы
renderPosts(sortPostsByDate(posts));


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
