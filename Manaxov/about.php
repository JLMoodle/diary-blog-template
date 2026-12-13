<?php
/**
 * about.php — страница «О блоге»: тот же каркас через общие includes.
 */

require __DIR__ . '/includes/functions.php';

$pageTitle  = 'О блоге';
$activePage = 'about';
require __DIR__ . '/includes/header.php';
?>
  <div class="layout layout-single">
    <main>
      <section class="card">
        <h2>Об авторе</h2>
        <p>
          Меня зовут Валентин Манахов. Я студент группы 8-24 направления
          «Информационные системы и технологии». Учусь программировать,
          играю в шахматы и люблю путешествовать по Узбекистану.
        </p>
        <address>
          Автор: Валентин Манахов, группа 8-24 ИСиТ<br>
          Город: Ташкент
        </address>

        <h2>Цель блога</h2>
        <p>Блог нужен, чтобы закрепить знания по веб-разработке. Здесь я пишу о:</p>
        <ul>
          <?php foreach (getCategories() as $label): ?>
            <li><?= e($label) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
    </main>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
