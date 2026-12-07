<?php
/**
 * 後台側欄（由 header.php 在 $layout = 'admin' 時載入）
 */
declare(strict_types=1);

$adminMenu = [
    'dashboard' => ['admin/index.php', '📊', '儀表板'],
    'polls'     => ['admin/polls.php', '🗳️', '投票管理'],
    'users'     => ['admin/users.php', '👥', '會員管理'],
    'logs'      => ['admin/logs.php', '📝', '操作紀錄'],
];
?>
<aside class="sidebar">
  <a class="logo" href="<?= e(url('admin/index.php')) ?>"><span class="logo-mark" aria-hidden="true">✓</span><?= e(APP_NAME) ?><small>後台</small></a>
  <nav aria-label="後台選單">
    <?php foreach ($adminMenu as $key => [$path, $icon, $label]): ?>
      <a href="<?= e(url($path)) ?>"<?= $navCurrent($key) ?>><span aria-hidden="true"><?= $icon ?></span><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="<?= e(url('index.php')) ?>"><span aria-hidden="true">🏠</span>回到前台</a>
  </nav>
  <div class="sidebar-foot">
    管理者：<strong><?= e($currentUser['display_name'] ?? '') ?></strong><br>
    <a href="<?= e(logout_url()) ?>">登出</a>
  </div>
</aside>
