const categories = [
  { value: 'study', label: 'Учёба' },
  { value: 'js', label: 'JavaScript' },
  { value: 'notes', label: 'Заметки' },
  { value: 'life', label: 'Жизнь' }
];

let loadedPosts = [];
let currentCategory = 'all';
let sortDesc = true;

async function loadPosts() {
  const res = await fetch('data/posts.json');
  if (!res.ok) {
    throw new Error('Ошибка загрузки (HTTP ' + res.status + ')');
  }
  return await res.json();
}

function getPostsContainer() {
  return document.getElementById('posts');
}

function showLoading() {
  const container = getPostsContainer();
  if (!container) return;

  container.textContent = '';
  const p = document.createElement('p');
  p.className = 'loading';
  p.textContent = 'Загрузка записей…';
  container.append(p);
}

function showError(msg) {
  const container = getPostsContainer();
  if (!container) return;

  container.textContent = '';
  const p = document.createElement('p');
  p.className = 'error';
  p.textContent = msg || 'Ошибка загрузки';
  container.append(p);
}

function createPostElement(post) {
  const card = document.createElement('article');
  card.className = 'post';

  const h3 = document.createElement('h3');
  h3.textContent = post.title;

  const meta = document.createElement('div');
  meta.className = 'post-meta';

  const timeEl = document.createElement('time');
  timeEl.dateTime = post.date;
  timeEl.textContent = post.date;

  const catEl = document.createElement('span');
  catEl.className = 'post-category';
  catEl.textContent = `Категория: ${post.category}`;

  meta.append(timeEl, catEl);

  if (post.author) {
    const authorEl = document.createElement('span');
    authorEl.className = 'post-author';
    authorEl.textContent = `Автор: ${post.author}`;
    meta.append(authorEl);
  }

  const p = document.createElement('p');
  p.textContent = post.content;

  card.append(h3, meta, p);
  return card;
}

function renderPosts(list) {
  const container = getPostsContainer();
  if (!container) return;

  container.textContent = '';

  if (!Array.isArray(list) || list.length === 0) {
    const empty = document.createElement('p');
    empty.textContent = 'Записей пока нет.';
    container.append(empty);
    return;
  }

  for (const post of list) {
    container.append(createPostElement(post));
  }
}

function filterByCategory(list, category) {
  if (!category || category === 'all') {
    return [...list];
  }
  return list.filter((post) => post.category === category);
}

function sortPostsByDate(list, desc = true) {
  return [...list].sort((a, b) => {
    const diff = new Date(a.date) - new Date(b.date);
    return desc ? -diff : diff;
  });
}

function updateView() {
  const filtered = filterByCategory(loadedPosts, currentCategory);
  const sorted = sortPostsByDate(filtered, sortDesc);
  renderPosts(sorted);
}

function fillCategoryFilter() {
  const select = document.getElementById('category-filter');
  if (!select) return;

  for (const cat of categories) {
    const opt = document.createElement('option');
    opt.value = cat.value;
    opt.textContent = cat.label;
    select.append(opt);
  }

  select.addEventListener('change', (e) => {
    currentCategory = e.target.value;
    updateView();
  });
}

document.addEventListener('DOMContentLoaded', async () => {
  fillCategoryFilter();

  const sortBtn = document.getElementById('sort-date-btn');
  if (sortBtn) {
    sortBtn.addEventListener('click', () => {
      sortDesc = !sortDesc;
      updateView();
    });
  }

  showLoading();

  try {
    loadedPosts = await loadPosts();
    updateView();
  } catch (err) {
    showError(err && err.message ? err.message : 'Ошибка загрузки');
  }
});
