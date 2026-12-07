<?php
/**
 * 共用頁首
 *
 * 使用前可設定：
 *   $pageTitle  頁面標題（空字串時只顯示網站名稱）
 *   $layout     'site'（前台，預設）或 'admin'（後台，含側欄）
 *   $activeNav  目前選單：前台 polls / member / login / register；後台 dashboard / polls / users / logs
 */
declare(strict_types=1);

$layout ??= 'site';
$activeNav ??= '';
$pageTitle ??= '';
$currentUser = current_user();

$siteName = APP_NAME . ($layout === 'admin' ? '後台' : '');
$fullTitle = $pageTitle !== '' ? $pageTitle . ' — ' . $siteName : $siteName;
$navCurrent = static fn (string $key): string => $activeNav === $key ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="zh-Hant-TW">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($fullTitle) ?></title>
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<?php if ($layout === 'admin'): ?>
<body class="admin-body">
  <a class="skip-link" href="#main">跳到主要內容</a>
  <div class="admin-layout">
    <?php require __DIR__ . '/admin_nav.php'; ?>
    <main id="main" class="admin-main">
<?php else: ?>
<body>
  <a class="skip-link" href="#main">跳到主要內容</a>

  <header class="site-header">
    <div class="container">
      <a class="logo" href="<?= e(url('index.php')) ?>"><span class="logo-mark" aria-hidden="true">✓</span><?= e(APP_NAME) ?></a>
      <nav class="nav" aria-label="主選單">
        <a href="<?= e(url('index.php')) ?>"<?= $navCurrent('polls') ?>>投票列表</a>
        <?php if ($currentUser): ?>
          <a href="<?= e(url('member/history.php')) ?>"<?= $navCurrent('member') ?>>會員中心</a>
          <?php if ($currentUser['role'] === 'admin'): ?>
            <a href="<?= e(url('admin/index.php')) ?>">後台管理</a>
          <?php endif; ?>
          <span class="user-name">👤 <?= e($currentUser['display_name']) ?></span>
          <a href="<?= e(logout_url()) ?>">登出</a>
        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>"<?= $navCurrent('login') ?>>登入</a>
          <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>"<?= $navCurrent('register') ?>>註冊</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main id="main" class="site-main">
<?php endif; ?>
