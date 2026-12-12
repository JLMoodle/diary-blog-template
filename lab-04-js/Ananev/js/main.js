const posts = [
  {
    id: 1,
    title: "Как я начал учить JavaScript",
    content: "Первая неделя прошла тяжело: переменные, функции, области видимости. Но уже через пару дней я написал свой первый калькулятор.",
    category: "study",
    date: "2026-02-10",
    author: "Иван"
  },
  {
    id: 2,
    title: "Моё хобби — плёночная фотография",
    content: "Купил старую «Зенит» на барахолке и впервые проявил плёнку сам. Это магия: ждёшь неделю, а потом видишь кадры.",
    category: "hobby",
    date: "2026-02-05",
    author: "Иван"
  },
  {
    id: 3,
    title: "Технологии в учёбе: заметки в Markdown",
    content: "Перешёл на Markdown для конспектов — и больше не возвращаюсь к Word. Просто, быстро и удобно синхронизировать.",
    category: "tech",
    date: "2026-01-28",
    author: "Иван"
  },
  {
    id: 4,
    title: "Прогулка в парке после сессии",
    content: "Наконец-то сдал все экзамены и выбрался на природу. Погода отличная, голова отдыхает от цифр и формул.",
    category: "life",
    date: "2026-01-20",
    author: "Иван"
  },
  {
    id: 5,
    title: "Секреты Flexbox и Grid",
    content: "Разобрался, когда лучше использовать Flexbox, а когда Grid. Оказывается, их можно комбинировать в одном макете.",
    category: "tech",
    date: "2026-02-12",
    author: "Иван"
  }
];

function sortPostsByDate(list) {
  const copy = [...list];
  return copy.sort((a, b) => {
    if (a.date > b.date) return -1;
    if (a.date < b.date) return 1;
    return 0;
  });
}

function filterByCategory(list, category) {
  if (!category) {
    return list;
  }
  return list.filter(post => post.category === category);
}

function renderPosts(list) {
  const container = document.getElementById('posts');
  
  if (list.length === 0) {
    container.innerHTML = '<p class="empty-message">Записей нет.</p>';
    return;
  }
  
  let html = '';
  
  for (let i = 0; i < list.length; i++) {
    const post = list[i];
    const dateParts = post.date.split('-');
    const formattedDate = `${dateParts[2]}.${dateParts[1]}.${dateParts[0]}`;
    
    html += `
      <article>
        <h3><a href="#">${post.title}</a></h3>
        <p class="date">Опубликовано: <time datetime="${post.date}">${formattedDate}</time> • ${post.author}</p>
        <p>${post.content}</p>
        <a href="#" class="read-more">Читать далее</a>
      </article>
    `;
  }
  
  container.innerHTML = html;
}

document.addEventListener('DOMContentLoaded', () => {
  const sortedPosts = sortPostsByDate(posts);
  renderPosts(sortedPosts);
});