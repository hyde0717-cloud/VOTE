<?php
/**
 * 後台：上架、下架、刪除、複製（POST only；docs/01 A-05～A-08）
 */
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';

$admin = require_admin();
if (!is_post()) {
    redirect(url('admin/polls.php'));
}
csrf_verify();

$poll = poll_find(post_int('id'));
if ($poll === null) {
    abort(404, '找不到此投票');
}
$title = '「' . $poll['title'] . '」';
$back = url('admin/polls.php');

switch (input('action')) {
    case 'publish':
        // A-05：上架前檢查選項數與時間
        if ($poll['status'] === 'published') {
            flash('info', $title . '已經是上架狀態。');
        } elseif (count(poll_options($poll['id'])) < POLL_MIN_OPTIONS) {
            flash('error', $title . '的選項不足 ' . POLL_MIN_OPTIONS . ' 個，無法上架。');
        } elseif (strtotime($poll['end_at']) <= strtotime($poll['start_at'])) {
            flash('error', $title . '的結束時間早於開始時間，請先修改時間。');
        } elseif (strtotime($poll['end_at']) <= time()) {
            flash('error', $title . '的結束時間已過，請先修改時間。');
        } else {
            poll_update_fields($poll['id'], ['status' => 'published', 'published_at' => date('Y-m-d H:i:s'), 'updated_by' => $admin['id']]);
            admin_log($admin['id'], 'poll.publish', 'poll', $poll['id']);
            flash('success', $title . '已上架。');
        }
        break;

    case 'unpublish':
        // A-06：下架後資料保留，可再上架
        if ($poll['status'] !== 'published') {
            flash('info', $title . '目前不是上架狀態。');
        } else {
            poll_update_fields($poll['id'], ['status' => 'unpublished', 'updated_by' => $admin['id']]);
            admin_log($admin['id'], 'poll.unpublish', 'poll', $poll['id']);
            flash('success', $title . '已下架。');
        }
        break;

    case 'delete':
        // A-07：僅限沒有投票紀錄的投票，採軟刪除
        if (poll_has_votes($poll)) {
            flash('error', $title . '已有投票紀錄，只能下架，無法刪除。');
        } else {
            poll_update_fields($poll['id'], ['deleted_at' => date('Y-m-d H:i:s'), 'updated_by' => $admin['id']]);
            admin_log($admin['id'], 'poll.delete', 'poll', $poll['id']);
            flash('success', $title . '已刪除。');
        }
        break;

    case 'duplicate':
        // A-08：複製設定與選項為新草稿，不複製票數
        $fields = array_intersect_key($poll, array_flip([
            'description', 'vote_mode', 'choice_type', 'max_choices', 'result_visibility', 'guest_ip_limit', 'start_at', 'end_at',
        ]));
        $fields['title'] = '（副本）' . $poll['title'];
        $fields['status'] = 'draft';
        $options = array_map(
            static fn ($o) => ['id' => null, 'label' => $o['label'], 'description' => (string) $o['description']],
            poll_options($poll['id'])
        );
        $newId = poll_save(null, $fields, $options, $admin['id']);
        admin_log($admin['id'], 'poll.duplicate', 'poll', $newId, ['before' => ['來源' => "投票 #{$poll['id']}"], 'after' => ['新草稿' => "投票 #{$newId}"]]);
        flash('success', '已複製為新草稿，請確認內容與投票期間後再上架。');
        $back = url('admin/poll_edit.php', ['id' => $newId]);
        break;

    default:
        flash('error', '不明的操作。');
}

redirect($back);
