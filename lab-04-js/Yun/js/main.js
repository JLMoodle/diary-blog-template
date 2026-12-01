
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
        <h3>${post.title}</h3>
        <time datetime="${post.date}">
          ${new Date(post.date).toLocaleDateString('ru-RU')}
        </time>
        <p>${post.content}</p>
        <a class="read-more" href="#">Читать далее →</a>
      </article>
    `;
  }

  container.innerHTML = html;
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

// Сначала сортируем записи, затем выводим их на страницу
renderPosts(sortPostsByDate(posts));


/* ---------- 7. Год в подвале ---------- */

const yearEl = document.getElementById('year');

if (yearEl) {
  yearEl.textContent = String(new Date().getFullYear());
}
