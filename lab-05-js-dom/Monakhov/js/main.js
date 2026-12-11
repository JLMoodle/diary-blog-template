/* ============================================================
   main.js — лабораторная №5. DOM-карточки, форма, localStorage.
   Автор: Валентин Монахов
   ============================================================ */

/* ---------- 1. Данные (базовые записи из лабораторной №4) ---------- */
const posts = [
  {
    id: 1,
    title: 'Первые недели семестра',
    content: 'Начался новый семестр: клиент-серверные приложения, базы данных и английский для IT. Веду дневник, чтобы видеть, как растёт мой уровень от недели к неделе.',
    category: 'study',
    date: '2026-09-02',
    author: 'Валентин Монахов'
  },
  {
    id: 2,
    title: 'Самарканд: Регистан на рассвете',
    content: 'Приехал на площадь Регистан до открытия, когда там почти нет людей. Утренний свет на майолике медресе стоит ранней электрички.',
    category: 'travel',
    date: '2026-10-03',
    author: 'Валентин Монахов'
  },
  {
    id: 3,
    title: 'Почему я полюбил Git',
    content: 'Раньше у меня были папки «курсовая_финал_2» и «курсовая_финал_точно». Теперь есть коммиты с понятными сообщениями и возможность вернуться к любой версии проекта за секунду.',
    category: 'tech',
    date: '2026-10-12',
    author: 'Валентин Монахов'
  },
  {
    id: 4,
    title: 'Бухара: прогулка по старому городу',
    content: 'Провёл выходные в Бухаре. Торговые купола, медресе Мири-Араб и чай в тихом дворике — лучший способ перезагрузить голову перед новым учебным месяцем.',
    category: 'travel',
    date: '2026-10-18',
    author: 'Валентин Монахов'
  },
  {
    id: 5,
    title: 'Как я готовлюсь к зимней сессии',
    content: 'Разбил предметы по неделям, составил список вопросов по базам данных и информационной безопасности и договорился сам с собой: два часа учёбы без телефона каждый вечер.',
    category: 'study',
    date: '2026-11-05',
    author: 'Валентин Монахов'
  },
  {
    id: 6,
    title: 'Университетский шахматный турнир',
    content: 'В субботу сыграл в турнире нашего факультета: четыре победы, одна ничья и одно обидное поражение из-за зевка ладьи. Итог — третье место и понимание, что эндшпили надо учить системно.',
    category: 'chess',
    date: '2026-11-21',
    author: 'Валентин Монахов'
  }
];

const categories = ['study', 'chess', 'travel', 'tech'];

const categoryLabels = {
  study: 'Учёба',
  chess: 'Шахматы',
  travel: 'Путешествия',
  tech: 'Технологии'
};

/* Текущий фильтр и список всех записей (базовые + пользовательские) */
let currentCategory = '';
let allPosts = [];

/* ---------- 2. localStorage ---------- */
const STORAGE_KEY = 'diary-blog-user-posts';

function loadUserPosts() {
  const raw = localStorage.getItem(STORAGE_KEY);
  if (raw === null) return [];
  try {
    const data = JSON.parse(raw);
    return Array.isArray(data) ? data : [];
  } catch (err) {
    return [];
  }
}

function saveUserPosts(list) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
}

/* ---------- 3. Вспомогательные функции ---------- */
function formatDate(isoDate) {
  const months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
    'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
  const [year, month, day] = isoDate.split('-').map(Number);
  return day + ' ' + months[month - 1] + ' ' + year;
}

function todayIso() {
  const d = new Date();
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  return d.getFullYear() + '-' + mm + '-' + dd;
}

function sortPostsByDate(list) {
  return [...list].sort((a, b) => {
    if (a.date < b.date) return 1;
    if (a.date > b.date) return -1;
    return b.id - a.id;   // при одинаковой дате более поздняя запись выше
  });
}

function filterByCategory(list, category) {
  if (category === '') return list;
  return list.filter(post => post.category === category);
}

