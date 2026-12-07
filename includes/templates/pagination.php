<?php
/**
 * 分頁
 *   $pager    paginate() 的結果
 *   $pageUrl  callable(int $page): string
 */
declare(strict_types=1);

if ($pager['pages'] <= 1) {
    return;
}
?>
<nav class="pagination" aria-label="分頁">
  <?php if ($pager['page'] > 1): ?>
    <a href="<?= e($pageUrl($pager['page'] - 1)) ?>" aria-label="上一頁">‹</a>
  <?php endif; ?>
  <?php for ($p = 1; $p <= $pager['pages']; $p++): ?>
    <?php if ($p === $pager['page']): ?>
      <span aria-current="page"><?= $p ?></span>
    <?php else: ?>
      <a href="<?= e($pageUrl($p)) ?>"><?= $p ?></a>
    <?php endif; ?>
  <?php endfor; ?>
  <?php if ($pager['page'] < $pager['pages']): ?>
    <a href="<?= e($pageUrl($pager['page'] + 1)) ?>" aria-label="下一頁">›</a>
  <?php endif; ?>
</nav>
