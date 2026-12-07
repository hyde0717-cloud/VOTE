<?php
/**
 * 每個頁面第一行 require 的啟動檔：載入設定、啟動 Session、載入共用函式。
 */
declare(strict_types=1);

require __DIR__ . '/config.php';

date_default_timezone_set(APP_TIMEZONE);
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => BASE_URL . '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => $isHttps,
]);
session_start();

require __DIR__ . '/helpers.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/mock.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/polls.php';
require __DIR__ . '/logs.php';
require __DIR__ . '/validation.php';

// 首次造訪即發給免登入投票用的 Cookie 憑證（需在任何輸出之前）
voter_token();
