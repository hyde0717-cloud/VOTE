<?php
/**
 * 登入狀態與權限檢查。
 */
declare(strict_types=1);

/** 目前登入的會員；帳號已停權時自動登出（docs/04 US-28） */
function current_user(): ?array
{
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id)) {
        return null;
    }
    $user = user_find($id);
    if ($user === null || $user['status'] !== 'active') {
        logout_user();
        return null;
    }
    return $user;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? null) === 'admin';
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    user_update((int) $user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
}

function logout_user(): void
{
    unset($_SESSION['user_id']);
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }
}

/** 未登入時導向登入頁，登入後回到目前頁面 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        redirect(url('login.php', ['redirect' => $_SERVER['REQUEST_URI'] ?? url('index.php')]));
    }
    return $user;
}

/** 後台頁面：未登入導向登入頁，一般會員顯示 403（docs/04 US-30） */
function require_admin(): array
{
    dev_auto_login();
    $user = require_login();
    if ($user['role'] !== 'admin') {
        abort(403, '您沒有權限', '此頁面僅限管理者使用。');
    }
    return $user;
}

/**
 * 本機練習用：DEV_SKIP_LOGIN 開啟、尚未登入、且連線來自本機時，
 * 自動以 DEV_SKIP_LOGIN_USER_ID 的帳號登入（見 config.php）。
 */
function dev_auto_login(): void
{
    if (!DEV_SKIP_LOGIN || current_user() !== null) {
        return;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
        return;
    }
    $user = user_find(DEV_SKIP_LOGIN_USER_ID);
    if ($user !== null && $user['status'] === 'active') {
        login_user($user);
    }
}

function logout_url(): string
{
    return url('logout.php', ['token' => csrf_token()]);
}
