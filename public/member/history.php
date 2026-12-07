<?php
/**
 * 會員中心：我的投票紀錄（docs/01 M-06；docs/04 US-14）
 */
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';

$user = require_login();

$polls = polls_all();
$rows = [];
foreach (votes_all() as $vote) {
    if ($vote['user_id'] !== $user['id'] || !isset($polls[$vote['poll_id']])) {
        continue;
    }
    $poll = $polls[$vote['poll_id']];
    $rows[] = [
        'vote' => $vote,
        'poll' => $poll,
        'choices' => option_labels(poll_options($poll['id']), $vote['option_ids']),
        'public' => poll_is_public($poll),
    ];
}
usort($rows, static fn ($a, $b) => strcmp($b['vote']['created_at'], $a['vote']['created_at']));
$pager = paginate($rows, query_int('page', 1), ADMIN_PER_PAGE);
$pageUrl = static fn (int $page): string => url('member/history.php', ['page' => $page > 1 ? $page : null]);

$pageTitle = '我的投票紀錄';
$activeNav = 'member';
require __DIR__ . '/../../includes/templates/header.php';
?>
<div class="container">
  <h1>會員中心</h1>
  <nav class="tabs subnav" aria-label="會員中心選單">
    <a href="<?= e(url('member/history.php')) ?>" aria-current="page">我的投票紀錄</a>
    <a href="<?= e(url('member/profile.php')) ?>">個人資料</a>
  </nav>

  <?php require __DIR__ . '/../../includes/templates/flash.php'; ?>

  <?php if ($pager['items'] === []): ?>
    <div class="card empty">
      <div class="empty-icon" aria-hidden="true">🗳️</div>
      <h2>你還沒有參加過任何投票</h2>
      <p>去看看有哪些投票正在進行吧！</p>
      <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">前往投票列表</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <caption class="visually-hidden">我的投票紀錄</caption>
        <thead>
          <tr><th scope="col">投票</th><th scope="col">我的選擇</th><th scope="col">投票時間</th><th scope="col">狀態</th><th scope="col"><span class="visually-hidden">操作</span></th></tr>
        </thead>
        <tbody>
          <?php foreach ($pager['items'] as $row): ?>
            <?php $poll = $row['poll']; $state = poll_time_state($poll); ?>
            <tr>
              <td class="t-wrap"><?= e($poll['title']) ?><span class="t-sub"><?= e(POLL_MODE_LABELS[$poll['vote_mode']]) ?>・<?= e(POLL_CHOICE_LABELS[$poll['choice_type']]) ?></span></td>
              <td class="t-wrap"><?= e(implode('、', $row['choices'])) ?></td>
              <td><?= e(fmt_dt($row['vote']['created_at'])) ?></td>
              <td>
                <?php if ($row['public']): ?>
                  <span class="badge badge-<?= e($state) ?>"><?= e(POLL_TIME_LABELS[$state]) ?></span>
                <?php else: ?>
                  <span class="badge badge-unpublished">已下架</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($row['public'] && can_view_results($poll, $row['vote'])): ?>
                  <a class="btn btn-ghost btn-sm" href="<?= e(url('result.php', ['id' => $poll['id']])) ?>">看結果</a>
                <?php elseif ($row['public']): ?>
                  <span class="text-muted text-small">結果尚未公布</span>
                <?php else: ?>
                  <span class="text-muted text-small">無法查看</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php require __DIR__ . '/../../includes/templates/pagination.php'; ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/templates/footer.php'; ?>
