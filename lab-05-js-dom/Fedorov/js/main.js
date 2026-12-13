const STORAGE_KEY = 'diary-blog-user-posts';

const categories = [
  { value: 'study', label: 'Учёба' },
  { value: 'js', label: 'JavaScript' },
  { value: 'notes', label: 'Заметки' },
  { value: 'life', label: 'Жизнь' }
];

const basePosts = [
  {
    id: 1,
    title: 'DOM вместо строк и innerHTML',
    category: 'js',
    content: 'Создаём карточки через document.createElement и textContent, чтобы безопасно выводить данные пользователя.',
    date: '2026-12-12'
  },
  {
    id: 2,
    title: 'Формы, валидация и localStorage',
    category: 'study',
    content: 'Проверяем поля при отправке формы, подсвечиваем ошибки и сохраняем новые записи в браузере.',
    date: '2026-12-10'
  }
];

function loadUserPosts() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (!raw) return [];
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return [];
  }
}

function saveUserPosts(userPosts) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(userPosts));
}

let userPosts = loadUserPosts();
let posts = [...userPosts, ...basePosts];

function createPostElement(post) {
  const card = document.createElement('article');
  card.className = 'post';

  const h3 = document.createElement('h3');
  h3.textContent = post.title;

  const timeEl = document.createElement('time');
  timeEl.dateTime = post.date;
  timeEl.textContent = post.date;

  const catEl = document.createElement('span');
  catEl.className = 'post-category';
  catEl.textContent = `Категория: ${post.category}`;

  const p = document.createElement('p');
  p.textContent = post.content;

  card.append(h3, timeEl, catEl, p);
  return card;
}

function renderPosts(list = posts) {
  const container = document.getElementById('posts');
  if (!container) return;

  container.textContent = '';

  if (!list.length) {
    const empty = document.createElement('p');
    empty.textContent = 'Записей пока нет.';
    container.append(empty);
    return;
  }

  for (const post of list) {
    container.append(createPostElement(post));
  }
}

function fillCategories() {
  const select = document.getElementById('category');
  if (!select) return;

  for (const cat of categories) {
    const opt = document.createElement('option');
    opt.value = cat.value;
    opt.textContent = cat.label;
    select.append(opt);
  }
}

function clearErrors(form) {
  form.querySelectorAll('.error').forEach((el) => el.classList.remove('error'));
  form.querySelectorAll('.error-msg').forEach((el) => el.remove());
}

function showErrors(form, errors) {
  for (const [fieldName, message] of Object.entries(errors)) {
    const field = form.elements[fieldName];
    if (!field) continue;

    field.classList.add('error');
    const msgEl = document.createElement('p');
    msgEl.className = 'error error-msg';
    msgEl.textContent = message;
    field.insertAdjacentElement('afterend', msgEl);
  }
}

function validateForm(title, category, content) {
  const errors = {};

  if (title.length < 3) {
    errors.title = 'Заголовок должен быть не короче 3 символов';
  }
  if (!category) {
    errors.category = 'Выберите категорию';
  }
  if (content.length < 20) {
    errors.content = 'Текст должен быть не короче 20 символов';
  }

  return errors;
}

document.addEventListener('DOMContentLoaded', () => {
  fillCategories();
  renderPosts(posts);

  const form = document.getElementById('post-form');
  if (!form) return;

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    clearErrors(form);

    const title = form.elements.title.value.trim();
    const category = form.elements.category.value.trim();
    const content = form.elements.content.value.trim();

    const errors = validateForm(title, category, content);
    if (Object.keys(errors).length > 0) {
      showErrors(form, errors);
      return;
    }

    const today = new Date().toISOString().slice(0, 10);
    const newPost = {
      id: Date.now(),
      title,
      category,
      content,
      date: today
    };

    userPosts = [newPost, ...userPosts];
    saveUserPosts(userPosts);
    posts = [newPost, ...posts];

    form.reset();
    renderPosts(posts);
  });
});
