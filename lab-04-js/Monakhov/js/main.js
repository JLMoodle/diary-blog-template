/* ============================================================
   main.js — лабораторная №4. Данные блога, вывод, сортировка, фильтр.
   Автор: Валентин Монахов
   ============================================================ */

/* ---------- 1. Данные: массив записей ---------- */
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

/* ---------- 2. Список категорий (подписи для вывода) ---------- */
const categories = ['study', 'chess', 'travel', 'tech'];

const categoryLabels = {
  study: 'Учёба',
  chess: 'Шахматы',
  travel: 'Путешествия',
  tech: 'Технологии'
};

/* ---------- 3. Форматирование даты ---------- */
function formatDate(isoDate) {
  const months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
    'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
  const [year, month, day] = isoDate.split('-').map(Number);
  return day + ' ' + months[month - 1] + ' ' + year;
}

/* ---------- 4. Функция вывода записей ---------- */
function renderPosts(list) {
  const container = document.getElementById('posts');

  if (list.length === 0) {
    container.innerHTML = '<p class="empty">Записей нет.</p>';
    return;
  }

  let html = '';
  for (const post of list) {
    html += `
      <article class="post" id="post-${post.id}">
        <h3>${post.title}</h3>
        <time datetime="${post.date}">${formatDate(post.date)}</time>
        <span class="tag">${categoryLabels[post.category] || post.category}</span>
        <p>${post.content}</p>
        <a class="read-more" href="about.html">Читать далее</a>
      </article>`;
  }
  container.innerHTML = html;
}

/* ---------- 5. Сортировка по дате (новая сверху), без мутации оригинала ---------- */
function sortPostsByDate(list) {
  return [...list].sort((a, b) => {
    if (a.date < b.date) return 1;
    if (a.date > b.date) return -1;
    return 0;
  });
}

/* ---------- 6. Фильтр по категории ---------- */
function filterByCategory(list, category) {
  if (category === '') return list;
  return list.filter(post => post.category === category);
}

/* ---------- 7. Меню категорий ---------- */
const categoryList = document.getElementById('categories');

categoryList.addEventListener('click', (event) => {
  const link = event.target.closest('a[data-category]');
  if (!link) return;
  event.preventDefault();

  categoryList.querySelectorAll('a').forEach(a => a.classList.remove('active'));
  link.classList.add('active');

  renderPosts(sortPostsByDate(filterByCategory(posts, link.dataset.category)));
});

/* ---------- 8. Запуск ---------- */
renderPosts(sortPostsByDate(posts));

/* ---------- 9. Год в подвале ---------- */
const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = String(new Date().getFullYear());
