<?php
/**
 * 錯誤頁（由 abort() 載入）：$errorCode、$errorTitle、$errorMessage
 */
declare(strict_types=1);

$errorIcons = [400 => '⏳', 403 => '🔒', 404 => '🔍', 413 => '📦'];
require __DIR__ . '/header.php';
?>
<div class="container-narrow">
  <div class="card empty">
    <div class="empty-icon" aria-hidden="true"><?= $errorIcons[$errorCode] ?? '⚠️' ?></div>
    <h1><?= e($errorTitle) ?></h1>
    <?php if ($errorMessage !== ''): ?>
      <p><?= e($errorMessage) ?></p>
    <?php endif; ?>
    <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">回到首頁</a>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
