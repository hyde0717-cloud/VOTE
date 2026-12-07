<?php
/**
 * 後台：會員管理（docs/01 A-10；docs/04 US-28）
 * 停權／啟用、設為／取消管理者；不可變更自己的權限與狀態。
 */
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';

$admin = require_admin();

$keyword = query('q');
$role = query('role');
$status = query('status');
if (!in_array($role, ['', 'member', 'admin'], true)) {
    $role = '';
}
if (!in_array($status, ['', 'active', 'disabled'], true)) {
    $status = '';
}
$listUrl = static fn (array $extra = []): string => url('admin/users.php', ['q' => $keyword, 'role' => $role, 'status' => $status] + $extra);

if (is_post()) {
    csrf_verify();
    $target = user_find(post_int('id'));
    $action = input('action');

    if ($target === null) {
        flash('error', '找不到此會員。');
    } elseif ($target['id'] === $admin['id']) {
        flash('error', '無法變更自己的權限或狀態。');
    } else {
        $name = '「' . $target['username'] . '」';
        $changes = match ($action) {
            'set_admin'  => ['role', 'admin', 'user.role', $name . '已設為管理者。'],
            'set_member' => ['role', 'member', 'user.role', $name . '已取消管理者權限。'],
            'disable'    => ['status', 'disabled', 'user.disable', $name . '已停權，將無法登入與投票。'],
            'enable'     => ['status', 'active', 'user.enable', $name . '已恢復啟用。'],
            default      => null,
        };
        if ($changes === null) {
            flash('error', '不明的操作。');
        } else {
            [$field, $value, $logAction, $message] = $changes;
            if ($target[$field] === $value) {
                flash('info', $name . '的狀態沒有變更。');
            } else {
                user_update($target['id'], [$field => $value]);
                admin_log($admin['id'], $logAction, 'user', $target['id'], ['before' => [$field => $target[$field]], 'after' => [$field => $value]]);
                flash('success', $message);
            }
        }
    }
    redirect($listUrl(['page' => query_int('page', 1) > 1 ? query_int('page', 1) : null]));
}

$users = users_all();
$adminCount = count(array_filter($users, static fn ($u) => $u['role'] === 'admin'));
$filtered = array_filter($users, static fn ($u) =>
    ($role === '' || $u['role'] === $role)
    && ($status === '' || $u['status'] === $status)
    && ($keyword === '' || stripos($u['username'], $keyword) !== false || stripos($u['email'], $keyword) !== false));
usort($filtered, static fn ($a, $b) => $a['id'] <=> $b['id']);
$pager = paginate($filtered, query_int('page', 1), ADMIN_PER_PAGE);
$pageUrl = static fn (int $page): string => $listUrl(['page' => $page > 1 ? $page : null]);

$pageTitle = '會員管理';
$layout = 'admin';
$activeNav = 'users';
require __DIR__ . '/../../includes/templates/header.php';
?>
<div class="page-head">
  <div>
    <h1>會員管理</h1>
    <p class="text-muted">共 <?= count($users) ?> 位會員，其中 <?= $adminCount ?> 位管理者</p>
  </div>
</div>

<?php require __DIR__ . '/../../includes/templates/flash.php'; ?>

<form class="toolbar" action="<?= e(url('admin/users.php')) ?>" method="get" role="search">
  <label class="visually-hidden" for="q">搜尋帳號或 Email</label>
  <input type="search" id="q" name="q" value="<?= e($keyword) ?>" placeholder="搜尋帳號、Email…">
  <label class="visually-hidden" for="role">角色</label>
  <select id="role" name="role">
    <option value="">全部角色</option>
    <option value="member"<?= selected($role === 'member') ?>>會員</option>
    <option value="admin"<?= selected($role === 'admin') ?>>管理者</option>
  </select>
  <label class="visually-hidden" for="ustatus">狀態</label>
  <select id="ustatus" name="status">
    <option value="">全部狀態</option>
    <option value="active"<?= selected($status === 'active') ?>>正常</option>
    <option value="disabled"<?= selected($status === 'disabled') ?>>已停權</option>
  </select>
  <button class="btn btn-ghost" type="submit">篩選</button>
</form>

<?php if ($pager['items'] === []): ?>
  <div class="card empty"><h2>沒有符合條件的會員</h2></div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <caption class="visually-hidden">會員列表</caption>
      <thead>
        <tr>
          <th scope="col">帳號</th><th scope="col">Email</th><th scope="col">角色</th><th scope="col">狀態</th>
          <th scope="col">註冊時間</th><th scope="col">最後登入</th><th scope="col" class="t-num">投票數</th><th scope="col">操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pager['items'] as $u): ?>
          <?php $isSelf = $u['id'] === $admin['id']; ?>
          <tr>
            <td><?= e($u['username']) ?><span class="t-sub"><?= e($u['display_name']) ?><?= $isSelf ? '（你）' : '' ?></span></td>
            <td><?= e($u['email']) ?></td>
            <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-neutral' ?>"><?= $u['role'] === 'admin' ? '管理者' : '會員' ?></span></td>
            <td><span class="badge <?= $u['status'] === 'active' ? 'badge-active' : 'badge-danger' ?>"><?= $u['status'] === 'active' ? '正常' : '已停權' ?></span></td>
            <td><?= e(fmt_dt($u['created_at'], 'Y/m/d')) ?></td>
            <td><?= $u['last_login_at'] ? e(fmt_dt($u['last_login_at'])) : '<span class="text-muted">—</span>' ?></td>
            <td class="t-num"><?= user_vote_count($u['id']) ?></td>
            <td>
              <?php if ($isSelf): ?>
                <span class="text-muted text-small">無法變更自己的權限</span>
              <?php else: ?>
                <form class="actions" action="<?= e($listUrl(['page' => $pager['page'] > 1 ? $pager['page'] : null])) ?>" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <?php if ($u['role'] === 'admin'): ?>
                    <button class="btn btn-ghost btn-sm" type="submit" name="action" value="set_member" data-confirm="確定要取消「<?= e($u['username']) ?>」的管理者權限嗎？">取消管理者</button>
                  <?php elseif ($u['status'] === 'active'): ?>
                    <button class="btn btn-ghost btn-sm" type="submit" name="action" value="set_admin" data-confirm="確定要將「<?= e($u['username']) ?>」設為管理者嗎？">設為管理者</button>
                  <?php endif; ?>
                  <?php if ($u['status'] === 'active'): ?>
                    <button class="btn btn-ghost btn-sm" type="submit" name="action" value="disable" data-confirm="停權後「<?= e($u['username']) ?>」將無法登入與投票，確定嗎？">停權</button>
                  <?php else: ?>
                    <button class="btn btn-ghost btn-sm" type="submit" name="action" value="enable">啟用</button>
                  <?php endif; ?>
                </form>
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
