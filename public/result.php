<?php
/**
 * 結果頁（docs/01 V-06、V-07；docs/04 US-07、US-08、US-13）
 * ?chart=bar（預設）或 ?chart=pie，切換不需要 JavaScript。
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$id = query_int('id');
$poll = $id > 0 ? poll_find($id) : null;
if ($poll === null || !poll_is_public($poll)) {
    abort(404, '找不到此投票', '這個投票可能已下架或不存在。');
}

$state = poll_time_state($poll);
$vote = current_vote($poll);
$canView = can_view_results($poll, $vote);
$chart = query('chart') === 'pie' ? 'pie' : 'bar';
$results = $canView ? poll_results($poll) : null;
$mine = $vote['option_ids'] ?? [];

$pageTitle = '投票結果：' . $poll['title'];
$activeNav = 'polls';
require __DIR__ . '/../includes/templates/header.php';
?>
<div class="container-narrow">
  <a class="back-link" href="<?= e(url('index.php')) ?>">← 返回投票列表</a>

  <?php require __DIR__ . '/../includes/templates/flash.php'; ?>

  <article class="card">
    <header class="poll-header">
      <div class="badges">
        <span class="badge badge-<?= e($state) ?>"><?= e(POLL_TIME_LABELS[$state]) ?></span>
        <span class="badge badge-<?= e($poll['vote_mode']) ?>"><?= e(POLL_MODE_LABELS[$poll['vote_mode']]) ?></span>
        <span class="badge badge-neutral"><?= e(POLL_CHOICE_LABELS[$poll['choice_type']]) ?></span>
      </div>
      <h1><?= e($poll['title']) ?></h1>
      <p class="poll-meta">
        <span>📅 <?= e(fmt_dt($poll['start_at'])) ?> – <?= e(fmt_dt($poll['end_at'])) ?></span>
        <span><?= $state === 'ended' ? '投票已結束' : '結果即時更新中' ?></span>
      </p>
    </header>

    <?php if (!$canView): ?>
      <div class="empty">
        <div class="empty-icon" aria-hidden="true">🙈</div>
        <?php if ($poll['result_visibility'] === 'after_vote'): ?>
          <h2>投票後即可查看結果</h2>
          <p>先投下你的一票，就能看到大家的選擇囉！<br>投票結束（<?= e(fmt_dt($poll['end_at'])) ?>）後，結果將對所有人公開。</p>
          <?php if ($state === 'active'): ?>
            <a class="btn btn-primary" href="<?= e(url('poll.php', ['id' => $poll['id']])) ?>">去投票</a>
          <?php endif; ?>
        <?php elseif ($poll['result_visibility'] === 'after_end'): ?>
          <h2>結果尚未公布</h2>
          <p>結果將於 <?= e(fmt_dt($poll['end_at'])) ?> 投票結束後公布。</p>
          <?php if ($state === 'active' && !$vote): ?>
            <a class="btn btn-primary" href="<?= e(url('poll.php', ['id' => $poll['id']])) ?>">去投票</a>
          <?php endif; ?>
        <?php else: ?>
          <h2>本投票結果不公開</h2>
          <p>此投票的結果僅提供主辦單位參考。</p>
        <?php endif; ?>
      </div>

    <?php else: ?>
      <div class="summary mt-6">
        <div class="summary-item"><strong><?= number_format($results['total']) ?></strong><span>總票數</span></div>
        <div class="summary-item"><strong><?= number_format($results['voters']) ?></strong><span>參與人數</span></div>
        <div class="summary-item"><strong><?= count($results['options']) ?></strong><span>選項數</span></div>
      </div>

      <div class="result-head">
        <h2>投票結果</h2>
        <nav class="chart-switch" aria-label="圖表類型">
          <a href="<?= e(url('result.php', ['id' => $poll['id']])) ?>"<?= $chart === 'bar' ? ' aria-current="page"' : '' ?>>長條圖</a>
          <a href="<?= e(url('result.php', ['id' => $poll['id'], 'chart' => 'pie'])) ?>"<?= $chart === 'pie' ? ' aria-current="page"' : '' ?>>圓餅圖</a>
        </nav>
      </div>

      <?php if ($poll['choice_type'] === 'multiple'): ?>
        <p class="hint">複選投票：百分比以總票數計算，總票數會大於參與人數。</p>
      <?php endif; ?>

      <?php if ($chart === 'bar'): ?>
        <ol class="bars">
          <?php foreach ($results['options'] as $opt): ?>
            <li class="bar<?= $opt['is_top'] ? ' is-top' : '' ?>" style="--pct: <?= e(sprintf('%.1f', $opt['pct'])) ?>%">
              <span class="bar-label">
                <?= $opt['is_top'] ? '🏆 ' : '' ?><?= e($opt['label']) ?>
                <?php if (in_array($opt['id'], $mine, true)): ?><span class="tag-mine">你的選擇</span><?php endif; ?>
              </span>
              <span class="bar-value"><strong><?= number_format($opt['vote_count']) ?></strong> 票・<?= e(format_pct($opt['pct'])) ?></span>
              <span class="bar-track" aria-hidden="true"><span class="bar-fill"></span></span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?>
        <?php
        $pieLabel = implode('、', array_map(static fn ($o) => $o['label'] . ' ' . format_pct($o['pct']), $results['options']));
        ?>
        <div class="pie-wrap">
          <div class="pie" role="img" aria-label="圓餅圖：<?= e($pieLabel) ?>" style="background: <?= e(pie_gradient($results)) ?>">
            <div class="pie-center"><strong><?= number_format($results['total']) ?></strong><span>總票數</span></div>
          </div>
          <ul class="legend">
            <?php foreach ($results['options'] as $opt): ?>
              <li>
                <span class="swatch" style="--c:<?= e($opt['color']) ?>"></span>
                <span><?= $opt['is_top'] ? '🏆 ' : '' ?><?= e($opt['label']) ?></span>
                <?php if (in_array($opt['id'], $mine, true)): ?><span class="tag-mine">你的選擇</span><?php endif; ?>
                <span class="value"><?= number_format($opt['vote_count']) ?> 票・<?= e(format_pct($opt['pct'])) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <div class="share">
      <a class="btn btn-ghost btn-sm" href="<?= e(url('index.php')) ?>">看看其他投票</a>
    </div>
  </article>
</div>
<?php require __DIR__ . '/../includes/templates/footer.php'; ?>
