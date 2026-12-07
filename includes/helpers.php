<?php
/**
 * 共用小工具：輸出跳脫、網址、轉址、讀取輸入、Flash 訊息、日期格式、表單錯誤顯示。
 */
declare(strict_types=1);

/** HTML 輸出跳脫，所有動態內容輸出前都要經過 e()。 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 產生站內網址，例如 url('poll.php', ['id' => 1]) → /poll.php?id=1 */
function url(string $path = '', array $query = []): string
{
    $url = BASE_URL . '/' . ltrim($path, '/');
    $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
    return $query ? $url . '?' . http_build_query($query) : $url;
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** 完整網址（分享連結用） */
function absolute_url(string $path, array $query = []): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . url($path, $query);
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/**
 * 只允許站內路徑的轉址目標，避免開放重新導向（docs/01 第 7 節）。
 * 必須以 / 開頭，且不可為 //（其他網域）或含反斜線、控制字元。
 */
function safe_redirect_path(string $path): ?string
{
    if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
        return null;
    }
    if (str_contains($path, '\\') || preg_match('/[\x00-\x1F\x7F]/', $path)) {
        return null;
    }
    return $path;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** 讀取 POST 字串欄位（去除前後空白；非字串時回傳預設值） */
function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** 讀取 POST 密碼欄位（不去除空白） */
function input_raw(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

/** 讀取 POST 陣列欄位，例如 option_label[] */
function input_list(string $key): array
{
    $value = $_POST[$key] ?? [];
    if (!is_array($value)) {
        return [];
    }
    return array_values(array_map(static fn ($v) => is_string($v) ? trim($v) : '', $value));
}

function query(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function query_int(string $key, int $default = 0): int
{
    $value = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
    return is_int($value) ? $value : $default;
}

function post_int(string $key, int $default = 0): int
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    return is_int($value) ? $value : $default;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/* ---------- Flash 訊息：存在 Session，顯示一次即清除 ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ---------- 字串（不依賴 mbstring，Windows 預設未啟用） ---------- */

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : (int) preg_match_all('/./us', $value);
}

function first_char(string $value): string
{
    return preg_match('/^./us', $value, $m) ? $m[0] : '';
}

/* ---------- 日期 ---------- */

function fmt_dt(?string $datetime, string $format = 'Y/m/d H:i'): string
{
    return $datetime ? date($format, strtotime($datetime)) : '';
}

/** <input type="datetime-local"> 使用的格式 */
function to_datetime_local(?string $datetime): string
{
    return $datetime ? date('Y-m-d\TH:i', strtotime($datetime)) : '';
}

/** 解析 datetime-local 字串，格式錯誤或日期不存在時回傳 null */
function parse_datetime_local(string $value): ?DateTimeImmutable
{
    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s'] as $format) {
        $dt = DateTimeImmutable::createFromFormat('!' . $format, $value);
        if ($dt && $dt->format($format) === $value) {
            return $dt;
        }
    }
    return null;
}

/** 剩餘時間文字，例如「剩 6 天」「剩 5 小時 20 分」 */
function remaining_text(string $end): string
{
    $diff = strtotime($end) - time();
    if ($diff <= 0) {
        return '已截止';
    }
    $mins = intdiv($diff, 60);
    $days = intdiv($mins, 1440);
    $hours = intdiv($mins % 1440, 60);
    if ($days > 0) {
        return "剩 {$days} 天";
    }
    if ($hours > 0) {
        return "剩 {$hours} 小時 " . ($mins % 60) . ' 分';
    }
    return "剩 {$mins} 分鐘";
}

function is_within_hours(string $end, int $hours): bool
{
    $diff = strtotime($end) - time();
    return $diff > 0 && $diff < $hours * 3600;
}

/* ---------- 表單錯誤顯示（錯誤陣列以欄位名稱為 key） ---------- */

/** 欄位下方的錯誤訊息 */
function field_error(array $errors, string $key): string
{
    if (!isset($errors[$key])) {
        return '';
    }
    return '<span class="field-error" id="' . e(error_id($key)) . '">' . e($errors[$key]) . '</span>';
}

/** 有錯誤時加在 .field 上的 class */
function error_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' has-error' : '';
}

/** 輸入框的 aria 屬性：有錯誤時標示 invalid，並連結錯誤與說明文字 */
function field_aria(array $errors, string $key, ?string $hintId = null): string
{
    $ids = [];
    if (isset($errors[$key])) {
        $ids[] = error_id($key);
    }
    if ($hintId !== null) {
        $ids[] = $hintId;
    }
    $attr = isset($errors[$key]) ? ' aria-invalid="true"' : '';
    return $ids ? $attr . ' aria-describedby="' . e(implode(' ', $ids)) . '"' : $attr;
}

function error_id(string $key): string
{
    return 'err-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $key);
}

function checked(bool $condition): string
{
    return $condition ? ' checked' : '';
}

function selected(bool $condition): string
{
    return $condition ? ' selected' : '';
}

/* ---------- 分頁 ---------- */

function paginate(array $items, int $page, int $perPage): array
{
    $total = count($items);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return [
        'items' => array_slice($items, ($page - 1) * $perPage, $perPage),
        'page'  => $page,
        'pages' => $pages,
        'total' => $total,
    ];
}

/* ---------- 錯誤頁 ---------- */

function abort(int $code, string $title, string $message = ''): never
{
    http_response_code($code);
    $pageTitle = $title;
    $errorCode = $code;
    $errorTitle = $title;
    $errorMessage = $message;
    require __DIR__ . '/templates/error.php';
    exit;
}
