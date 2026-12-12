/* ============================================================
   js/main.js — лаба 5: DOM, форма, localStorage (автор: Алиев Махмуд)
   Карточки строятся через createElement/textContent (без innerHTML
   для текста записей), события — через addEventListener.
   ============================================================ */

/* ---------- 1. Данные ---------- */
const STORAGE_KEY = 'aliev-diary-posts';

const basePosts = [
  { id: 1, title: 'Первый день в НИТУ МИСИС', content: 'Познакомился с группой 8-24 ИСиТ, узнал расписание и получил доступ к учебной платформе.', category: 'study', date: '2026-09-01', author: 'Алиев Махмуд' },
  { id: 2, title: 'Excel: сводные таблицы', content: 'Разобрался, как строить сводные таблицы и диаграммы по данным о продажах.', category: 'tech', date: '2026-09-12', author: 'Алиев Махмуд' },
  { id: 3, title: 'Выходные за городом', content: 'Поездка с друзьями на природу: шашлык, футбол и долгие разговоры у костра.', category: 'life', date: '2026-09-20', author: 'Алиев Махмуд' },
  { id: 4, title: 'Настольный теннис', content: 'Начал ходить на секцию по настольному теннису два раза в неделю.', category: 'hobby', date: '2026-10-03', author: 'Алиев Махмуд' },
  { id: 5, title: 'Первая страница на PHP', content: 'Запустил локальный сервер и вывел список записей блога из массива PHP.', category: 'tech', date: '2026-11-15', author: 'Алиев Махмуд' },
  { id: 6, title: 'Подготовка к зачётной неделе', content: 'Составил план повторения по информационным технологиям и базам данных.', category: 'study', date: '2026-12-01', author: 'Алиев Махмуд' }
];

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

// Единый список: сохранённые записи + базовый массив
let savedPosts = loadSavedPosts();
let allPosts = [...savedPosts, ...basePosts];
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
refresh();

const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = String(new Date().getFullYear());
