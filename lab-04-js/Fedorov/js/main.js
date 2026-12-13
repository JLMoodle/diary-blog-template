const posts = [
  {
    id: 1,
    title: 'Разбираемся с Git и ветками в учебном репозитории',
    content: 'Настроил структуру проекта, разобрался с коммитами и подготовил основу для лабораторных работ.',
    category: 'study',
    date: '2026-12-13',
    author: 'Александр Фёдоров'
  },
  {
    id: 2,
    title: 'Семантический HTML5 и аккуратная разметка',
    content: 'Разделил страницу на логические блоки: шапку, основной контент, боковую панель и подвал.',
    category: 'study',
    date: '2026-12-10',
    author: 'Александр Фёдоров'
  },
  {
    id: 3,
    title: 'Сетка и карточки через CSS-переменные',
    content: 'Оформил карточки записей, навигацию и адаптивность для экранов разной ширины.',
    category: 'design',
    date: '2026-12-08',
    author: 'Александр Фёдоров'
  },
  {
    id: 4,
    title: 'Первые шаги в JavaScript: массивы и функции',
    content: 'Вынес записи блога в массив объектов и написал функции сортировки и фильтрации без мутации исходных данных.',
    category: 'js',
    date: '2026-12-12',
    author: 'Александр Фёдоров'
  },
  {
    id: 5,
    title: 'Как не запутаться в папках и путях',
    content: 'Проверяю относительные пути к файлам и слежу, чтобы структура папок оставалась понятной.',
    category: 'notes',
    date: '2026-12-05',
    author: 'Александр Фёдоров'
  }
];

function renderPosts(list) {
  const container = document.getElementById('posts');
  if (!container) {
    return;
  }

  if (!Array.isArray(list) || list.length === 0) {
    container.innerHTML = '<p>Записей нет.</p>';
    return;
  }

  let html = '';
  for (let i = 0; i < list.length; i += 1) {
    const post = list[i];
    html += `
      <article class="post-card">
        <h3>${post.title}</h3>
        <time datetime="${post.date}">${post.date}</time>
        <p>${post.content}</p>
        <small>Категория: ${post.category} | Автор: ${post.author}</small>
      </article>
    `;
  }

  container.innerHTML = html;
}

function sortPostsByDate(list) {
  if (!Array.isArray(list)) {
    return [];
  }

  return [...list].sort((a, b) => b.date.localeCompare(a.date));
}

function filterByCategory(list, category) {
  if (!Array.isArray(list)) {
    return [];
  }

  if (!category) {
    return list;
  }

  return list.filter((post) => post.category === category);
}

document.addEventListener('DOMContentLoaded', () => {
  renderPosts(sortPostsByDate(posts));
});
