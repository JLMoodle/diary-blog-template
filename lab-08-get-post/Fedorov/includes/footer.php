<?php
$basePath = $basePath ?? '';
$assetPrefix = $basePath === '' ? '' : rtrim($basePath, '/') . '/';
?>
  <footer class="site-footer">
    <div class="container">
      <p>Учебный блог — Лабораторная работа №8 (GET и POST)</p>
    </div>
  </footer>
  <script src="<?= e($assetPrefix) ?>js/main.js" defer></script>
</body>
</html>
