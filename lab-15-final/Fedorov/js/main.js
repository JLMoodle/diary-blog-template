document.addEventListener('DOMContentLoaded', () => {
  const articlesCount = document.querySelectorAll('.main-col article.card').length;
  console.log('Отображено карточек записей:', articlesCount);
});
