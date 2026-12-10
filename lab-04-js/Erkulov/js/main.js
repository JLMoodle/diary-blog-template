/* ============================================================
   main.js — лабораторная работа №4
   ============================================================ */

/* ---------- 1. Данные: массив записей ---------- */
const posts = [
  {
    id: 1,
    title: 'Изучение Git',
    content: 'Описание того, как я начал изучать Git.',
    category: 'study',
    date: '2026-09-01',
    author: 'Erkulov'
  },
  {
    id: 2,
    title: 'Знакомство с HTML',
    content: 'Изучение HTML и его особенностей.',
    category: 'study',
    date: '2026-10-08',
    author: 'Erkulov'
  },
  {
    id: 3,
    title: 'Организация обучения',
    content: 'Планирование системного изучения программирования.',
    category: 'study',
    date: '2026-09-02',
    author: 'Erkulov'
  },
  {
    id: 4,
    title: 'Спорт и здоровье',
    content: 'Важность физической активности для учебы.',
    category: 'life',
    date: '2026-09-10',
    author: 'Erkulov'
  },
  {
    id: 5,
    title: 'Мои хобби',
    content: 'Чем я занимаюсь в свободное время.',
    category: 'hobby',
    date: '2026-09-15',
    author: 'Erkulov'
  }
];

/* ---------- 2. Список категорий (для меню сайдбара) ---------- */
const categories = ['study', 'hobby', 'tech', 'life'];

/* ---------- 3. Функция вывода записей ---------- */
function renderPosts(list) {
  const container = document.getElementById('posts');

  // Обработка пустого списка
  if (list.length === 0) {
    container.innerHTML = '<p>Записей нет.</p>';
    return;
  }

  // Сборка разметки
  let html = '';
  for (let i = 0; i < list.length; i++) {
    const post = list[i];
    html += `
      <article class="post">
        <h3>${post.title}</h3>
        <time datetime="${post.date}">${post.date}</time>
        <p>${post.content}</p>
        <a class="read-more" href="#">Читать далее</a>
      </article>
    `;
  }
  container.innerHTML = html;
}

/* ---------- 4. Сортировка по дате (новая сверху) ---------- */
function sortPostsByDate(list) {
  // Возвращаем копию, чтобы не мутировать оригинал
  return [...list].sort((a, b) => b.date.localeCompare(a.date));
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

// Для проверки в консоли
window.posts = posts;
window.filterByCategory = filterByCategory;
window.sortPostsByDate = sortPostsByDate;