async function loadPosts() {
  const res = await fetch("data/posts.json");
  if (!res.ok) {
    throw new Error("Ошибка загрузки");
  }
  return await res.json();
}

function showLoading() {
  const container = document.getElementById("posts");
  if (!container) {
    return;
  }
  container.textContent = "";
  const p = document.createElement("p");
  p.className = "status-loading";
  p.textContent = "Загрузка записей…";
  container.append(p);
}

function showError(msg) {
  const container = document.getElementById("posts");
  if (!container) {
    return;
  }
  container.textContent = "";
  const p = document.createElement("p");
  p.className = "status-error";
  p.textContent = msg || "Ошибка загрузки";
  container.append(p);
}

function sortPostsByDate(list) {
  return [...list].sort((a, b) => b.date.localeCompare(a.date));
}

function filterByCategory(list, category) {
  if (!category) {
    return list;
  }
  return list.filter((post) => post.category === category);
}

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

function renderCategories(list, onSelect) {
  const navList = document.getElementById("categories-list");
  if (!navList) {
    return;
  }
  navList.textContent = "";

  const uniqueCategories = ["", ...new Set(list.map((post) => post.category))];

  for (const category of uniqueCategories) {
    const li = document.createElement("li");
    const link = document.createElement("a");
    link.href = category ? `#${category}` : "#all";
    link.textContent = category ? category : "Все записи";
    link.addEventListener("click", (event) => {
      event.preventDefault();
      onSelect(category);
    });
    li.append(link);
    navList.append(li);
  }
}

async function init() {
  showLoading();
  try {
    const loadedPosts = await loadPosts();
    const sorted = sortPostsByDate(loadedPosts);
    renderCategories(sorted, (selectedCategory) => {
      const filtered = filterByCategory(sorted, selectedCategory);
      renderPosts(filtered);
    });
    renderPosts(sorted);
  } catch (err) {
    showError("Ошибка загрузки");
  }
}

init();
