// Базовые записи (как в лабе 4)
const basePosts = [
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
  }
];

// Получаем сохраненные записи из localStorage
function getSavedPosts() {
  const saved = localStorage.getItem('diary-blog-user-posts');
  if (saved) {
    return JSON.parse(saved);
  }
  return [];
}

// Объединяем базовые и сохраненные записи
let posts = [...getSavedPosts(), ...basePosts];

// Функция создания карточки через DOM (без innerHTML)
function createPostElement(post) {
  const card = document.createElement('article');
  card.className = 'post';

  const h3 = document.createElement('h3');
  h3.textContent = post.title;
  card.append(h3);

  const dateP = document.createElement('p');
  dateP.className = 'date';
  const timeEl = document.createElement('time');
  timeEl.dateTime = post.date;
  timeEl.textContent = post.date;
  dateP.append('Опубликовано: ', timeEl, ` • ${post.author}`);
  card.append(dateP);

  const p = document.createElement('p');
  p.textContent = post.content;
  card.append(p);

  return card;
}

// Функция отрисовки всех записей
function renderPosts(list) {
  const container = document.getElementById('posts');
  container.innerHTML = ''; // Очищаем контейнер перед отрисовкой

  if (list.length === 0) {
    const empty = document.createElement('p');
    empty.textContent = 'Записей нет.';
    container.append(empty);
    return;
  }

  list.forEach(post => {
    const card = createPostElement(post);
    container.append(card);
  });
}

// --- Работа с формой ---

const form = document.getElementById('post-form');
const titleInput = document.getElementById('title');
const categorySelect = document.getElementById('category');
const contentInput = document.getElementById('content');

// Функция очистки ошибок
function clearErrors() {
  const errors = document.querySelectorAll('.error');
  errors.forEach(err => {
    err.textContent = '';
    err.classList.remove('visible');
  });
  
  const inputs = document.querySelectorAll('.input-error');
  inputs.forEach(input => {
    input.classList.remove('input-error');
  });
}

// Обработчик отправки формы
form.addEventListener('submit', (e) => {
  e.preventDefault(); // Не перезагружать страницу
  clearErrors();

  const title = titleInput.value.trim();
  const category = categorySelect.value;
  const content = contentInput.value.trim();

  let hasErrors = false;

  // Валидация заголовка
  if (title.length < 3) {
    const err = document.getElementById('error-title');
    err.textContent = 'Заголовок должен быть не менее 3 символов';
    err.classList.add('visible');
    titleInput.classList.add('input-error');
    hasErrors = true;
  }

  // Валидация категории
  if (!category) {
    const err = document.getElementById('error-category');
    err.textContent = 'Выберите категорию';
    err.classList.add('visible');
    categorySelect.classList.add('input-error');
    hasErrors = true;
  }

  // Валидация текста
  if (content.length < 20) {
    const err = document.getElementById('error-content');
    err.textContent = 'Текст должен быть не менее 20 символов';
    err.classList.add('visible');
    contentInput.classList.add('input-error');
    hasErrors = true;
  }

  // Если есть ошибки, прерываем выполнение
  if (hasErrors) return;

  // Создаем новую запись
  const newPost = {
    id: Date.now(),
    title: title,
    category: category,
    content: content,
    date: new Date().toISOString().split('T')[0], // Текущая дата в формате YYYY-MM-DD
    author: "Иван"
  };

  // Добавляем в начало массива
  posts.unshift(newPost);

  // Сохраняем в localStorage только добавленные пользователем записи
  const userPosts = getSavedPosts();
  userPosts.unshift(newPost);
  localStorage.setItem('diary-blog-user-posts', JSON.stringify(userPosts));

  // Очищаем форму и перерисовываем список
  form.reset();
  renderPosts(posts);
});

// Первичная отрисовка при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
  renderPosts(posts);
});