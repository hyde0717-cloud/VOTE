<?php
/**
 * 會員登入（docs/01 M-02、M-03、M-07；docs/04 US-10）
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// 登入後要回到的頁面：只接受站內路徑
$redirectParam = is_post() ? input('redirect') : query('redirect');
$redirectTo = safe_redirect_path($redirectParam);
$afterLogin = $redirectTo ?? url('index.php');

if (current_user()) {
    redirect($afterLogin);
}

$old = ['account' => ''];
$errors = [];
$formError = null;

if (is_post()) {
    csrf_verify();
    $in = ['account' => input('account'), 'password' => input_raw('password')];
    $old['account'] = $in['account'];
    $errors = validate_login($in);

    if (!$errors) {
        if (login_recent_failures($in['account']) >= LOGIN_MAX_ATTEMPTS) {
            $formError = '嘗試次數過多，請 15 分鐘後再試';
        } else {
            $user = user_find_by_login($in['account']);
            if ($user === null || !user_verify_password($user, $in['password'])) {
                login_attempt_record($in['account'], false);
                $formError = '帳號或密碼錯誤';  // 不透露是帳號還是密碼錯
            } elseif ($user['status'] !== 'active') {
                $formError = '此帳號已停用，如有疑問請聯絡管理者';
            } else {
                login_attempt_record($in['account'], true);
                login_user($user);
                flash('success', '歡迎回來，' . $user['display_name'] . '！');
                redirect($afterLogin);
            }
        }
    }
}

$pageTitle = '會員登入';
$activeNav = 'login';
require __DIR__ . '/../includes/templates/header.php';
?>
<div class="auth-wrap">
  <h1>歡迎回來</h1>
  <p class="auth-lead">登入後即可參加會員限定投票</p>

  <?php if ($redirectTo !== null && !is_post()): ?>
    <div class="alert alert-info">
      <span class="alert-icon" aria-hidden="true">🔒</span>
      <div class="alert-body"><p>請先登入，登入後將自動回到剛才的頁面。</p></div>
    </div>
  <?php endif; ?>
  <?php require __DIR__ . '/../includes/templates/flash.php'; ?>

  <div class="card">
    <form class="form" action="<?= e(url('login.php')) ?>" method="post" data-once novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="redirect" value="<?= e($redirectTo ?? '') ?>">

      <div class="field<?= error_class($errors, 'account') ?>">
        <label for="account">帳號或 Email <span class="req">*</span></label>
        <input type="text" id="account" name="account" value="<?= e($old['account']) ?>" autocomplete="username" required<?= field_aria($errors, 'account') ?>>
        <?= field_error($errors, 'account') ?>
      </div>

      <div class="field<?= error_class($errors, 'password') ?>">
        <label for="password">密碼 <span class="req">*</span></label>
        <input type="password" id="password" name="password" autocomplete="current-password" required<?= field_aria($errors, 'password') ?>>
        <?= field_error($errors, 'password') ?>
      </div>

      <button class="btn btn-primary btn-block" type="submit" data-loading-text="登入中…">登入</button>
    </form>
  </div>

  <p class="auth-foot">還沒有帳號？<a href="<?= e(url('register.php')) ?>">立即註冊</a></p>
</div>
<?php require __DIR__ . '/../includes/templates/footer.php'; ?>
