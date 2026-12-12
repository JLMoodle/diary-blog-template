/* ============================================================
   tools/main-naive.js — версия «ДО» оптимизации (только для замеров).
   Намеренно неэффективна: обработчик на каждую кнопку, запрос на каждую
   букву, innerHTML += в цикле, scroll без ограничения частоты.
   Не подключается на сайте; её подменяет tools/measure.py.
   ============================================================ */
const container = document.getElementById('posts-container');
const searchInput = document.getElementById('search-input');
const status = document.getElementById('search-status');

function bindButtons() {
  // обработчик на КАЖДУЮ кнопку каждой карточки
  document.querySelectorAll('#posts-container [data-action]').forEach((btn) => {
    btn.addEventListener('click', (event) => {
      const article = btn.closest('article');
      if (btn.dataset.action === 'toggle') {
        const full = article.querySelector('.full');
        const excerpt = article.querySelector('.excerpt');
        const open = full.hidden;
        full.hidden = !open;
        excerpt.hidden = open;
        btn.textContent = open ? 'Свернуть' : 'Показать полностью';
      } else if (btn.dataset.action === 'delete') {
        if (!window.confirm('Удалить эту запись?')) event.preventDefault();
      }
    });
  });
}

function renderPostsNaive(posts) {
  container.innerHTML = '';
  for (const post of posts) {
    // перерисовка всего контейнера на каждой итерации
    container.innerHTML += `
      <article class="post" data-id="${post.id}">
        <h3><a href="posts/view.php?id=${post.id}">${post.title}</a></h3>
        <time datetime="${post.created_at}">${post.created_at}</time>
        <p class="excerpt">${post.excerpt}</p>
        <p class="full" hidden>${post.content}</p>
        <span class="category">${post.category_name} · ${post.author_name}</span>
        <p class="actions">
          <button type="button" class="btn-small" data-action="toggle" data-id="${post.id}">Показать полностью</button>
          <a href="posts/edit.php?id=${post.id}">Изменить</a>
          <a href="posts/delete.php?id=${post.id}" data-action="delete" data-id="${post.id}">Удалить</a>
        </p>
      </article>`;
  }
  bindButtons(); // innerHTML += стирает старые обработчики, поэтому привязываем заново
}

bindButtons();

// запрос на КАЖДЫЙ введённый символ, без debounce и без отмены
searchInput.addEventListener('input', async () => {
  const query = searchInput.value.trim();
  if (query.length < 3) return;
  const response = await fetch('api/posts.php?q=' + encodeURIComponent(query));
  if (!response.ok) return;
  const data = await response.json();
  renderPostsNaive(data.posts);
  status.hidden = false;
  status.textContent = 'Найдено записей: ' + data.total;
});

// scroll без ограничения частоты
window.addEventListener('scroll', () => {
  const toTop = document.getElementById('to-top');
  if (toTop) toTop.hidden = window.scrollY < 400;
});
