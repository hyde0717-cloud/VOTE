<?php
/**
 * 後台操作紀錄的顯示文字（docs/03 3.7）
 */
declare(strict_types=1);

const LOG_ACTIONS = [
    'poll.create'    => ['建立投票', '📝', 'draft'],
    'poll.update'    => ['修改投票', '✏️', 'guest'],
    'poll.publish'   => ['上架', '🟢', 'published'],
    'poll.unpublish' => ['下架', '🔴', 'unpublished'],
    'poll.delete'    => ['刪除投票', '🗑️', 'danger'],
    'poll.duplicate' => ['複製投票', '📄', 'neutral'],
    'user.disable'   => ['停權會員', '⛔', 'danger'],
    'user.enable'    => ['啟用會員', '✅', 'active'],
    'user.role'      => ['變更角色', '👑', 'admin'],
];

function log_action_label(string $action): string
{
    return LOG_ACTIONS[$action][0] ?? $action;
}

function log_icon(string $action): string
{
    return LOG_ACTIONS[$action][1] ?? '•';
}

function log_badge_class(string $action): string
{
    return 'badge-' . (LOG_ACTIONS[$action][2] ?? 'neutral');
}

function log_actor_name(array $log): string
{
    return user_find($log['admin_id'])['username'] ?? "#{$log['admin_id']}";
}

/** 操作對象，例如「投票 #1 午餐吃什麼？」（已刪除的投票仍顯示標題） */
function log_target_name(array $log): string
{
    if ($log['target_type'] === 'poll') {
        $title = polls_all()[$log['target_id']]['title'] ?? '';
        return trim("投票 #{$log['target_id']} {$title}");
    }
    if ($log['target_type'] === 'user') {
        $name = user_find($log['target_id'])['username'] ?? '';
        return trim("會員 #{$log['target_id']} {$name}");
    }
    return "{$log['target_type']} #{$log['target_id']}";
}

/** detail 的變更前後內容，轉成多行文字 */
function log_detail_text(?array $detail): string
{
    if (!$detail) {
        return '';
    }
    $before = $detail['before'] ?? [];
    $after = $detail['after'] ?? [];
    $lines = [];
    foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $key) {
        $lines[] = $key . ":\n  " . log_value($before[$key] ?? null) . ' → ' . log_value($after[$key] ?? null);
    }
    return implode("\n", $lines);
}

function log_value(mixed $value): string
{
    if ($value === null) {
        return '（空）';
    }
    return is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE);
}
