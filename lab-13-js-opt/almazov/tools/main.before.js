/**
 * tools/main.before.js — НАИВНАЯ версия «до оптимизации». Нужна только для измерений (tools/measure.js).
 * Антипаттерны: обработчик на каждую кнопку, поиск на каждую букву, innerHTML += в цикле.
 */
(function () {
  const container = document.getElementById('posts-container');
  const searchInput = document.getElementById('search-input');
  const toTop = document.querySelector('[data-action="to-top"]');

  function attachButtons() {
    container.querySelectorAll('[data-action]').forEach((button) => {
      button.addEventListener('click', () => {
        const card = button.closest('.post');
        const text = card.querySelector('.excerpt');
        if (button.dataset.action === 'expand') text.textContent = text.dataset.full;
      });
    });
  }

  function renderPosts(posts) {
    container.innerHTML = '';
    for (const post of posts) {
      // каждая итерация парсит и перерисовывает ВЕСЬ контейнер заново
      container.innerHTML += `<article class="post"><img class="cover" src="${post.cover}" alt="" width="72" height="72">
        <span class="badge">${post.category}</span><h3><a href="${post.view_url}">${post.title}</a></h3>
        <time datetime="${post.date}">${post.date_label} · ${post.author}</time>
        <p class="excerpt" data-full="${post.content}">${post.excerpt}</p>
        <div class="post-actions"><a class="btn" href="${post.view_url}">Читать</a>
        <a class="btn btn-light" href="${post.edit_url}">Изменить</a><a class="btn btn-danger" href="${post.delete_url}">Удалить</a>
        <button type="button" class="btn btn-light" data-action="expand">Развернуть</button>
        <button type="button" class="btn btn-light" data-action="copy-link" data-href="${post.view_url}">Копировать ссылку</button></div></article>`;
    }
    attachButtons();               // после innerHTML обработчики пришлось навешивать заново
  }

  attachButtons();

  searchInput.addEventListener('input', async () => {       // без debounce: запрос на каждую букву
    const response = await fetch(`${window.DIARY.api}?q=${encodeURIComponent(searchInput.value.trim())}`);
    renderPosts((await response.json()).posts);
  });

  window.addEventListener('scroll', () => {                  // без throttle: пересчёт на каждое событие
    toTop.classList.toggle('visible', window.scrollY > 400);
  });
})();
