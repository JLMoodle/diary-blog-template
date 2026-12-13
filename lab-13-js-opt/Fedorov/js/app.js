(() => {
  'use strict';

  const initialPosts = [
    {
      id: 1,
      title: 'Работа с PHP и MySQL',
      body: 'Подключаем базу через PDO, используем подготовленные запросы и экранируем вывод.'
    },
    {
      id: 2,
      title: 'Делегирование событий в DOM',
      body: 'Один обработчик на контейнере #posts обслуживает кнопки всех карточек.'
    },
    {
      id: 3,
      title: 'Debounce для поля поиска',
      body: 'Откладываем перерисовку списка на 300 мс после остановки ввода.'
    },
    {
      id: 4,
      title: 'DocumentFragment и replaceChildren',
      body: 'Собираем узлы в памяти и обновляем контейнер за одну операцию без innerHTML.'
    },
    {
      id: 5,
      title: 'Троттлинг прокрутки через requestAnimationFrame',
      body: 'Обновляем индикатор прокрутки не чаще одного раза за кадр анимации.'
    }
  ];

  const postsContainer = document.getElementById('posts');
  const searchInput = document.getElementById('search');
  const scrollInfo = document.getElementById('scroll-info');
  const actionLog = document.getElementById('action-log');

  function debounce(fn, delayMs) {
    let timerId = null;
    return (...args) => {
      if (timerId !== null) {
        clearTimeout(timerId);
      }
      timerId = setTimeout(() => {
        timerId = null;
        fn(...args);
      }, delayMs);
    };
  }

  function throttleRaf(fn) {
    let scheduled = false;
    return (...args) => {
      if (scheduled) {
        return;
      }
      scheduled = true;
      requestAnimationFrame(() => {
        scheduled = false;
        fn(...args);
      });
    };
  }

  function createCardElement(post) {
    const article = document.createElement('article');
    article.className = 'post-card';
    article.dataset.id = String(post.id);

    const heading = document.createElement('h2');
    heading.textContent = post.title;

    const paragraph = document.createElement('p');
    paragraph.textContent = post.body;

    const actions = document.createElement('div');
    actions.className = 'post-actions';

    const readBtn = document.createElement('button');
    readBtn.type = 'button';
    readBtn.dataset.action = 'read';
    readBtn.textContent = 'Читать';

    const editBtn = document.createElement('button');
    editBtn.type = 'button';
    editBtn.dataset.action = 'edit';
    editBtn.textContent = 'Изменить';

    const deleteBtn = document.createElement('button');
    deleteBtn.type = 'button';
    deleteBtn.dataset.action = 'delete';
    deleteBtn.textContent = 'Удалить';

    actions.append(readBtn, editBtn, deleteBtn);
    article.append(heading, paragraph, actions);

    return article;
  }

  function renderPosts(items) {
    const fragment = document.createDocumentFragment();
    for (const post of items) {
      fragment.appendChild(createCardElement(post));
    }
    postsContainer.replaceChildren(fragment);
  }

  function handleSearchInput(event) {
    const query = event.target.value.trim().toLowerCase();
    if (!query) {
      renderPosts(initialPosts);
      return;
    }

    const filtered = initialPosts.filter(
      (post) =>
        post.title.toLowerCase().includes(query) ||
        post.body.toLowerCase().includes(query)
    );
    renderPosts(filtered);
  }

  postsContainer.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');
    if (!button || !postsContainer.contains(button)) {
      return;
    }

    const card = button.closest('.post-card');
    const postId = card ? card.dataset.id : '';
    const action = button.dataset.action;

    if (actionLog) {
      actionLog.textContent = `Последнее действие: ${action} для записи #${postId}`;
    }
  });

  const debouncedSearch = debounce(handleSearchInput, 300);
  if (searchInput) {
    searchInput.addEventListener('input', debouncedSearch);
  }

  const updateScrollProgress = throttleRaf(() => {
    const docHeight =
      document.documentElement.scrollHeight - window.innerHeight;
    const percent =
      docHeight > 0
        ? Math.min(100, Math.max(0, Math.round((window.scrollY / docHeight) * 100)))
        : 0;

    if (scrollInfo) {
      scrollInfo.textContent = `Прокрутка: ${percent}%`;
    }
  });

  window.addEventListener('scroll', updateScrollProgress, { passive: true });

  renderPosts(initialPosts);
  updateScrollProgress();
})();
