
// Фильтрация записей по категориям

const categoryLinks = document.querySelectorAll('#category-list a');
const cards = document.querySelectorAll('article.post');

for (const link of categoryLinks) {
    link.addEventListener('click', function(e) {
        e.preventDefault();

        const category = link.dataset.category;

        for (const card of cards) {
            if (category === '' || card.dataset.category === category) {
                card.hidden = false;
            } else {
                card.hidden = true;
            }
        }
    });
}
