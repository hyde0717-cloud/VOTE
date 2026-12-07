<?php
/**
 * 投票頁（docs/01 V-03、V-05；docs/04 US-04～US-06、US-12）
 *
 * 依狀態顯示：
 *   form      可投票
 *   voted     已投過（顯示當時的選擇）
 *   locked    會員限定但未登入
 *   upcoming  尚未開始
 *   ended     已結束
 * 表單送到 vote.php；驗證失敗時，錯誤與已選選項經 Session 帶回本頁顯示。
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$id = query_int('id');
$poll = $id > 0 ? poll_find($id) : null;
if ($poll === null || !poll_is_public($poll)) {
    abort(404, '找不到此投票', '這個投票可能已下架或不存在。');
}

$user = current_user();
$state = poll_time_state($poll);
$vote = current_vote($poll);
$options = poll_options($poll['id']);
$isMultiple = $poll['choice_type'] === 'multiple';

if ($vote) {
    $view = 'voted';
} elseif ($state !== 'active') {
    $view = $state;
} elseif ($poll['vote_mode'] === 'member' && $user === null) {
    $view = 'locked';
} else {
    $view = 'form';
}

// vote.php 驗證失敗時帶回的錯誤與已選選項
$voteForm = $_SESSION['vote_form'][$poll['id']] ?? ['errors' => [], 'old' => []];
unset($_SESSION['vote_form'][$poll['id']]);
$errors = $voteForm['errors'];
$oldIds = $voteForm['old'];
$formError = $errors['_form'] ?? null;

$resultUrl = url('result.php', ['id' => $poll['id']]);
$shareUrl = absolute_url('poll.php', ['id' => $poll['id']]);

$pageTitle = $poll['title'];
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
        <?php if ($vote): ?><span class="badge badge-voted">✓ 已投票</span><?php endif; ?>
      </div>
      <h1><?= e($poll['title']) ?></h1>
      <p class="poll-meta">
        <span>📅 <?= e(fmt_dt($poll['start_at'])) ?> – <?= e(fmt_dt($poll['end_at'])) ?></span>
        <?php if ($state === 'active'): ?>
          <span<?= is_within_hours($poll['end_at'], 24) ? ' class="is-urgent"' : '' ?> data-deadline="<?= e(date('c', strtotime($poll['end_at']))) ?>">⏰ <?= e(remaining_text($poll['end_at'])) ?></span>
        <?php endif; ?>
        <?php if ($state !== 'upcoming'): ?>
          <span>👥 <?= number_format($poll['voter_count']) ?> 人參與</span>
        <?php endif; ?>
      </p>
      <?php if ($poll['description'] !== null && $poll['description'] !== ''): ?>
        <p class="poll-desc"><?= nl2br(e($poll['description'])) ?></p>
      <?php endif; ?>
    </header>

    <?php if ($view === 'voted'): ?>
      <div class="voted-box">
        <div class="voted-icon" aria-hidden="true">✓</div>
        <h2>你已經投過票了</h2>
        <p class="text-muted mb-0">你於 <?= e(fmt_dt($vote['created_at'])) ?> 投票，選擇了：</p>
        <div class="voted-choice"><?= e(implode('、', option_labels($options, $vote['option_ids']))) ?></div>
        <div class="form-actions" style="justify-content:center">
          <?php if (can_view_results($poll, $vote)): ?>
            <a class="btn btn-primary" href="<?= e($resultUrl) ?>">查看投票結果</a>
          <?php else: ?>
            <span class="text-muted text-small">結果將於 <?= e(fmt_dt($poll['end_at'])) ?> 投票結束後公布</span>
          <?php endif; ?>
          <a class="btn btn-ghost" href="<?= e(url('index.php')) ?>">看看其他投票</a>
        </div>
      </div>

    <?php elseif ($view === 'upcoming' || $view === 'ended'): ?>
      <div class="empty">
        <div class="empty-icon" aria-hidden="true"><?= $view === 'upcoming' ? '⏳' : '🏁' ?></div>
        <?php if ($view === 'upcoming'): ?>
          <h2>投票尚未開始</h2>
          <p>將於 <?= e(fmt_dt($poll['start_at'])) ?> 開放投票，敬請期待！</p>
        <?php else: ?>
          <h2>此投票已截止</h2>
          <p>投票已於 <?= e(fmt_dt($poll['end_at'])) ?> 結束。</p>
          <?php if (can_view_results($poll, null)): ?>
            <a class="btn btn-primary" href="<?= e($resultUrl) ?>">查看投票結果</a>
          <?php endif; ?>
        <?php endif; ?>
      </div>

    <?php elseif ($view === 'locked'): ?>
      <div class="alert alert-info">
        <span class="alert-icon" aria-hidden="true">🔒</span>
        <div class="alert-body">
          <p><strong>這是會員限定投票</strong></p>
          <p class="text-small">為確保一人一票，請先登入會員後再投票。還沒有帳號嗎？註冊只需要 1 分鐘。</p>
        </div>
      </div>
      <fieldset class="option-list" disabled>
        <legend>選項預覽</legend>
        <?php foreach ($options as $opt): ?>
          <label class="option">
            <input type="<?= $isMultiple ? 'checkbox' : 'radio' ?>">
            <span class="option-text">
              <span class="option-label"><?= e($opt['label']) ?></span>
              <?php if ($opt['description']): ?><span class="option-desc"><?= e($opt['description']) ?></span><?php endif; ?>
            </span>
          </label>
        <?php endforeach; ?>
      </fieldset>
      <div class="form-actions">
        <a class="btn btn-primary" href="<?= e(url('login.php', ['redirect' => url('poll.php', ['id' => $poll['id']])])) ?>">登入後投票</a>
        <a class="btn btn-outline" href="<?= e(url('register.php')) ?>">註冊會員</a>
      </div>

    <?php else: ?>
      <form action="<?= e(url('vote.php')) ?>" method="post" data-once<?= $isMultiple ? ' data-max-choices="' . (int) $poll['max_choices'] . '"' : '' ?> novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="poll_id" value="<?= (int) $poll['id'] ?>">

        <fieldset class="option-list<?= error_class($errors, 'options') ?>"<?= field_aria($errors, 'options') ?>>
          <legend>
            <?php if ($isMultiple): ?>
              請選擇 1 – <?= (int) $poll['max_choices'] ?> 個選項
              <span class="choice-hint">（已選 <span data-choice-count><?= count($oldIds) ?></span> / <?= (int) $poll['max_choices'] ?>）</span>
            <?php else: ?>
              請選擇一個選項
            <?php endif; ?>
          </legend>
          <?= field_error($errors, 'options') ?>
          <?php foreach ($options as $opt): ?>
            <label class="option">
              <input type="<?= $isMultiple ? 'checkbox' : 'radio' ?>" name="options[]" value="<?= (int) $opt['id'] ?>"<?= checked(in_array($opt['id'], $oldIds, true)) ?>>
              <span class="option-text">
                <span class="option-label"><?= e($opt['label']) ?></span>
                <?php if ($opt['description']): ?><span class="option-desc"><?= e($opt['description']) ?></span><?php endif; ?>
              </span>
            </label>
          <?php endforeach; ?>
        </fieldset>

        <div class="form-actions">
          <button class="btn btn-primary" type="submit" data-loading-text="送出中…">送出投票</button>
          <a class="btn btn-link" href="<?= e($resultUrl) ?>">查看結果 →</a>
        </div>
      </form>
    <?php endif; ?>

    <div class="share">
      <label class="visually-hidden" for="share-url">投票連結</label>
      <input type="text" id="share-url" value="<?= e($shareUrl) ?>" readonly>
      <button class="btn btn-ghost btn-sm" type="button" data-copy="share-url" hidden>複製連結</button>
    </div>
  </article>
</div>
<?php require __DIR__ . '/../includes/templates/footer.php'; ?>
