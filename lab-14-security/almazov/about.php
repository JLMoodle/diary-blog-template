<?php
/**
 * about.php — страница «О блоге»: тот же каркас, что и главная, подключается через require.
 */
require __DIR__ . '/includes/functions.php';

$pageTitle = 'О блоге';
$active    = 'about';

require __DIR__ . '/includes/header.php';
?>
  <div class="layout">
    <main>
      <section>
        <h2>Об авторе</h2>
        <p>Меня зовут Рудольф Алмазов, я учусь на направлении «Информационные системы и технологии».
          В этом дневнике я записываю, что узнал на лабораторных, что получилось, а что пока нет.</p>
        <p>Цель блога — вести собственный учебный проект с нуля: от одной HTML-страницы
          до приложения на PHP и MySQL с входом, защитой и оптимизацией.</p>
      </section>
    </main>
    <aside>
      <h2>Стек</h2>
      <ul>
        <li>HTML, CSS, JavaScript</li>
        <li>PHP 8, PDO</li>
        <li>MySQL / MariaDB</li>
      </ul>
    </aside>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
