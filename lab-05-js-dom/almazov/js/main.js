/* Лаба 5 — DOM, форма, localStorage. Карточки строятся через createElement/textContent. */
const STORAGE_KEY = 'almazov_diary_posts';
const basePosts = [
  {
    "id": 1,
    "title": "Зачем мне Git, если я работаю один",
    "category": "tech",
    "date": "2026-09-02",
    "author": "Рудольф",
    "content": "Сделал первый коммит в учебном репозитории. Раньше я копировал папки с названиями вроде «проект_финал_2». Теперь вся история изменений хранится в Git, и любую ошибку можно откатить за секунду."
  },
  {
    "id": 2,
    "title": "Семантика вместо каши из div",
    "category": "study",
    "date": "2026-09-16",
    "author": "Рудольф",
    "content": "Переписал главную страницу с тегами header, main и article. Код стал читаться как оглавление, а скринридеру сразу понятно, где навигация, а где сами записи дневника."
  },
  {
    "id": 3,
    "title": "Утренний бег и дедлайны",
    "category": "hobby",
    "date": "2026-10-01",
    "author": "Рудольф",
    "content": "Начал бегать по утрам до пар. Тридцати минут хватает, чтобы голова очистилась и задачи по программированию перестали казаться неподъёмными. Заодно приучаю себя вставать вовремя."
  },
  {
    "id": 4,
    "title": "CSS-переменные спасли мой вечер",
    "category": "tech",
    "date": "2026-10-19",
    "author": "Рудольф",
    "content": "Захотел сменить акцентный цвет сайта и вместо сорока правок поменял одну строку в :root. После этого понял, зачем нужны custom properties, и теперь выношу в них цвета, отступы и радиусы."
  },
  {
    "id": 5,
    "title": "Как не утонуть в лабораторных",
    "category": "life",
    "date": "2026-11-07",
    "author": "Рудольф",
    "content": "Расписал все пятнадцать лабораторных по неделям и стараюсь сдавать хотя бы по одной в два дня. Небольшими порциями работать проще, чем в последнюю ночь перед зачётом."
  },
  {
    "id": 6,
    "title": "Первая настоящая база данных",
    "category": "study",
    "date": "2026-11-24",
    "author": "Рудольф",
    "content": "Спроектировал четыре таблицы: users, categories, posts и comments. Больше всего времени ушло на внешние ключи и правила удаления. Теперь понимаю, почему комментарии должны исчезать вместе с записью."
  },
  {
    "id": 7,
    "title": "Фильмы про хакеров: что правда, а что нет",
    "category": "hobby",
    "date": "2026-12-05",
    "author": "Рудольф",
    "content": "Пересматривал любимые фильмы про взлом и ловил себя на мысли, что настоящая безопасность скучнее: экранирование вывода, подготовленные запросы и токены форм. Зато она реально защищает."
  }
];

const categoryNames = { study: 'Учёба', hobby: 'Хобби', tech: 'Технологии', life: 'Жизнь' };

let currentCategory = '';
let allPosts = [];

/* ---------- данные ---------- */
function loadStoredPosts() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    const parsed = raw ? JSON.parse(raw) : [];
    return Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    return []; // повреждённый JSON не должен ронять страницу
  }
}

function saveStoredPosts(list) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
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

function refresh() {
  renderPosts(sortPostsByDate(filterByCategory(allPosts, currentCategory)));
}

/* ---------- валидация ---------- */
function validatePost(data) {
  const errors = {};
  if (data.title.trim().length < 3) {
    errors.title = 'Заголовок: минимум 3 символа.';
  }
  if (!data.category) {
    errors.category = 'Выберите категорию.';
  }
  if (data.content.trim().length < 20) {
    errors.content = 'Текст: минимум 20 символов.';
  }
  return errors;
}

function showErrors(form, errors) {
  for (const name of ['title', 'category', 'content']) {
    const field = form.elements[name];
    const message = form.querySelector(`[data-error-for="${name}"]`);
    field.classList.toggle('error', Boolean(errors[name]));
    message.textContent = errors[name] || '';
  }
}

/* ---------- запуск ---------- */
document.getElementById('year').textContent = new Date().getFullYear();

const storedPosts = loadStoredPosts();
allPosts = [...storedPosts, ...basePosts];
refresh();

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

  if (Object.keys(errors).length > 0) {
    return; // запись с ошибками в список не попадает
  }

  const post = {
    id: Date.now(),
    title: data.title.trim(),
    content: data.content.trim(),
    category: data.category,
    date: new Date().toISOString().slice(0, 10),
    author: 'Рудольф',
  };

  storedPosts.unshift(post);
  saveStoredPosts(storedPosts);
  allPosts = [...storedPosts, ...basePosts];
  form.reset();
  refresh();
});
