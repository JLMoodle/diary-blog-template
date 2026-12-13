<?php
$basePath = $basePath ?? '';
$prefix = $basePath === '' ? '' : rtrim($basePath, '/') . '/';
?>
  <footer class="site-footer">
    <div class="container">
      <p>Мой дневник — итоговый проект (лаба 15)</p>
    </div>
  </footer>
  <script src="<?= e($prefix) ?>js/main.js" defer></script>
</body>
</html>
