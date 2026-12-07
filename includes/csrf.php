<?php
/**
 * CSRF 保護：所有 POST 表單都要帶 csrf_field()，處理前呼叫 csrf_verify()。
 */
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(mixed $token): bool
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function csrf_verify(): void
{
    // 上傳內容超過 post_max_size 時 PHP 會清空 $_POST，先給出明確的訊息
    if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        abort(413, '上傳內容過大', '檔案總大小超過伺服器限制，請縮小圖片後再試一次。');
    }
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        abort(400, '表單已過期', '請回上一頁重新整理後再送出一次。');
    }
}
