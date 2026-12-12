<?php
/**
 * includes/footer.php — подвал, кнопка «наверх» и скрипт с defer.
 */
?>
  <button type="button" class="to-top btn" data-action="to-top" aria-label="Наверх">↑</button>
  <footer>
    <p>&copy; <?= date('Y') ?> Мой дневник · Автор: Рудольф Алмазов</p>
  </footer>
  <script>window.DIARY = { api: <?= json_encode(url('api/posts.php')) ?> };</script>
  <script src="<?= e(url('js/main.js')) ?>" defer></script>
</body>
</html>
