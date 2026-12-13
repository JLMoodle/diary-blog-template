// --- ФУНКЦИИ ОТРИСОВКИ (из лабы 5) ---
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

// Функция сортировки по дате
function sortPostsByDate(list) {
  const copy = [...list];
  return copy.sort((a, b) => {
    if (a.date > b.date) return -1;
    if (a.date < b.date) return 1;
    return 0;
  });
}

// --- НОВОЕ: Состояния загрузки ---
function showLoading() {
  const container = document.getElementById('posts');
  container.innerHTML = '';
  const loading = document.createElement('p');
  loading.textContent = 'Загрузка записей...';
  container.append(loading);
}

function showError(msg) {
  const container = document.getElementById('posts');
  container.innerHTML = '';
  const error = document.createElement('p');
  error.style.color = 'red';
  error.textContent = `Ошибка загрузки: ${msg}`;
  container.append(error);
}

// --- НОВОЕ: Загрузка через fetch ---
async function loadPosts() {
  const res = await fetch('data/posts.json');
  if (!res.ok) {
    throw new Error(`HTTP ${res.status}`);
  }
  return await res.json();
}

// --- Старт приложения ---
document.addEventListener('DOMContentLoaded', async () => {
  showLoading(); // Показываем "Загрузка..."
  
  try {
    // Ждем загрузки данных
    const posts = await loadPosts();
    
    // Сортируем и отрисовываем
    const sortedPosts = sortPostsByDate(posts);
    renderPosts(sortedPosts);

  } catch (err) {
    // Если произошла ошибка (сеть, 404 и т.д.)
    showError(err.message);
  }
});