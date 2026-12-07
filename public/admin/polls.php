<?php
/**
 * 後台：投票管理列表（docs/01 A-02、A-05～A-08；docs/04 US-21、US-22、US-24、US-26）
 * 上架、下架、刪除、複製送到 poll_action.php 處理。
 */
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();

$keyword = query('q');
$status = query('status');
if (!isset(POLL_STATUS_LABELS[$status])) {
    $status = '';
}

$polls = array_filter(polls_all(), static fn ($p) => $p['deleted_at'] === null
    && ($status === '' || $p['status'] === $status)
    && ($keyword === '' || stripos($p['title'], $keyword) !== false));
usort($polls, static fn ($a, $b) => strcmp($b['updated_at'], $a['updated_at']));

$pager = paginate($polls, query_int('page', 1), ADMIN_PER_PAGE);
$pageUrl = static fn (int $page): string => url('admin/polls.php', ['q' => $keyword, 'status' => $status, 'page' => $page > 1 ? $page : null]);

$pageTitle = '投票管理';
$layout = 'admin';
$activeNav = 'polls';
require __DIR__ . '/../../includes/templates/header.php';
?>
<div class="page-head">
  <h1>投票管理</h1>
  <a class="btn btn-primary" href="<?= e(url('admin/poll_edit.php')) ?>">＋ 新增投票</a>
</div>

<?php require __DIR__ . '/../../includes/templates/flash.php'; ?>

<form class="toolbar" action="<?= e(url('admin/polls.php')) ?>" method="get" role="search">
  <label class="visually-hidden" for="q">搜尋標題</label>
  <input type="search" id="q" name="q" value="<?= e($keyword) ?>" placeholder="搜尋標題…">
  <label class="visually-hidden" for="status">狀態</label>
  <select id="status" name="status">
    <option value="">全部狀態</option>
    <?php foreach (POLL_STATUS_LABELS as $key => $label): ?>
      <option value="<?= e($key) ?>"<?= selected($status === $key) ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-ghost" type="submit">篩選</button>
</form>

<?php if ($pager['items'] === []): ?>
  <div class="card empty">
    <div class="empty-icon" aria-hidden="true">🗳️</div>
    <h2>沒有符合條件的投票</h2>
    <a class="btn btn-primary" href="<?= e(url('admin/poll_edit.php')) ?>">＋ 新增投票</a>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <caption class="visually-hidden">投票列表</caption>
      <thead>
        <tr>
          <th scope="col">標題</th><th scope="col">類型</th><th scope="col">狀態</th>
          <th scope="col">投票期間</th><th scope="col" class="t-num">參與</th>
          <th scope="col">最後修改</th><th scope="col">操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pager['items'] as $poll): ?>
          <?php
          $state = poll_time_state($poll);
          $hasVotes = poll_has_votes($poll);
          $optionCount = count(poll_options($poll['id']));
          $choiceText = $poll['choice_type'] === 'multiple' ? "複選（最多 {$poll['max_choices']} 項）" : '單選';
          $editor = user_find((int) ($poll['updated_by'] ?? $poll['created_by']));
          ?>
          <tr>
            <td class="t-wrap"><?= e($poll['title']) ?><span class="t-sub"><?= e($choiceText) ?>・<?= $optionCount ?> 個選項</span></td>
            <td><span class="badge badge-<?= e($poll['vote_mode']) ?>"><?= e(POLL_MODE_LABELS[$poll['vote_mode']]) ?></span></td>
            <td>
              <span class="badge badge-<?= e($poll['status']) ?>"><?= e(POLL_STATUS_LABELS[$poll['status']]) ?></span>
              <?php if ($poll['status'] === 'published'): ?>
                <span class="t-sub<?= $state === 'active' && is_within_hours($poll['end_at'], 24) ? ' is-urgent' : '' ?>"><?= e(POLL_TIME_LABELS[$state]) ?></span>
              <?php endif; ?>
            </td>
            <td><?= e(fmt_dt($poll['start_at'], 'Y/m/d H:i')) ?><span class="t-sub">~ <?= e(fmt_dt($poll['end_at'], 'Y/m/d H:i')) ?></span></td>
            <td class="t-num"><?= number_format($poll['voter_count']) ?></td>
            <td><?= e($editor['username'] ?? '—') ?><span class="t-sub"><?= e(fmt_dt($poll['updated_at'], 'm/d H:i')) ?></span></td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/poll_edit.php', ['id' => $poll['id']])) ?>">編輯</a>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/poll_result.php', ['id' => $poll['id']])) ?>">結果</a>
                <form action="<?= e(url('admin/poll_action.php')) ?>" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $poll['id'] ?>">
                  <?php if ($poll['status'] === 'published'): ?>
                    <button class="btn btn-ghost btn-sm" type="submit" name="action" value="unpublish" data-confirm="下架後前台將無法看到「<?= e($poll['title']) ?>」，確定嗎？">下架</button>
                  <?php else: ?>
                    <button class="btn btn-primary btn-sm" type="submit" name="action" value="publish">上架</button>
                  <?php endif; ?>
                  <button class="btn btn-ghost btn-sm" type="submit" name="action" value="duplicate">複製</button>
                  <?php if ($hasVotes): ?>
                    <button class="btn btn-ghost btn-sm" type="button" disabled title="已有投票紀錄，只能下架">刪除</button>
                  <?php else: ?>
                    <button class="btn btn-ghost btn-sm" type="submit" name="action" value="delete" data-confirm="確定要刪除「<?= e($poll['title']) ?>」嗎？">刪除</button>
                  <?php endif; ?>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php require __DIR__ . '/../../includes/templates/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/templates/footer.php'; ?>
