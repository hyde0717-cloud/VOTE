<?php
/**
 * 後台儀表板（docs/01 A-01；docs/04 US-27）
 */
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';

$admin = require_admin();

$polls = array_filter(polls_all(), static fn ($p) => $p['deleted_at'] === null);
$published = array_filter($polls, 'poll_is_public');
$activeCount = count(array_filter($published, static fn ($p) => poll_time_state($p) === 'active'));
$upcomingCount = count(array_filter($published, static fn ($p) => poll_time_state($p) === 'upcoming'));
$draftCount = count(array_filter($polls, static fn ($p) => $p['status'] === 'draft'));

$users = users_all();
$weekAgo = strtotime('-7 days');
$newUsers = count(array_filter($users, static fn ($u) => strtotime($u['created_at']) >= $weekAgo));

// 5 天內即將截止
$endingSoon = array_filter($published, static fn ($p) => poll_time_state($p) === 'active' && is_within_hours($p['end_at'], 5 * 24));
usort($endingSoon, static fn ($a, $b) => strcmp($a['end_at'], $b['end_at']));

$recentLogs = array_slice(admin_logs_all(), 0, 5);

$pageTitle = '儀表板';
$layout = 'admin';
$activeNav = 'dashboard';
require __DIR__ . '/../../includes/templates/header.php';
?>
<div class="page-head">
  <div>
    <h1>儀表板</h1>
    <p class="text-muted">你好，<?= e($admin['display_name']) ?>！今天是 <?= e(date('Y/m/d')) ?></p>
  </div>
  <a class="btn btn-primary" href="<?= e(url('admin/poll_edit.php')) ?>">＋ 新增投票</a>
</div>

<?php require __DIR__ . '/../../includes/templates/flash.php'; ?>

<div class="stat-grid">
  <div class="stat"><div class="stat-label">進行中的投票</div><div class="stat-value"><?= $activeCount ?></div><div class="stat-note">另有 <?= $upcomingCount ?> 筆即將開始</div></div>
  <div class="stat"><div class="stat-label">草稿</div><div class="stat-value"><?= $draftCount ?></div><div class="stat-note">尚未上架</div></div>
  <div class="stat"><div class="stat-label">會員總數</div><div class="stat-value"><?= count($users) ?></div><div class="stat-note">本週新增 <?= $newUsers ?> 人</div></div>
  <div class="stat"><div class="stat-label">今日投票數</div><div class="stat-value"><?= number_format(today_vote_count()) ?></div><div class="stat-note">所有投票合計</div></div>
</div>

<div class="grid-2">
  <section class="card">
    <h2 class="section-title">即將截止（5 天內）</h2>
    <?php if ($endingSoon === []): ?>
      <p class="text-muted mb-0">5 天內沒有即將截止的投票。</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th scope="col">投票</th><th scope="col">截止時間</th><th scope="col" class="t-num">參與</th></tr></thead>
          <tbody>
            <?php foreach ($endingSoon as $poll): ?>
              <tr>
                <td><a href="<?= e(url('admin/poll_result.php', ['id' => $poll['id']])) ?>"><?= e($poll['title']) ?></a></td>
                <td<?= is_within_hours($poll['end_at'], 24) ? ' class="is-urgent"' : '' ?>><?= e(fmt_dt($poll['end_at'], 'm/d H:i')) ?></td>
                <td class="t-num"><?= number_format($poll['voter_count']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2 class="section-title">最近活動</h2>
    <ul class="activity">
      <?php foreach ($recentLogs as $log): ?>
        <li>
          <span aria-hidden="true"><?= log_icon($log['action']) ?></span>
          <span><?= e(log_actor_name($log)) ?> <?= e(log_action_label($log['action'])) ?>：<?= e(log_target_name($log)) ?></span>
          <time datetime="<?= e(date('c', strtotime($log['created_at']))) ?>"><?= e(fmt_dt($log['created_at'], 'm/d H:i')) ?></time>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="mb-0 mt-6"><a href="<?= e(url('admin/logs.php')) ?>">查看全部操作紀錄 →</a></p>
  </section>
</div>
<?php require __DIR__ . '/../../includes/templates/footer.php'; ?>
