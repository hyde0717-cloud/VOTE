<?php
/**
 * 後台：操作紀錄（docs/01 A-11；docs/04 US-29）
 */
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();

$admins = array_filter(users_all(), static fn ($u) => $u['role'] === 'admin');
$adminFilter = query_int('admin');
if (!isset($admins[$adminFilter])) {
    $adminFilter = 0;
}
$actionFilter = query('action');
if (!isset(LOG_ACTIONS[$actionFilter])) {
    $actionFilter = '';
}

$logs = array_values(array_filter(admin_logs_all(), static fn ($log) =>
    ($adminFilter === 0 || $log['admin_id'] === $adminFilter)
    && ($actionFilter === '' || $log['action'] === $actionFilter)));
$pager = paginate($logs, query_int('page', 1), ADMIN_PER_PAGE);
$pageUrl = static fn (int $page): string => url('admin/logs.php', [
    'admin' => $adminFilter ?: null, 'action' => $actionFilter, 'page' => $page > 1 ? $page : null,
]);

$pageTitle = '操作紀錄';
$layout = 'admin';
$activeNav = 'logs';
require __DIR__ . '/../../includes/templates/header.php';
?>
<div class="page-head"><h1>操作紀錄</h1></div>

<?php require __DIR__ . '/../../includes/templates/flash.php'; ?>

<form class="toolbar" action="<?= e(url('admin/logs.php')) ?>" method="get">
  <label class="visually-hidden" for="admin">操作者</label>
  <select id="admin" name="admin">
    <option value="">全部操作者</option>
    <?php foreach ($admins as $a): ?>
      <option value="<?= (int) $a['id'] ?>"<?= selected($adminFilter === $a['id']) ?>><?= e($a['username']) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="visually-hidden" for="action">動作</label>
  <select id="action" name="action">
    <option value="">全部動作</option>
    <?php foreach (LOG_ACTIONS as $key => [$label]): ?>
      <option value="<?= e($key) ?>"<?= selected($actionFilter === $key) ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-ghost" type="submit">篩選</button>
</form>

<?php if ($pager['items'] === []): ?>
  <div class="card empty"><h2>沒有符合條件的紀錄</h2></div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <caption class="visually-hidden">後台操作紀錄</caption>
      <thead>
        <tr><th scope="col">時間</th><th scope="col">操作者</th><th scope="col">動作</th><th scope="col">對象</th><th scope="col">IP</th><th scope="col">詳細內容</th></tr>
      </thead>
      <tbody>
        <?php foreach ($pager['items'] as $log): ?>
          <?php $detailText = log_detail_text($log['detail']); ?>
          <tr>
            <td><?= e(fmt_dt($log['created_at'])) ?></td>
            <td><?= e(log_actor_name($log)) ?></td>
            <td><span class="badge <?= e(log_badge_class($log['action'])) ?>"><?= e(log_action_label($log['action'])) ?></span></td>
            <td class="t-wrap"><?= e(log_target_name($log)) ?></td>
            <td><?= e($log['ip_address']) ?></td>
            <td>
              <?php if ($detailText === ''): ?>
                —
              <?php else: ?>
                <details class="log-detail">
                  <summary>查看變更</summary>
                  <pre><?= e($detailText) ?></pre>
                </details>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php require __DIR__ . '/../../includes/templates/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/templates/footer.php'; ?>
