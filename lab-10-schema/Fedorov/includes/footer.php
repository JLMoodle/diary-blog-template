<?php
$basePath = $basePath ?? '';
$prefix = $basePath === '' ? '' : rtrim($basePath, '/') . '/';
?>
  <footer class="site-footer">
    <div class="container">
      <p>Учебный блог — Лабораторная работа №10 (MySQL: схема БД и PDO)</p>
    </div>
  </footer>
  <script src="<?= e($prefix) ?>js/main.js" defer></script>
</body>
</html>
