<?php
/**
 * 登出（docs/01 M-04）。連結帶 CSRF Token，避免被其他網站強迫登出。
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (csrf_check($_GET['token'] ?? null)) {
    logout_user();
    flash('success', '你已登出，歡迎再回來！');
}
redirect(url('index.php'));
