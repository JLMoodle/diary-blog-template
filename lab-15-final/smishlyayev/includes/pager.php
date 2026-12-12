<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Страницы записей">
    <?php if ($currentPage > 1): ?><a href="<?= e(feedLink($currentPage-1,$q,$category)) ?>">‹ Назад</a><?php endif; ?>
    <?php $last = 0; foreach (array_unique(array_merge([1], range(max(1,$currentPage-1),min($pages,$currentPage+1)), [$pages])) as $n): ?>
        <?php if ($n > $last+1): ?><span>…</span><?php endif; $last=$n; ?>
        <a href="<?= e(feedLink($n,$q,$category)) ?>" <?= $currentPage===$n?'aria-current="page"':'' ?>><?= e($n) ?></a>
    <?php endforeach; ?>
    <?php if ($currentPage < $pages): ?><a href="<?= e(feedLink($currentPage+1,$q,$category)) ?>">Вперёд ›</a><?php endif; ?>
</nav>
<?php endif; ?>
