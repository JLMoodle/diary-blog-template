<?php
/**
 * includes/footer.php — подвал и закрывающие теги (лаба 7).
 */
?>
  <footer>
    <p>&copy; <?= date('Y') ?> Мой дневник</p>
    <p>Автор: Валентин Монахов</p>
    <p class="dbstat">SQL-запросов на странице: <?= dbQueryCount() ?></p>
    <p class="dbstat" id="metrics" aria-live="off">Замеры JS: считаются…</p>
  </footer>
  <button type="button" id="to-top" class="to-top" hidden aria-label="Наверх">↑</button>
  <script src="/js/validate.js" defer></script>
  <script src="/js/main.js" defer></script>
</body>
</html>
