<?php
/**
 * 會員中心：個人資料與修改密碼（docs/01 M-05；docs/04 US-11）
 * 兩個表單共用此頁，以隱藏欄位 form=profile / form=password 區分。
 */
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';

$user = require_login();

$profile = ['display_name' => $user['display_name'], 'email' => $user['email']];
$profileErrors = [];
$passwordErrors = [];

if (is_post()) {
    csrf_verify();

    if (input('form') === 'profile') {
        $profile = ['display_name' => input('display_name'), 'email' => input('email')];
        $profileErrors = validate_profile($profile, $user['id']);
        if (!$profileErrors) {
            user_update($user['id'], $profile);
            flash('success', '個人資料已更新。');
            redirect(url('member/profile.php'));
        }
    } elseif (input('form') === 'password') {
        $in = [
            'current_password' => input_raw('current_password'),
            'new_password' => input_raw('new_password'),
            'new_password_confirm' => input_raw('new_password_confirm'),
        ];
        $passwordErrors = validate_password_change($in, $user);
        if (!$passwordErrors) {
            user_set_password($user['id'], $in['new_password']);
            flash('success', '密碼已更新。');
            redirect(url('member/profile.php'));
        }
    }
}

$pageTitle = '個人資料';
$activeNav = 'member';
require __DIR__ . '/../../includes/templates/header.php';
?>
<div class="container-narrow">
  <h1>會員中心</h1>
  <nav class="tabs subnav" aria-label="會員中心選單">
    <a href="<?= e(url('member/history.php')) ?>">我的投票紀錄</a>
    <a href="<?= e(url('member/profile.php')) ?>" aria-current="page">個人資料</a>
  </nav>

  <?php require __DIR__ . '/../../includes/templates/flash.php'; ?>

  <section class="card">
    <h2 class="section-title">基本資料</h2>
    <form class="form" action="<?= e(url('member/profile.php')) ?>" method="post" data-once novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="form" value="profile">

      <div class="field">
        <label for="username">帳號</label>
        <input type="text" id="username" value="<?= e($user['username']) ?>" readonly aria-describedby="username-hint">
        <span class="hint" id="username-hint">帳號註冊後無法修改</span>
      </div>
      <div class="form-row">
        <div class="field<?= error_class($profileErrors, 'display_name') ?>">
          <label for="display_name">暱稱 <span class="req">*</span></label>
          <input type="text" id="display_name" name="display_name" value="<?= e($profile['display_name']) ?>" required maxlength="50"<?= field_aria($profileErrors, 'display_name') ?>>
          <?= field_error($profileErrors, 'display_name') ?>
        </div>
        <div class="field<?= error_class($profileErrors, 'email') ?>">
          <label for="email">Email <span class="req">*</span></label>
          <input type="email" id="email" name="email" value="<?= e($profile['email']) ?>" required maxlength="191"<?= field_aria($profileErrors, 'email') ?>>
          <?= field_error($profileErrors, 'email') ?>
        </div>
      </div>
      <p class="hint mb-0">註冊時間：<?= e(fmt_dt($user['created_at'], 'Y/m/d')) ?> · 最後登入：<?= e(fmt_dt($user['last_login_at'])) ?></p>
      <div class="form-actions"><button class="btn btn-primary" type="submit">儲存變更</button></div>
    </form>
  </section>

  <section class="card">
    <h2 class="section-title">修改密碼</h2>
    <form class="form" action="<?= e(url('member/profile.php')) ?>" method="post" data-once novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="form" value="password">

      <div class="field<?= error_class($passwordErrors, 'current_password') ?>">
        <label for="current_password">目前密碼 <span class="req">*</span></label>
        <input type="password" id="current_password" name="current_password" autocomplete="current-password" required<?= field_aria($passwordErrors, 'current_password') ?>>
        <?= field_error($passwordErrors, 'current_password') ?>
      </div>
      <div class="form-row">
        <div class="field<?= error_class($passwordErrors, 'new_password') ?>">
          <label for="new_password">新密碼 <span class="req">*</span></label>
          <input type="password" id="new_password" name="new_password" autocomplete="new-password" required minlength="8"<?= field_aria($passwordErrors, 'new_password', 'pw-hint') ?>>
          <?= field_error($passwordErrors, 'new_password') ?>
          <span class="hint" id="pw-hint">至少 8 碼，需同時包含英文與數字</span>
        </div>
        <div class="field<?= error_class($passwordErrors, 'new_password_confirm') ?>">
          <label for="new_password_confirm">確認新密碼 <span class="req">*</span></label>
          <input type="password" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password" required minlength="8"<?= field_aria($passwordErrors, 'new_password_confirm') ?>>
          <?= field_error($passwordErrors, 'new_password_confirm') ?>
        </div>
      </div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">更新密碼</button></div>
    </form>
  </section>
</div>
<?php require __DIR__ . '/../../includes/templates/footer.php'; ?>
