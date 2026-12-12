/* Лаба 4 — данные и функции. Записи дневника хранятся как массив объектов. */
const posts = [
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

/** Экранирует спецсимволы, чтобы текст нельзя было принять за HTML. */
function escapeHtml(text) {
  return String(text)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

/** 2026-09-02 -> «2 сентября 2026». */
function formatDate(iso) {
  const date = new Date(iso + 'T00:00:00');
  return date.toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' });
}

/** Строит разметку записей и выводит её в <div id="posts">. */
function renderPosts(list) {
  const container = document.getElementById('posts');

  if (list.length === 0) {
    container.innerHTML = '<p class="empty">Записей нет.</p>';
    return;
  }

  let html = '';
  for (const post of list) {
    html += `
      <article class="post">
        <span class="badge">${escapeHtml(categoryNames[post.category] || post.category)}</span>
        <h3>${escapeHtml(post.title)}</h3>
        <time datetime="${escapeHtml(post.date)}">${formatDate(post.date)} · ${escapeHtml(post.author)}</time>
        <p>${escapeHtml(post.content)}</p>
      </article>`;
  }
  container.innerHTML = html;
}

/** Возвращает КОПИЮ массива: новые записи сверху (дата ГГГГ-ММ-ДД сравнивается как строка). */
function sortPostsByDate(list) {
  return [...list].sort((a, b) => b.date.localeCompare(a.date) || b.id - a.id);
}

/** Записи одной категории; пустая категория означает «все». */
function filterByCategory(list, category) {
  if (!category) {
    return list;
  }
  return list.filter((post) => post.category === category);
}

/* ---------- запуск ---------- */
document.getElementById('year').textContent = new Date().getFullYear();
renderPosts(sortPostsByDate(posts));

document.querySelectorAll('[data-category]').forEach((link) => {
  link.addEventListener('click', (event) => {
    event.preventDefault();
    const category = link.dataset.category;

    document.querySelectorAll('[data-category]').forEach((a) => a.classList.toggle('active', a === link));
    renderPosts(sortPostsByDate(filterByCategory(posts, category)));
  });
});
