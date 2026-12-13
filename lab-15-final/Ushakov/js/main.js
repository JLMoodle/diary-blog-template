const categories = ['study', 'hobby', 'tech', 'life'];
const STORAGE_KEY = 'diary-blog-user-posts';

let serverPosts = [];
let userPosts = [];
let activeCategory = null;
let searchQuery = '';

function debounce(fn, delay = 300) {
  let timer = null;
  return function (...args) {
    clearTimeout(timer);
    timer = setTimeout(() => fn.apply(this, args), delay);
  };
}

function throttleRAF(fn) {
  let scheduled = false;
  return function (...args) {
    if (scheduled) return;
    scheduled = true;
    requestAnimationFrame(() => {
      fn.apply(this, args);
      scheduled = false;
    });
  };
}

async function loadPosts() {
  const res = await fetch('data/posts.json');
  if (!res.ok) {
    throw new Error('HTTP ' + res.status);
  }
  return await res.json();
}

function showLoading() {
  const container = document.getElementById('posts');
  if (!container) return;
  const p = document.createElement('p');
  p.className = 'loading';
  p.textContent = 'Загрузка записей…';

  container.replaceChildren(p);
}

function showError(msg) {
  const container = document.getElementById('posts');
  if (!container) return;
  const p = document.createElement('p');
  p.className = 'error';
  p.textContent = msg || 'Ошибка загрузки';

  container.replaceChildren(p);
}

function loadUserPosts() {
  const data = localStorage.getItem(STORAGE_KEY);
  return data ? JSON.parse(data) : [];
}

function saveUserPosts(list) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
}

function filterByCategory(list, category) {
  if (!category) return list;
  return list.filter(post => post.category === category);
}

function filterByQuery(list, q) {
  if (!q) return list;
  const normalized = q.toLowerCase();
  return list.filter(post =>
    post.title.toLowerCase().includes(normalized) ||
    post.content.toLowerCase().includes(normalized)
  );
}

function sortPostsByDate(list) {
  return [...list].sort((a, b) => new Date(b.date) - new Date(a.date));
}

function createPostElement(post) {
  const card = document.createElement('article');
  card.className = 'post';

  const h3 = document.createElement('h3');
  h3.textContent = post.title;
  card.append(h3);

  const infoP = document.createElement('p');
  const timeEl = document.createElement('time');
  timeEl.dateTime = post.date;
  timeEl.textContent = post.date;
  infoP.append(timeEl);

  if (post.category) {
    const catSpan = document.createElement('span');
    catSpan.textContent = ` | Категория: ${post.category}`;
    infoP.append(catSpan);
  }

  if (post.author) {
    const authorSpan = document.createElement('span');
    authorSpan.textContent = ` | Автор: ${post.author}`;
    infoP.append(authorSpan);
  }

  card.append(infoP);

  if (post.image) {
    const img = document.createElement('img');
    img.src = post.image;
    img.alt = post.title;
    img.loading = 'lazy';
    card.append(img);
  }

  const p = document.createElement('p');
  p.textContent = post.content;
  card.append(p);

  const actions = document.createElement('div');
  actions.className = 'actions';

  const items = [
    { action: 'view', label: 'Читать' },
    { action: 'edit', label: 'Изменить' },
    { action: 'delete', label: 'Удалить' }
  ];

  items.forEach(({ action, label }) => {
    const link = document.createElement('a');
    link.href = '#';
    link.textContent = label;
    link.dataset.action = action;
    link.dataset.id = String(post.id);
    actions.append(link);
  });

  card.append(actions);
  return card;
}

function renderPosts(list) {
  const container = document.getElementById('posts');
  if (!container) return;

  const fragment = document.createDocumentFragment();

  if (list.length === 0) {
    const empty = document.createElement('p');
    empty.textContent = 'Записей нет. Добавьте первую';
    fragment.append(empty);
    container.replaceChildren(fragment);
    return;
  }

  list.forEach(post => fragment.append(createPostElement(post)));
  container.replaceChildren(fragment);
}

