<?php
/**
 * 首頁：投票列表（docs/01 V-01、V-02；docs/04 US-01～US-03）
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$tabs = ['active' => '進行中', 'upcoming' => '即將開始', 'ended' => '已結束'];
$tab = query('tab', 'active');
if (!isset($tabs[$tab])) {
    $tab = 'active';
}
$keyword = query('q');
$mode = query('mode');
if (!isset(POLL_MODE_LABELS[$mode])) {
    $mode = '';
}

$counts = [];
foreach (array_keys($tabs) as $key) {
    $counts[$key] = count(poll_list($key, $keyword, $mode));
}
$pager = paginate(poll_list($tab, $keyword, $mode), query_int('page', 1), PER_PAGE);
$pageUrl = static fn (int $page): string => url('index.php', ['tab' => $tab, 'q' => $keyword, 'mode' => $mode, 'page' => $page > 1 ? $page : null]);

$pageTitle = '';
$activeNav = 'polls';
require __DIR__ . '/../includes/templates/header.php';
?>
<section class="hero">
  <div class="container">
    <h1>一起來表達你的意見！</h1>
    <p>選一個有興趣的題目，投下你寶貴的一票。</p>
    <form class="search-form" action="<?= e(url('index.php')) ?>" method="get" role="search">
      <input type="hidden" name="tab" value="<?= e($tab) ?>">
      <label class="visually-hidden" for="q">搜尋投票</label>
      <input type="search" id="q" name="q" value="<?= e($keyword) ?>" placeholder="搜尋投票標題…" maxlength="150">
      <label class="visually-hidden" for="mode">投票類型</label>
      <select id="mode" name="mode">
        <option value="">全部類型</option>
        <option value="guest"<?= selected($mode === 'guest') ?>>免登入</option>
        <option value="member"<?= selected($mode === 'member') ?>>會員限定</option>
      </select>
      <button class="btn btn-primary" type="submit">搜尋</button>
    </form>
  </div>
</section>

<div class="container">
  <?php require __DIR__ . '/../includes/templates/flash.php'; ?>

  <nav class="tabs" aria-label="投票狀態">
    <?php foreach ($tabs as $key => $label): ?>
      <a href="<?= e(url('index.php', ['tab' => $key, 'q' => $keyword, 'mode' => $mode])) ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>>
        <?= e($label) ?><span class="count"><?= $counts[$key] ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php if ($pager['items'] === []): ?>
    <div class="empty">
      <div class="empty-icon" aria-hidden="true">🗳️</div>
      <?php if ($keyword !== '' || $mode !== ''): ?>
        <h2>找不到符合條件的投票</h2>
        <p>換個關鍵字或類型試試看。</p>
        <a class="btn btn-ghost" href="<?= e(url('index.php', ['tab' => $tab])) ?>">清除搜尋條件</a>
      <?php else: ?>
        <h2>目前沒有<?= e($tabs[$tab]) ?>的投票</h2>
        <p>晚點再回來看看吧！</p>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="poll-grid">
      <?php foreach ($pager['items'] as $poll): ?>
        <?php
        $state = poll_time_state($poll);
        $vote = $state === 'upcoming' ? null : current_vote($poll);
        [$c1, $c2] = cover_gradient($poll['id']);
        $pollUrl = url('poll.php', ['id' => $poll['id']]);
        $resultUrl = url('result.php', ['id' => $poll['id']]);
        ?>
        <article class="poll-card">
          <div class="poll-cover" style="--c1:<?= e($c1) ?>;--c2:<?= e($c2) ?>" aria-hidden="true"><?= e(first_char($poll['title'])) ?></div>
          <div class="poll-card-body">
            <div class="badges">
              <span class="badge badge-<?= e($poll['vote_mode']) ?>"><?= e(POLL_MODE_LABELS[$poll['vote_mode']]) ?></span>
              <?php if ($vote): ?>
                <span class="badge badge-voted">✓ 已投票</span>
              <?php elseif ($state === 'active'): ?>
                <span class="badge badge-neutral"><?= e(POLL_CHOICE_LABELS[$poll['choice_type']]) ?></span>
              <?php else: ?>
                <span class="badge badge-<?= e($state) ?>"><?= e(POLL_TIME_LABELS[$state]) ?></span>
              <?php endif; ?>
            </div>
            <h3><a href="<?= e($pollUrl) ?>"><?= e($poll['title']) ?></a></h3>

            <p class="poll-meta">
              <?php if ($state === 'upcoming'): ?>
                <span>📅 <?= e(fmt_dt($poll['start_at'])) ?> 開放投票</span>
              <?php elseif ($state === 'active'): ?>
                <span>👥 <?= number_format($poll['voter_count']) ?> 人參與</span>
                <span<?= is_within_hours($poll['end_at'], 24) ? ' class="is-urgent"' : '' ?> data-deadline="<?= e(date('c', strtotime($poll['end_at']))) ?>">⏰ <?= e(remaining_text($poll['end_at'])) ?></span>
              <?php else: ?>
                <span>👥 <?= number_format($poll['voter_count']) ?> 人參與</span>
                <span><?= e(fmt_dt($poll['end_at'], 'Y/m/d')) ?> 結束</span>
              <?php endif; ?>
            </p>

            <?php if ($state === 'upcoming'): ?>
              <button class="btn btn-primary btn-block" type="button" disabled><?= e(fmt_dt($poll['start_at'], 'm/d')) ?> 開放投票</button>
            <?php elseif ($state === 'active' && !$vote): ?>
              <a class="btn btn-primary btn-block" href="<?= e($pollUrl) ?>">去投票</a>
            <?php elseif (can_view_results($poll, $vote)): ?>
              <a class="btn btn-outline btn-block" href="<?= e($resultUrl) ?>">看結果</a>
            <?php else: ?>
              <button class="btn btn-ghost btn-block" type="button" disabled>結果未公開</button>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php require __DIR__ . '/../includes/templates/pagination.php'; ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/templates/footer.php'; ?>
