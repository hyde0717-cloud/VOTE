<?php
/**
 * 後台：詳細結果與 CSV 匯出（docs/01 A-09；docs/04 US-25）
 * 不受結果公開設定限制。?export=csv 下載 UTF-8（含 BOM）的 CSV，Excel 開啟不亂碼。
 */
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();

$poll = poll_find(query_int('id'));
if ($poll === null) {
    abort(404, '找不到此投票');
}
$results = poll_results($poll);

if (query('export') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="poll-' . $poll['id'] . '-results.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['投票', $poll['title']], ',', '"', '');
    fputcsv($out, ['期間', fmt_dt($poll['start_at']) . ' ~ ' . fmt_dt($poll['end_at'])], ',', '"', '');
    fputcsv($out, ['參與人數', $results['voters']], ',', '"', '');
    fputcsv($out, [], ',', '"', '');
    fputcsv($out, ['選項', '票數', '百分比'], ',', '"', '');
    foreach ($results['options'] as $opt) {
        fputcsv($out, [$opt['label'], $opt['vote_count'], format_pct($opt['pct'])], ',', '"', '');
    }
    fputcsv($out, ['合計', $results['total'], $results['total'] > 0 ? '100.0%' : '0.0%'], ',', '"', '');
    fclose($out);
    exit;
}

$state = poll_time_state($poll);
$daily = poll_daily_counts($poll);
$dailyMax = $daily ? max($daily) : 0;
$split = poll_voter_split($poll['id']);
$splitTotal = $split['member'] + $split['guest'];
$memberPct = $splitTotal > 0 ? round($split['member'] * 100 / $splitTotal, 1) : 0.0;
$todayCount = $daily[date('Y-m-d')] ?? 0;

$pageTitle = '詳細結果：' . $poll['title'];
$layout = 'admin';
$activeNav = 'polls';
require __DIR__ . '/../../includes/templates/header.php';
?>
<a class="back-link" href="<?= e(url('admin/polls.php')) ?>">← 返回投票管理</a>
<div class="page-head">
  <div>
    <h1><?= e($poll['title']) ?></h1>
    <p class="text-muted">
      <?= e(fmt_dt($poll['start_at'])) ?> – <?= e(fmt_dt($poll['end_at'])) ?>
      · <?= e(POLL_MODE_LABELS[$poll['vote_mode']]) ?>・<?= e(POLL_CHOICE_LABELS[$poll['choice_type']]) ?>
      · 結果公開：<?= e(POLL_VISIBILITY_LABELS[$poll['result_visibility']]) ?>
    </p>
  </div>
  <div class="form-actions">
    <a class="btn btn-ghost" href="<?= e(url('admin/poll_edit.php', ['id' => $poll['id']])) ?>">編輯</a>
    <a class="btn btn-primary" href="<?= e(url('admin/poll_result.php', ['id' => $poll['id'], 'export' => 'csv'])) ?>">⬇ 匯出 CSV</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat"><div class="stat-label">總票數</div><div class="stat-value"><?= number_format($results['total']) ?></div></div>
  <div class="stat"><div class="stat-label">參與人數</div><div class="stat-value"><?= number_format($results['voters']) ?></div></div>
  <div class="stat"><div class="stat-label">今日投票</div><div class="stat-value"><?= number_format($todayCount) ?></div></div>
  <div class="stat">
    <div class="stat-label"><?= $state === 'active' ? '剩餘時間' : '狀態' ?></div>
    <div class="stat-value"><?= e($state === 'active' ? str_replace('剩 ', '', remaining_text($poll['end_at'])) : POLL_TIME_LABELS[$state]) ?></div>
  </div>
</div>

<div class="grid-2">
  <section class="card">
    <h2 class="section-title">各選項得票</h2>
    <ol class="bars">
      <?php foreach ($results['options'] as $opt): ?>
        <li class="bar<?= $opt['is_top'] ? ' is-top' : '' ?>" style="--pct: <?= e(sprintf('%.1f', $opt['pct'])) ?>%">
          <span class="bar-label"><?= $opt['is_top'] ? '🏆 ' : '' ?><?= e($opt['label']) ?></span>
          <span class="bar-value"><strong><?= number_format($opt['vote_count']) ?></strong> 票・<?= e(format_pct($opt['pct'])) ?></span>
          <span class="bar-track" aria-hidden="true"><span class="bar-fill"></span></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>

  <div>
    <section class="card">
      <h2 class="section-title">每日投票數</h2>
      <?php if ($daily === []): ?>
        <p class="text-muted mb-0">尚無投票紀錄。</p>
      <?php else: ?>
        <?php $dailyLabel = implode('、', array_map(static fn ($d, $n) => date('m/d', strtotime($d)) . " {$n} 票", array_keys($daily), $daily)); ?>
        <div class="col-chart" role="img" aria-label="每日投票數：<?= e($dailyLabel) ?>">
          <?php foreach ($daily as $count): ?>
            <div class="col"><div class="col-bar" style="--h: <?= $dailyMax > 0 ? round($count * 100 / $dailyMax) : 0 ?>%"><span><?= $count ?></span></div></div>
          <?php endforeach; ?>
        </div>
        <div class="col-labels">
          <?php foreach (array_keys($daily) as $day): ?><span><?= e(date('m/d', strtotime($day))) ?></span><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2 class="section-title">投票者身分</h2>
      <?php if ($splitTotal === 0): ?>
        <p class="text-muted mb-0">尚無投票紀錄。</p>
      <?php else: ?>
        <div class="split-bar" role="img" aria-label="會員 <?= $split['member'] ?> 人（<?= e(format_pct($memberPct)) ?>），訪客 <?= $split['guest'] ?> 人（<?= e(format_pct(100 - $memberPct)) ?>）">
          <?php if ($split['member'] > 0): ?><span style="--pct: <?= e(sprintf('%.1f', $memberPct)) ?>%; --c: #4F46E5">會員 <?= $split['member'] ?></span><?php endif; ?>
          <?php if ($split['guest'] > 0): ?><span style="--pct: <?= e(sprintf('%.1f', 100 - $memberPct)) ?>%; --c: #0EA5E9">訪客 <?= $split['guest'] ?></span><?php endif; ?>
        </div>
        <p class="hint mt-6 mb-0">會員 <?= e(format_pct($memberPct)) ?> ・ 訪客 <?= e(format_pct(100 - $memberPct)) ?></p>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php require __DIR__ . '/../../includes/templates/footer.php'; ?>
