/* ============================================================
   js/main.js — лаба 4: данные и функции (автор: Алиев Махмуд)
   Записи — массив объектов; вывод, сортировка и фильтр — функции,
   которые получают данные аргументом и не меняют исходный массив.
   ============================================================ */

/* ---------- 1. Данные: массив записей ---------- */
const posts = [
  {
    id: 1,
    title: 'Первый день в НИТУ МИСИС',
    content: 'Познакомился с группой 8-24 ИСиТ, узнал расписание и получил доступ к учебной платформе.',
    category: 'study',
    date: '2026-09-01',
    author: 'Алиев Махмуд'
  },
  {
    id: 2,
    title: 'Excel: сводные таблицы',
    content: 'Разобрался, как строить сводные таблицы и диаграммы по данным о продажах.',
    category: 'tech',
    date: '2026-09-12',
    author: 'Алиев Махмуд'
  },
  {
    id: 3,
    title: 'Выходные за городом',
    content: 'Поездка с друзьями на природу: шашлык, футбол и долгие разговоры у костра.',
    category: 'life',
    date: '2026-09-20',
    author: 'Алиев Махмуд'
  },
  {
    id: 4,
    title: 'Настольный теннис',
    content: 'Начал ходить на секцию по настольному теннису два раза в неделю.',
    category: 'hobby',
    date: '2026-10-03',
    author: 'Алиев Махмуд'
  },
  {
    id: 5,
    title: 'Первая страница на PHP',
    content: 'Запустил локальный сервер и вывел список записей блога из массива PHP.',
    category: 'tech',
    date: '2026-11-15',
    author: 'Алиев Махмуд'
  },
  {
    id: 6,
    title: 'Подготовка к зачётной неделе',
    content: 'Составил план повторения по информационным технологиям и базам данных.',
    category: 'study',
    date: '2026-12-01',
    author: 'Алиев Махмуд'
  }
];

/* ---------- 2. Категории: код -> название ---------- */
const categories = {
  study: 'Учёба',
  tech: 'Технологии',
  hobby: 'Хобби',
  life: 'Жизнь'
};

/* ---------- 3. Вывод записей ---------- */
// Данные — только из нашего массива, поэтому для лабы 4 допустим innerHTML.
// В лабе 5 карточки строятся через DOM и textContent.
function renderPosts(list) {
  const container = document.getElementById('posts');
  if (container === null) return; // на страницах без списка записей ничего не делаем

  if (list.length === 0) {
    container.innerHTML = '<p class="empty">Записей нет.</p>';
    return;
  }

  let html = '';
  for (const post of list) {
    html += `
      <article class="post" id="post-${post.id}">
        <h3>${post.title}</h3>
        <time datetime="${post.date}">${post.date}</time>
        <p>${post.content}</p>
        <span class="category">${categories[post.category] ?? post.category}</span>
      </article>`;
  }
  container.innerHTML = html;
}

/* ---------- 4. Сортировка по дате (новая сверху), без мутации оригинала ---------- */
function sortPostsByDate(list) {
  // Формат ГГГГ-ММ-ДД сравнивается как строка; [...list] — копия массива
  return [...list].sort((a, b) => (a.date < b.date ? 1 : a.date > b.date ? -1 : 0));
}

/* ---------- 5. Фильтр по категории ---------- */
function filterByCategory(list, category) {
  if (category === '') return list;
  return list.filter((post) => post.category === category);
}

/* ---------- 6. Запуск и меню категорий ---------- */
renderPosts(sortPostsByDate(posts));

for (const link of document.querySelectorAll('aside a[data-category]')) {
  link.addEventListener('click', (event) => {
    event.preventDefault();
    const category = link.dataset.category;
    renderPosts(sortPostsByDate(filterByCategory(posts, category)));
  });
}

/* ---------- 7. Год в подвале ---------- */
const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = String(new Date().getFullYear());