function updateView() {
  const combined = sortPostsByDate([...userPosts, ...serverPosts]);
  const byCategory = filterByCategory(combined, activeCategory);
  const filtered = filterByQuery(byCategory, searchQuery);
  renderPosts(filtered);
}

function setupDelegation() {
  const container = document.getElementById('posts');
  if (!container) return;

  container.addEventListener('click', (e) => {
    const link = e.target.closest('[data-action]');
    if (!link) return;

    e.preventDefault();
    const action = link.dataset.action;
    const id = link.dataset.id;

    if (action === 'view') {
      alert('Просмотр записи ID: ' + id);
    } else if (action === 'edit') {
      alert('Редактирование записи ID: ' + id);
    } else if (action === 'delete') {
      if (confirm('Удалить запись ID ' + id + '?')) {
        userPosts = userPosts.filter(post => String(post.id) !== id);
        serverPosts = serverPosts.filter(post => String(post.id) !== id);
        saveUserPosts(userPosts);
        updateView();
      }
    }
  });
}

function setupSearch() {
  const searchInput = document.getElementById('search-input');
  if (!searchInput) return;

  const handler = debounce((e) => {
    searchQuery = e.target.value.trim();
    updateView();
  }, 300);

  searchInput.addEventListener('input', handler);
}

function setupScrollAndResizeThrottle() {
  const onScroll = throttleRAF(() => {
    console.log('scroll throttled:', window.scrollY);
  });
  const onResize = throttleRAF(() => {
    console.log('resize throttled:', window.innerWidth);
  });

  window.addEventListener('scroll', onScroll);
  window.addEventListener('resize', onResize);
}

function validatePost(data) {
  const errors = {};
  if (data.title.trim().length < 3) errors.title = 'Заголовок — минимум 3 символа';
  if (!data.category) errors.category = 'Выберите категорию';
  if (data.content.trim().length < 20) errors.content = 'Текст — минимум 20 символов';
  return errors;
}

function showErrors(errors) {
  clearErrors();
  for (const field in errors) {
    const inputElement = document.getElementById(field);
    if (inputElement) {
      const errorP = document.createElement('p');
      errorP.className = 'error';
      errorP.textContent = errors[field];
      inputElement.after(errorP);
    }
  }
}

function clearErrors() {
  const errorElements = document.querySelectorAll('.error');
  errorElements.forEach(el => el.remove());
}

const form = document.getElementById('add-post');
const categorySelect = document.getElementById('category');
const sidebar = document.querySelector('aside');

if (categorySelect) {
  categories.forEach(cat => {
    const opt = document.createElement('option');
    opt.value = cat;
    opt.textContent = cat;
    categorySelect.append(opt);
  });
}

const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = String(new Date().getFullYear());

if (sidebar) {
  sidebar.addEventListener('click', (event) => {
    const link = event.target.closest('ul a');
    if (!link) return;

    event.preventDefault();
    const clickedCategory = link.textContent.trim();

    if (activeCategory === clickedCategory) {
      activeCategory = null;
      link.classList.remove('active');
    } else {
      activeCategory = clickedCategory;
      sidebar.querySelectorAll('ul a').forEach(a => a.classList.remove('active'));
      link.classList.add('active');
    }

    updateView();
  });
}

if (form) {
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearErrors();

    const formData = {
      title: document.getElementById('title').value,
      category: document.getElementById('category').value,
      content: document.getElementById('content').value
    };

    const errors = validatePost(formData);
    if (Object.keys(errors).length > 0) {
      showErrors(errors);
      return;
    }

    const newPost = {
      id: Date.now(),
      title: formData.title.trim(),
      category: formData.category,
      content: formData.content.trim(),
      date: new Date().toISOString().split('T')[0],
      author: 'Никита'
    };

    userPosts.unshift(newPost);
    saveUserPosts(userPosts);
    updateView();
    form.reset();
  });
}

async function init() {
  setupDelegation();
  setupSearch();
  setupScrollAndResizeThrottle();

  userPosts = loadUserPosts();
  showLoading();

  try {
    serverPosts = await loadPosts();
    updateView();
  } catch (err) {
    console.error(err);
    showError('Ошибка загрузки');
  }
}

init();