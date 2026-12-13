<?php
/**
 * includes/footer.php — подвал, кнопка «наверх», скрипт с defer.
 * Встроенных <script> нет: адрес API лежит в data-api у <body>, поэтому CSP запрещает inline-скрипты.
 */
?>
  <button type="button" class="to-top btn" data-action="to-top" aria-label="Наверх">↑</button>
  <footer>
    <p>&copy; <?= date('Y') ?> Мой дневник · Автор: Рудольф Алмазов</p>
  </footer>
  <script src="<?= e(url('js/main.js')) ?>" defer></script>
</body>
</html>
