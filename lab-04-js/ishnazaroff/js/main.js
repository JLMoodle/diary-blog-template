const posts = [
  {
    id: 1,
    title: "Структура данных в JavaScript",
    content: "Вынес записи блога в массив объектов с полями id, title, content, category, date и author.",
    category: "study",
    date: "2026-12-08",
    author: "Ишназаров"
  },
  {
    id: 2,
    title: "Сортировка без мутации исходного списка",
    content: "Копирую массив через spread перед сортировкой по дате, чтобы исходный posts оставался неизменным.",
    category: "tech",
    date: "2026-12-09",
    author: "Ишназаров"
  },
  {
    id: 3,
    title: "Фильтрация записей по категории",
    content: "Написал функцию фильтрации, которая при пустой категории возвращает весь переданный список.",
    category: "study",
    date: "2026-12-10",
    author: "Ишназаров"
  },
  {
    id: 4,
    title: "Проверка пустого массива",
    content: "Добавил ветку условия для пустого списка, чтобы страница выводила понятное сообщение.",
    category: "tech",
    date: "2026-12-11",
    author: "Ишназаров"
  },
  {
    id: 5,
    title: "Итоги рабочей недели над дневником",
    content: "Закрепил работу с Git, разметкой, стилями и функциями обработки данных на клиенте.",
    category: "life",
    date: "2026-12-12",
    author: "Ишназаров"
  }
];

function sortPostsByDate(list) {
  return [...list].sort((a, b) => b.date.localeCompare(a.date));
}

function filterByCategory(list, category) {
  if (!category) {
    return list;
  }
  return list.filter((post) => post.category === category);
}

function renderPosts(list) {
  const container = document.getElementById("posts");
  if (!container) {
    return;
  }
  if (!Array.isArray(list) || list.length === 0) {
    container.innerHTML = "<p>Записей нет.</p>";
    return;
  }

  let html = "";
  for (const post of list) {
    html += `<article><h3>${post.title}</h3><p><time datetime="${post.date}">${post.date}</time> — ${post.author} (${post.category})</p><p>${post.content}</p></article>`;
  }
  container.innerHTML = html;
}

renderPosts(sortPostsByDate(posts));
