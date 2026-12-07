<?php
/**
 * 註冊會員（docs/01 M-01；docs/04 US-09）
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect(url('index.php'));
}

$old = ['username' => '', 'email' => '', 'display_name' => ''];
$errors = [];

if (is_post()) {
    csrf_verify();
    $in = [
        'username' => input('username'),
        'email' => input('email'),
        'display_name' => input('display_name'),
        'password' => input_raw('password'),
        'password_confirm' => input_raw('password_confirm'),
    ];
    // 錯誤時保留已填寫的欄位（密碼除外）
    $old = array_intersect_key($in, $old);
    $errors = validate_register($in);

    if (!$errors) {
        $user = user_create($in);
        login_user($user);
        flash('success', '註冊成功，歡迎加入' . APP_NAME . '，' . $user['display_name'] . '！');
        redirect(url('index.php'));
    }
}

$pageTitle = '註冊會員';
$activeNav = 'register';
require __DIR__ . '/../includes/templates/header.php';
?>
<div class="auth-wrap">
  <h1>加入<?= e(APP_NAME) ?></h1>
  <p class="auth-lead">註冊會員，參加一人一票的正式投票</p>

  <?php if ($errors): ?>
    <div class="alert alert-error" role="alert">
      <span class="alert-icon" aria-hidden="true">⚠️</span>
      <div class="alert-body"><p>資料有誤，請依欄位下方的說明修正。</p></div>
    </div>
  <?php endif; ?>

  <div class="card">
    <form class="form" action="<?= e(url('register.php')) ?>" method="post" data-once novalidate>
      <?= csrf_field() ?>

      <div class="field<?= error_class($errors, 'username') ?>">
        <label for="username">帳號 <span class="req">*</span></label>
        <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" autocomplete="username"
               required minlength="4" maxlength="20" pattern="[A-Za-z0-9_]{4,20}"<?= field_aria($errors, 'username', 'username-hint') ?>>
        <?= field_error($errors, 'username') ?>
        <span class="hint" id="username-hint">4–20 個字，限英文、數字與底線</span>
      </div>

      <div class="field<?= error_class($errors, 'email') ?>">
        <label for="email">Email <span class="req">*</span></label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required maxlength="191"<?= field_aria($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?>
      </div>

      <div class="field<?= error_class($errors, 'display_name') ?>">
        <label for="display_name">暱稱 <span class="req">*</span></label>
        <input type="text" id="display_name" name="display_name" value="<?= e($old['display_name']) ?>" autocomplete="nickname" required maxlength="50"<?= field_aria($errors, 'display_name') ?>>
        <?= field_error($errors, 'display_name') ?>
      </div>

      <div class="field<?= error_class($errors, 'password') ?>">
        <label for="password">密碼 <span class="req">*</span></label>
        <input type="password" id="password" name="password" autocomplete="new-password" required minlength="8"<?= field_aria($errors, 'password', 'password-hint') ?>>
        <?= field_error($errors, 'password') ?>
        <span class="hint" id="password-hint">至少 8 碼，需同時包含英文與數字</span>
      </div>

      <div class="field<?= error_class($errors, 'password_confirm') ?>">
        <label for="password_confirm">確認密碼 <span class="req">*</span></label>
        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required minlength="8"<?= field_aria($errors, 'password_confirm') ?>>
        <?= field_error($errors, 'password_confirm') ?>
      </div>

      <button class="btn btn-primary btn-block" type="submit" data-loading-text="註冊中…">註冊</button>
    </form>
  </div>

  <p class="auth-foot">已經有帳號了？<a href="<?= e(url('login.php')) ?>">前往登入</a></p>
</div>
<?php require __DIR__ . '/../includes/templates/footer.php'; ?>
