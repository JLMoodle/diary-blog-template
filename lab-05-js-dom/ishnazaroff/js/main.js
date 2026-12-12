const STORAGE_KEY = "diary-blog-user-posts";

const categories = [
  { value: "study", label: "Учёба" },
  { value: "tech", label: "Технологии" },
  { value: "life", label: "Жизнь" }
];

const posts = [
  {
    id: 1,
    title: "Работа с DOM без innerHTML",
    content: "Создаю узлы через createElement, заполняю textContent и собираю карточки через append.",
    category: "study",
    date: "2026-12-08",
    author: "Ишназаров"
  },
  {
    id: 2,
    title: "Валидация пользовательского ввода",
    content: "Проверяю длину заголовка от трёх символов, длину текста от двадцати и выбор категории.",
    category: "tech",
    date: "2026-12-09",
    author: "Ишназаров"
  },
  {
    id: 3,
    title: "Хранение записей в localStorage",
    content: "Сериализую пользовательские записи в JSON и подмешиваю их к базовым при загрузке страницы.",
    category: "study",
    date: "2026-12-10",
    author: "Ишназаров"
  },
  {
    id: 4,
    title: "Обработка событий формы",
    content: "Использую addEventListener на submit и вызываю preventDefault для отмены перезагрузки.",
    category: "tech",
    date: "2026-12-11",
    author: "Ишназаров"
  },
  {
    id: 5,
    title: "Итоги пятой лабораторной работы",
    content: "Собрал интерактивный интерфейс добавления записей и проверил сохранение после обновления.",
    category: "life",
    date: "2026-12-12",
    author: "Ишназаров"
  }
];

function createPostElement(post) {
  const card = document.createElement("article");
  card.className = "post";

  const h3 = document.createElement("h3");
  h3.textContent = post.title;
  card.append(h3);

  const timeEl = document.createElement("time");
  timeEl.dateTime = post.date;
  timeEl.textContent = post.date;
  card.append(timeEl);

  const meta = document.createElement("p");
  meta.textContent = `${post.author} — ${post.category}`;
  card.append(meta);

  const p = document.createElement("p");
  p.textContent = post.content;
  card.append(p);

  return card;
}

function renderPosts(list) {
  const container = document.getElementById("posts");
  if (!container) {
    return;
  }
  container.textContent = "";

  if (!Array.isArray(list) || list.length === 0) {
    const empty = document.createElement("p");
    empty.textContent = "Записей нет.";
    container.append(empty);
    return;
  }

  for (const post of list) {
    container.append(createPostElement(post));
  }
}

function populateCategories() {
  const select = document.getElementById("post-category");
  const listEl = document.getElementById("sidebar-categories");

  for (const cat of categories) {
    if (select) {
      const option = document.createElement("option");
      option.value = cat.value;
      option.textContent = cat.label;
      select.append(option);
    }
    if (listEl) {
      const li = document.createElement("li");
      li.textContent = cat.label;
      listEl.append(li);
    }
  }
}

function loadUserPosts() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (!raw) {
      return [];
    }
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? parsed : [];
  } catch (e) {
    return [];
  }
}

function saveUserPosts(userPosts) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(userPosts));
}

function clearErrors() {
  for (const id of ["title-error", "category-error", "content-error"]) {
    const el = document.getElementById(id);
    if (el) {
      el.textContent = "";
    }
  }
}

function showErrors(errors) {
  clearErrors();
  if (errors.title) {
    const el = document.getElementById("title-error");
    if (el) el.textContent = errors.title;
  }
  if (errors.category) {
    const el = document.getElementById("category-error");
    if (el) el.textContent = errors.category;
  }
  if (errors.content) {
    const el = document.getElementById("content-error");
    if (el) el.textContent = errors.content;
  }
}

function initForm() {
  const form = document.getElementById("post-form");
  if (!form) {
    return;
  }

  form.addEventListener("submit", (event) => {
    event.preventDefault();

    const titleInput = document.getElementById("post-title");
    const categorySelect = document.getElementById("post-category");
    const contentTextarea = document.getElementById("post-content");

    const title = titleInput ? titleInput.value.trim() : "";
    const category = categorySelect ? categorySelect.value.trim() : "";
    const content = contentTextarea ? contentTextarea.value.trim() : "";

    const errors = {};
    if (title.length < 3) {
      errors.title = "Заголовок должен содержать не менее 3 символов.";
    }
    if (!category) {
      errors.category = "Выберите категорию.";
    }
    if (content.length < 20) {
      errors.content = "Текст записи должен содержать не менее 20 символов.";
    }

    if (Object.keys(errors).length > 0) {
      showErrors(errors);
      return;
    }

    clearErrors();

    const newPost = {
      id: Date.now(),
      title,
      content,
      category,
      date: new Date().toISOString().slice(0, 10),
      author: "Ишназаров"
    };

    posts.unshift(newPost);

    const userPosts = loadUserPosts();
    userPosts.unshift(newPost);
    saveUserPosts(userPosts);

    form.reset();
    renderPosts(posts);
  });
}

const savedPosts = loadUserPosts();
if (savedPosts.length > 0) {
  posts.unshift(...savedPosts);
}

populateCategories();
renderPosts(posts);
initForm();
