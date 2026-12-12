<?php
/**
 * includes/footer.php — подвал и закрывающие теги (лаба 7).
 */
?>
  <footer>
    <p>&copy; <?= date('Y') ?> Мой дневник</p>
    <p>Автор: Валентин Манахов</p>
    <p class="dbstat">SQL-запросов на странице: <?= dbQueryCount() ?></p>
  </footer>
  <script src="/js/main.js" defer></script>
</body>
</html>
