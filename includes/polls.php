<?php
/**
 * 投票的業務規則（docs/01 第 4 節）：時間狀態、結果公開、投票者識別、結果計算。
 */
declare(strict_types=1);

const POLL_MODE_LABELS = ['guest' => '免登入', 'member' => '🔒 會員限定'];
const POLL_CHOICE_LABELS = ['single' => '單選', 'multiple' => '複選'];
const POLL_STATUS_LABELS = ['draft' => '草稿', 'published' => '上架中', 'unpublished' => '已下架'];
const POLL_TIME_LABELS = ['upcoming' => '即將開始', 'active' => '進行中', 'ended' => '已結束'];
const POLL_VISIBILITY_LABELS = [
    'after_vote' => '投票後才可查看',
    'always'     => '隨時公開',
    'after_end'  => '投票結束後公布',
    'admin_only' => '僅管理者可看',
];
const CHART_COLORS = ['#4F46E5', '#0EA5E9', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899', '#64748B'];
const COVER_GRADIENTS = [
    ['#F59E0B', '#EF4444'], ['#10B981', '#0EA5E9'], ['#8B5CF6', '#EC4899'], ['#4F46E5', '#8B5CF6'],
    ['#0EA5E9', '#10B981'], ['#64748B', '#94A3B8'], ['#EF4444', '#F59E0B'], ['#4F46E5', '#0EA5E9'],
];

/** 時間狀態：upcoming / active / ended */
function poll_time_state(array $poll): string
{
    $now = time();
    if ($now < strtotime($poll['start_at'])) {
        return 'upcoming';
    }
    return $now < strtotime($poll['end_at']) ? 'active' : 'ended';
}

/** 前台是否可見：已上架且未刪除 */
function poll_is_public(array $poll): bool
{
    return $poll['status'] === 'published' && $poll['deleted_at'] === null;
}

function poll_has_votes(array $poll): bool
{
    return $poll['voter_count'] > 0;
}

/** 前台的投票列表（依頁籤、關鍵字、類型篩選） */
function poll_list(string $tab, string $keyword = '', string $mode = ''): array
{
    $polls = array_filter(polls_all(), static function (array $p) use ($tab, $keyword, $mode): bool {
        return poll_is_public($p)
            && poll_time_state($p) === $tab
            && ($mode === '' || $p['vote_mode'] === $mode)
            && ($keyword === '' || stripos($p['title'], $keyword) !== false);
    });
    usort($polls, match ($tab) {
        'upcoming' => static fn ($a, $b) => strcmp($a['start_at'], $b['start_at']),
        'ended'    => static fn ($a, $b) => strcmp($b['end_at'], $a['end_at']),
        default    => static fn ($a, $b) => strcmp($a['end_at'], $b['end_at']),
    });
    return $polls;
}

function cover_gradient(int $pollId): array
{
    return COVER_GRADIENTS[$pollId % count(COVER_GRADIENTS)];
}

/** 免登入投票的 Cookie 憑證：64 字元隨機字串，HttpOnly、SameSite=Lax、效期 1 年 */
function voter_token(): string
{
    static $token = null;
    if ($token !== null) {
        return $token;
    }
    $cookie = $_COOKIE[VOTER_COOKIE] ?? '';
    if (is_string($cookie) && preg_match('/^[a-f0-9]{64}$/', $cookie)) {
        return $token = $cookie;
    }
    $token = bin2hex(random_bytes(32));
    if (!headers_sent()) {
        setcookie(VOTER_COOKIE, $token, [
            'expires'  => time() + VOTER_COOKIE_DAYS * 86400,
            'path'     => BASE_URL . '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
    }
    return $token;
}

/**
 * 目前使用者在此投票的投票紀錄（沒有則為 null）。
 * 會員限定投票只看 user_id；免登入投票同時比對 Cookie 憑證（docs/03 3.4 寫入規則）。
 */
function current_vote(array $poll): ?array
{
    $user = current_user();
    $token = $poll['vote_mode'] === 'guest' ? voter_token() : null;
    if ($user === null && $token === null) {
        return null;
    }
    return vote_find_for($poll['id'], $user['id'] ?? null, $token);
}

/** 結果是否可看（docs/01 4.4） */
function can_view_results(array $poll, ?array $vote): bool
{
    if (is_admin()) {
        return true;
    }
    $ended = poll_time_state($poll) === 'ended';
    return match ($poll['result_visibility']) {
        'always'     => true,
        'after_vote' => $vote !== null || $ended,
        'after_end'  => $ended,
        default      => false,
    };
}

/** 結果計算：各選項票數、百分比（小數一位）、最高票標示、圖表顏色 */
function poll_results(array $poll): array
{
    $options = poll_options($poll['id']);
    $total = array_sum(array_column($options, 'vote_count'));
    $max = $options ? max(array_column($options, 'vote_count')) : 0;
    foreach ($options as $i => &$opt) {
        $opt['pct'] = $total > 0 ? round($opt['vote_count'] * 100 / $total, 1) : 0.0;
        $opt['is_top'] = $max > 0 && $opt['vote_count'] === $max;
        $opt['color'] = CHART_COLORS[$i % count(CHART_COLORS)];
    }
    unset($opt);
    return ['options' => $options, 'total' => $total, 'voters' => $poll['voter_count']];
}

/** 圓餅圖的 conic-gradient 色段 */
function pie_gradient(array $results): string
{
    if ($results['total'] === 0) {
        return 'conic-gradient(var(--color-border) 0 100%)';
    }
    $stops = [];
    $from = 0.0;
    foreach ($results['options'] as $opt) {
        $to = $from + $opt['vote_count'] * 100 / $results['total'];
        $stops[] = sprintf('%s %.2f%% %.2f%%', $opt['color'], $from, $to);
        $from = $to;
    }
    return 'conic-gradient(' . implode(', ', $stops) . ')';
}

/** 選項 id → 文字 */
function option_labels(array $options, array $ids): array
{
    $map = array_column($options, 'label', 'id');
    return array_values(array_filter(array_map(static fn ($id) => $map[$id] ?? null, $ids)));
}

function format_pct(float $pct): string
{
    return number_format($pct, 1) . '%';
}
