<?php
/**
 * 系統設定
 *
 * 目前為假資料模式（includes/mock.php），尚未連接資料庫。
 * 之後加入資料庫連線設定時，請將本檔加入 .gitignore，並另存一份不含密碼的 config.sample.php。
 */
declare(strict_types=1);

const APP_NAME = '投票趣';

// 網站部署在子目錄時改為 '/子目錄名稱'；使用 php -S 時保持空字串
const BASE_URL = '/VOTE/public';

const APP_TIMEZONE = 'Asia/Taipei';

// 是否在畫面上顯示 PHP 錯誤：開發時 true，正式環境務必改為 false
const APP_DEBUG = true;

// 【僅限本機練習】true 時，未登入進入後台會自動以下方帳號登入，不必輸入密碼。
// 只對 localhost（127.0.0.1 / ::1）連線生效；預設 false，正式環境務必保持 false。
const DEV_SKIP_LOGIN = false;
const DEV_SKIP_LOGIN_USER_ID = 1; // 自動登入的管理者帳號 id（假資料中 1 = admin）

// 列表每頁筆數
const PER_PAGE = 12;
const ADMIN_PER_PAGE = 20;

// 登入保護：15 分鐘內失敗 5 次即暫時鎖定 15 分鐘（docs/01 M-03）
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 900;

// 免登入投票的 Cookie 憑證（docs/01 4.3）
const VOTER_COOKIE = 'vote_token';
const VOTER_COOKIE_DAYS = 365;

// 上傳圖片限制（docs/01 第 7 節）
const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;
const UPLOAD_ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];

// 每個投票的選項數量（docs/01 A-03）
const POLL_MIN_OPTIONS = 2;
const POLL_MAX_OPTIONS = 20;
