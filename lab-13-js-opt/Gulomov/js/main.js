// js/main.js — лаба 13: делегирование, debounce, throttle, DocumentFragment

// Debounce: вызывает функцию, только когда ввод "успокоился"
function debounce(func, wait) {
  let timer;
  return function (...args) {
    clearTimeout(timer);
    timer = setTimeout(() => func.apply(this, args), wait);
  };
}

// Throttle через requestAnimationFrame: не чаще одного раза за кадр
function throttle(func) {
  let waiting = false;
  return function (...args) {
    if (waiting) return;
    waiting = true;
    requestAnimationFrame(() => {
      waiting = false;
      func.apply(this, args);
    });
  };
}

document.addEventListener('DOMContentLoaded', () => {
  const posts = document.getElementById('posts');
  const searchInput = document.getElementById('search-input');
  let requestCount = 0;
  let controller = null;

  // 1. Делегирование: ОДИН обработчик на весь #posts
  if (posts) {
    posts.addEventListener('click', (e) => {
      const target = e.target.closest('[data-action]');
      if (!target || !posts.contains(target)) return;

      if (target.dataset.action === 'delete') {
        if (!confirm('Удалить эту запись?')) e.preventDefault();
      }
    });
  }

  // 2. Загрузка списка с сервера и рендер через DocumentFragment
  async function loadPosts(query) {
    if (controller) controller.abort(); // старый запрос больше не нужен
    controller = new AbortController();

    requestCount++;
    console.log('Запрос №' + requestCount + ': "' + query + '"');

    try {
      const res = await fetch('/posts/index.php?q=' + encodeURIComponent(query), {
        signal: controller.signal,
      });
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');

      const fragment = document.createDocumentFragment();
      fragment.append(...doc.querySelectorAll('#posts > *'));
      posts.replaceChildren(fragment); // одна вставка в DOM
    } catch (err) {
      if (err.name !== 'AbortError') console.error(err);
    }
  }

  // 3. Debounce на поиске: 300 мс
  if (searchInput && posts) {
    searchInput.addEventListener(
      'input',
      debounce(() => loadPosts(searchInput.value.trim()), 300)
    );
  }

  // 4. Throttle на scroll
  window.addEventListener(
    'scroll',
    throttle(() => {
      document.body.classList.toggle('scrolled', window.scrollY > 50);
    })
  );
});