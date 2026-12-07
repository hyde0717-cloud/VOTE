<?php
/**
 * 投票送出（POST only）— 依 docs/01 4.2 的判斷順序處理。
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// 1. 只接受 POST，並檢查 CSRF Token
if (!is_post()) {
    redirect(url('index.php'));
}
csrf_verify();

// 2. 投票存在、已上架、未刪除
$pollId = post_int('poll_id');
$poll = $pollId > 0 ? poll_find($pollId) : null;
if ($poll === null || !poll_is_public($poll)) {
    abort(404, '找不到此投票', '這個投票可能已下架或不存在。');
}
$pollUrl = url('poll.php', ['id' => $poll['id']]);

// 4. 會員限定投票：必須登入（停權帳號會在 current_user() 被登出）
$user = current_user();
if ($poll['vote_mode'] === 'member' && $user === null) {
    redirect(url('login.php', ['redirect' => $pollUrl]));
}

// 3、5、6. 投票期間、選項、重複投票、同 IP 上限
$result = validate_vote($poll, $_POST['options'] ?? [], $user);
if (!isset($result['_ok'])) {
    $old = array_values(array_filter(
        array_map(static fn ($v) => filter_var($v, FILTER_VALIDATE_INT), (array) ($_POST['options'] ?? [])),
        'is_int'
    ));
    $_SESSION['vote_form'][$poll['id']] = ['errors' => $result, 'old' => $old];
    redirect($pollUrl);
}

// 7. 寫入投票紀錄（正式版在交易內完成，唯一索引衝突時視為已投過，見 docs/03 4.3）
$token = $poll['vote_mode'] === 'guest' ? voter_token() : null;
vote_create($poll['id'], $user['id'] ?? null, $token, $result['_ok']);

flash('success', '投票成功！感謝你的參與。');
$poll = poll_find($poll['id']);
redirect(can_view_results($poll, ['option_ids' => $result['_ok']]) ? url('result.php', ['id' => $poll['id']]) : $pollUrl);
