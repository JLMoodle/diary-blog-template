/* ============================================================
   main.js — скелет лабы 4. Каждый TODO заполняется студентом.
   ============================================================ */

/* ---------- 1. Данные: массив записей ---------- */
const posts = [
  {
    id: 1,
    title: 'Как я учу JavaScript',
    content: 'Начал с переменных и функций, пока всё понятно.',
    category: 'study',
    date: '2026-12-01',
    author: 'Амирбек Гуломов'
  },
  {
    id: 2,
    title: 'Мой рабочий стол',
    content: 'Навёл порядок на столе, стало удобнее работать.',
    category: 'life',
    date: '2026-11-15',
    author: 'Амирбек Гуломов'
  },
  {
    id: 3,
    title: 'Первая вёрстка на CSS',
    content: 'Сделал страницу блога со своими стилями.',
    category: 'tech',
    date: '2026-11-25',
    author: 'Амирбек Гуломов'
  },
  {
    id: 4,
    title: 'Чем занимаюсь в свободное время',
    content: 'Люблю изучать что-то новое после учёбы.',
    category: 'hobby',
    date: '2026-10-20',
    author: 'Амирбек Гуломов'
  },
  {
    id: 5,
    title: 'Git на практике',
    content: 'Научился делать commit, pull и push в общий репозиторий.',
    category: 'study',
    date: '2026-12-05',
    author: 'Амирбек Гуломов'
  }
];

/* ---------- 2. Список категорий (для меню сайдбара) ---------- */
const categories = ['study', 'hobby', 'tech', 'life'];

/* ---------- 3. Функция вывода записей ---------- */
function renderPosts(list) {
  const container = document.getElementById('posts');

  if (list.length === 0) {
    container.innerHTML = '<p>Записей нет.</p>';
    return;
  }

  let html = '';
  for (const post of list) {
    html += `
      <article class="post">
        <h2>${post.title}</h2>
        <p>${post.content}</p>
        <small>${post.category} | ${post.date} | ${post.author}</small>
      </article>
    `;
  }
  container.innerHTML = html;
}

/* ---------- 4. Сортировка по дате (новая сверху), без мутации оригинала ---------- */
function sortPostsByDate(list) {
  return [...list].sort((a, b) => {
    if (a.date < b.date) return 1;
    if (a.date > b.date) return -1;
    return 0;
  });
}

/* ---------- 5. Фильтр по категории ---------- */
function filterByCategory(list, category) {
  if (category === '') return list;
  return list.filter(post => post.category === category);
}

/* ---------- 6. Запуск ---------- */
renderPosts(sortPostsByDate(posts));

/* ---------- 7. Год в подвале ---------- */
const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = String(new Date().getFullYear());