/* ---------- 4. DOM-построение карточки (БЕЗ innerHTML для данных) ---------- */
function createPostElement(post) {
  const card = document.createElement('article');
  card.className = 'post';
  card.id = 'post-' + post.id;

  const h3 = document.createElement('h3');
  h3.textContent = post.title;
  card.append(h3);

  const timeEl = document.createElement('time');
  timeEl.dateTime = post.date;
  timeEl.textContent = formatDate(post.date);
  card.append(timeEl);

  const tag = document.createElement('span');
  tag.className = 'tag';
  tag.textContent = categoryLabels[post.category] || post.category;
  card.append(tag);

  const p = document.createElement('p');
  p.textContent = post.content;
  card.append(p);

  return card;
}

/* ---------- 5. Рендер ---------- */
function renderPosts(list) {
  const container = document.getElementById('posts');
  container.replaceChildren();
  if (list.length === 0) {
    const empty = document.createElement('p');
    empty.className = 'empty';
    empty.textContent = 'Записей нет. Добавьте первую.';
    container.append(empty);
    return;
  }
  list.forEach(post => container.append(createPostElement(post)));
}

function refresh() {
  renderPosts(sortPostsByDate(filterByCategory(allPosts, currentCategory)));
}

/* ---------- 6. Валидация формы ---------- */
function validatePost(data) {
  const errors = {};
  if (data.title.trim().length < 3) errors.title = 'Заголовок — минимум 3 символа';
  if (!data.category) errors.category = 'Выберите категорию';
  if (data.content.trim().length < 20) errors.content = 'Текст — минимум 20 символов';
  return errors;
}

function showErrors(errors) {
  for (const field of Object.keys(errors)) {
    document.getElementById(field + '-error').textContent = errors[field];
    document.getElementById(field).classList.add('invalid');
  }
}

function clearErrors() {
  document.querySelectorAll('.error').forEach(p => { p.textContent = ''; });
  document.querySelectorAll('.invalid').forEach(el => el.classList.remove('invalid'));
}

/* ---------- 7. Инициализация ---------- */
const form = document.getElementById('add-post');
const categorySelect = document.getElementById('category');
const statusEl = document.getElementById('form-status');

const placeholder = document.createElement('option');
placeholder.value = '';
placeholder.textContent = '— выберите категорию —';
categorySelect.append(placeholder);

categories.forEach(cat => {
  const opt = document.createElement('option');
  opt.value = cat;
  opt.textContent = categoryLabels[cat];
  categorySelect.append(opt);
});

const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = String(new Date().getFullYear());

/* Базовые записи + сохранённые пользователем */
allPosts = [...loadUserPosts(), ...posts];
refresh();

/* ---------- 8. Отправка формы ---------- */
form.addEventListener('submit', (event) => {
  event.preventDefault();
  clearErrors();
  statusEl.textContent = '';

  const data = {
    title: form.elements.title.value,
    category: form.elements.category.value,
    content: form.elements.content.value
  };

  const errors = validatePost(data);
  if (Object.keys(errors).length > 0) {
    showErrors(errors);
    return;
  }

  const newPost = {
    id: Date.now(),
    title: data.title.trim(),
    content: data.content.trim(),
    category: data.category,
    date: todayIso(),
    author: 'Валентин Монахов'
  };

  const userPosts = loadUserPosts();
  userPosts.unshift(newPost);
  saveUserPosts(userPosts);

  allPosts.unshift(newPost);
  form.reset();
  statusEl.textContent = 'Запись добавлена.';
  refresh();
});

/* ---------- 9. Меню категорий ---------- */
const categoryList = document.getElementById('categories');

categoryList.addEventListener('click', (event) => {
  const link = event.target.closest('a[data-category]');
  if (!link) return;
  event.preventDefault();

  categoryList.querySelectorAll('a').forEach(a => a.classList.remove('active'));
  link.classList.add('active');
  currentCategory = link.dataset.category;
  refresh();
});
