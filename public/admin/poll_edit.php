<?php
/**
 * 後台：新增／編輯投票（docs/01 A-03、A-04、4.5；docs/04 US-20、US-23）
 *
 * ?id= 省略時為新增。已有人投票時，投票類型、選擇方式、開始時間與選項增刪會被鎖定。
 * 選項以 option_id[]、option_label[]、option_desc[]、option_image[] 依順序對應。
 */
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';

$admin = require_admin();

$id = query_int('id');
$poll = null;
if ($id > 0) {
    $poll = poll_find($id);
    if ($poll === null) {
        abort(404, '找不到此投票', '這個投票可能已被刪除。');
    }
}
$isNew = $poll === null;
$locked = !$isNew && poll_has_votes($poll);

// 表單初始值
if ($isNew) {
    $form = [
        'title' => '', 'description' => '', 'vote_mode' => 'guest', 'choice_type' => 'single', 'max_choices' => '2',
        'result_visibility' => 'after_vote', 'guest_ip_limit' => '3', 'start_at' => '', 'end_at' => '',
        'options' => array_fill(0, 5, ['id' => '', 'label' => '', 'description' => '']),
    ];
} else {
    $form = [
        'title' => $poll['title'], 'description' => (string) $poll['description'],
        'vote_mode' => $poll['vote_mode'], 'choice_type' => $poll['choice_type'], 'max_choices' => (string) $poll['max_choices'],
        'result_visibility' => $poll['result_visibility'], 'guest_ip_limit' => (string) $poll['guest_ip_limit'],
        'start_at' => to_datetime_local($poll['start_at']), 'end_at' => to_datetime_local($poll['end_at']),
        'options' => array_map(static fn ($o) => [
            'id' => (string) $o['id'], 'label' => $o['label'], 'description' => (string) $o['description'],
        ], poll_options($poll['id'])),
    ];
}
$errors = [];

if (is_post()) {
    csrf_verify();
    $form = read_poll_form();
    $publish = input('save') === 'publish';
    $result = validate_poll_form($form, $poll, $locked, $publish);

    if (isset($result['_ok'])) {
        $fields = $result['_ok']['fields'];
        $options = $result['_ok']['options'];
        $becomesPublished = $publish && ($isNew || $poll['status'] !== 'published');
        if ($isNew) {
            $fields['status'] = $publish ? 'published' : 'draft';
        } elseif ($becomesPublished) {
            $fields['status'] = 'published';
        }
        if ($becomesPublished) {
            $fields['published_at'] = date('Y-m-d H:i:s');
        }

        $savedId = poll_save($poll, $fields, $options, $admin['id']);

        if ($isNew) {
            admin_log($admin['id'], 'poll.create', 'poll', $savedId);
        } else {
            $detail = poll_change_detail($poll, $fields, $options);
            if ($detail) {
                admin_log($admin['id'], 'poll.update', 'poll', $savedId, $detail);
            }
        }
        if ($becomesPublished) {
            admin_log($admin['id'], 'poll.publish', 'poll', $savedId);
        }

        $message = $isNew ? ($publish ? '投票已建立並上架。' : '投票已存成草稿。') : ($becomesPublished ? '變更已儲存，投票已上架。' : '變更已儲存。');
        if (has_uploaded_images()) {
            $message .= '（目前為假資料模式，上傳的圖片已通過檢查，但不會實際儲存。）';
        }
        flash('success', $message);
        redirect(url('admin/polls.php'));
    }

    $errors = $result;
    // 重新顯示時，未鎖定的表單至少保留 2 列選項
    while (!$locked && count($form['options']) < POLL_MIN_OPTIONS) {
        $form['options'][] = ['id' => '', 'label' => '', 'description' => ''];
    }
}

/** 修改前後差異，寫入 admin_logs.detail */
function poll_change_detail(array $poll, array $fields, array $options): ?array
{
    $before = $after = [];
    foreach (['title', 'description', 'vote_mode', 'choice_type', 'max_choices', 'result_visibility', 'guest_ip_limit', 'start_at', 'end_at'] as $key) {
        if ((string) $poll[$key] !== (string) $fields[$key]) {
            $before[$key] = $poll[$key];
            $after[$key] = $fields[$key];
        }
    }
    $oldLabels = array_column(poll_options($poll['id']), 'label', 'id');
    $newLabels = [];
    foreach ($options as $opt) {
        if ($opt['id'] !== null) {
            $newLabels[$opt['id']] = $opt['label'];
        }
    }
    foreach ($oldLabels as $optId => $label) {
        if (!isset($newLabels[$optId])) {
            $before["選項 #{$optId}"] = $label;
            $after["選項 #{$optId}"] = null;
        } elseif ($newLabels[$optId] !== $label) {
            $before["選項 #{$optId}"] = $label;
            $after["選項 #{$optId}"] = $newLabels[$optId];
        }
    }
    foreach ($options as $opt) {
        if ($opt['id'] === null) {
            $after['新增選項'][] = $opt['label'];
        }
    }
    return ($before || $after) ? ['before' => $before, 'after' => $after] : null;
}

function has_uploaded_images(): bool
{
    foreach ($_FILES as $file) {
        foreach ((array) $file['error'] as $error) {
            if ($error === UPLOAD_ERR_OK) {
                return true;
            }
        }
    }
    return false;
}

/** 一列選項的 HTML；$i 為 null 時用於 JavaScript 新增列的 <template> */
function option_row_html(array $row, ?int $i, array $errors, bool $locked): string
{
    $labelKey = "option_label.$i";
    $descKey = "option_desc.$i";
    $imageKey = "option_image.$i";
    ob_start();
    ?>
    <li class="option-row">
      <div class="option-row-fields">
        <input type="hidden" name="option_id[]" value="<?= e($row['id']) ?>">
        <div class="field<?= error_class($errors, $labelKey) ?>">
          <input type="text" name="option_label[]" value="<?= e($row['label']) ?>" maxlength="100" placeholder="選項文字" aria-label="選項文字"<?= $locked ? ' required' : '' ?><?= field_aria($errors, $labelKey) ?>>
          <?= field_error($errors, $labelKey) ?>
        </div>
        <div class="field<?= error_class($errors, $descKey) ?>">
          <input type="text" name="option_desc[]" value="<?= e($row['description']) ?>" maxlength="255" placeholder="補充說明（選填）" aria-label="補充說明"<?= field_aria($errors, $descKey) ?>>
          <?= field_error($errors, $descKey) ?>
        </div>
        <?php if (!$locked): ?>
          <div class="field option-file<?= error_class($errors, $imageKey) ?>">
            <input type="file" name="option_image[]" accept="image/jpeg,image/png,image/webp" aria-label="選項圖片（選填）"<?= field_aria($errors, $imageKey) ?>>
            <?= field_error($errors, $imageKey) ?>
          </div>
        <?php endif; ?>
      </div>
      <?php if (!$locked): ?>
        <div class="option-row-tools">
          <button class="icon-btn" type="button" data-move="up" aria-label="上移">↑</button>
          <button class="icon-btn" type="button" data-move="down" aria-label="下移">↓</button>
          <button class="icon-btn danger" type="button" data-remove aria-label="刪除選項">✕</button>
        </div>
      <?php endif; ?>
    </li>
    <?php
    return (string) ob_get_clean();
}

$lockHint = '<span class="lock-note">🔒 已鎖定</span>';
$formError = $errors ? '資料有誤，請依欄位下方的說明修正。' : null;
[$c1, $c2] = cover_gradient($poll['id'] ?? 0);

$pageTitle = $isNew ? '新增投票' : '編輯投票：' . $poll['title'];
$layout = 'admin';
$activeNav = 'polls';
require __DIR__ . '/../../includes/templates/header.php';
?>
<a class="back-link" href="<?= e(url('admin/polls.php')) ?>">← 返回投票管理</a>
<div class="page-head">
  <div>
    <h1><?= $isNew ? '新增投票' : '編輯投票' ?></h1>
    <?php if (!$isNew): ?>
      <p class="text-muted">
        建立：<?= e(user_find($poll['created_by'])['username'] ?? '—') ?> <?= e(fmt_dt($poll['created_at'])) ?>
        · 最後修改：<?= e(user_find((int) ($poll['updated_by'] ?? $poll['created_by']))['username'] ?? '—') ?> <?= e(fmt_dt($poll['updated_at'])) ?>
      </p>
    <?php endif; ?>
  </div>
  <?php if (!$isNew): ?>
    <div class="badges">
      <span class="badge badge-<?= e($poll['status']) ?>"><?= e(POLL_STATUS_LABELS[$poll['status']]) ?></span>
      <?php $state = poll_time_state($poll); ?>
      <span class="badge badge-<?= e($state) ?>"><?= e(POLL_TIME_LABELS[$state]) ?></span>
    </div>
  <?php endif; ?>
</div>

<?php if ($locked): ?>
  <div class="alert alert-warning">
    <span class="alert-icon" aria-hidden="true">⚠️</span>
    <div class="alert-body">
      <p><strong>已有 <?= number_format($poll['voter_count']) ?> 人投票，部分設定已鎖定</strong></p>
      <p class="text-small">為維護投票公正性，無法變更投票類型、選擇方式、開始時間，也無法新增或刪除選項。選項文字僅限修正錯字，修改內容會記錄在操作紀錄中。</p>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/templates/flash.php'; ?>

<form class="card poll-form" action="<?= e(url('admin/poll_edit.php', ['id' => $poll['id'] ?? null])) ?>" method="post" enctype="multipart/form-data" data-once novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= UPLOAD_MAX_BYTES ?>">

  <fieldset class="form-section">
    <legend>基本資料</legend>
    <div class="form">
      <div class="field<?= error_class($errors, 'title') ?>">
        <label for="title">投票標題 <span class="req">*</span></label>
        <input type="text" id="title" name="title" value="<?= e($form['title']) ?>" required maxlength="150" placeholder="例如：午餐吃什麼？"<?= field_aria($errors, 'title') ?>>
        <?= field_error($errors, 'title') ?>
      </div>
      <div class="field<?= error_class($errors, 'description') ?>">
        <label for="description">投票說明</label>
        <textarea id="description" name="description" placeholder="說明投票目的、規則或注意事項（選填）"<?= field_aria($errors, 'description') ?>><?= e($form['description']) ?></textarea>
        <?= field_error($errors, 'description') ?>
      </div>
      <div class="field<?= error_class($errors, 'cover_image') ?>">
        <label for="cover_image">封面圖片</label>
        <?php if (!$isNew): ?>
          <div class="cover-preview" style="--c1:<?= e($c1) ?>;--c2:<?= e($c2) ?>" aria-hidden="true"><?= e(first_char($poll['title'])) ?></div>
        <?php endif; ?>
        <input type="file" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/webp"<?= field_aria($errors, 'cover_image', 'cover-hint') ?>>
        <?= field_error($errors, 'cover_image') ?>
        <span class="hint" id="cover-hint">JPG／PNG／WebP，2MB 以內，建議比例 16:9。未上傳時以標題首字自動產生封面。</span>
      </div>
    </div>
  </fieldset>

  <fieldset class="form-section">
    <legend>投票設定</legend>
    <div class="form">
      <div class="field<?= error_class($errors, 'vote_mode') ?>">
        <span class="label">投票類型 <?= $locked ? $lockHint : '<span class="req">*</span>' ?></span>
        <div class="radio-group">
          <?php foreach (['guest' => '免登入投票', 'member' => '🔒 會員限定'] as $value => $label): ?>
            <label class="radio-pill"><input type="radio" name="vote_mode" value="<?= e($value) ?>"<?= checked($form['vote_mode'] === $value) ?><?= $locked ? ' disabled' : '' ?>><?= e($label) ?></label>
          <?php endforeach; ?>
        </div>
        <?= field_error($errors, 'vote_mode') ?>
        <span class="hint">免登入投票以瀏覽器與 IP 判斷重複，無法完全防止重複投票；需要嚴謹結果時請選「會員限定」。</span>
      </div>

      <div class="field<?= error_class($errors, 'choice_type') . error_class($errors, 'max_choices') ?>">
        <span class="label">選擇方式 <?= $locked ? $lockHint : '<span class="req">*</span>' ?></span>
        <div class="field-inline">
          <div class="radio-group">
            <?php foreach (POLL_CHOICE_LABELS as $value => $label): ?>
              <label class="radio-pill"><input type="radio" name="choice_type" value="<?= e($value) ?>"<?= checked($form['choice_type'] === $value) ?><?= $locked ? ' disabled' : '' ?>><?= e($label) ?></label>
            <?php endforeach; ?>
          </div>
          <label class="field-inline multi-only" for="max_choices">最多可選
            <input type="number" id="max_choices" name="max_choices" value="<?= e($form['max_choices']) ?>" min="1" max="<?= POLL_MAX_OPTIONS ?>"<?= $locked ? ' disabled' : '' ?><?= field_aria($errors, 'max_choices') ?>> 項
          </label>
        </div>
        <?= field_error($errors, 'choice_type') ?>
        <?= field_error($errors, 'max_choices') ?>
      </div>

      <div class="form-row">
        <div class="field<?= error_class($errors, 'result_visibility') ?>">
          <label for="result_visibility">結果公開方式 <span class="req">*</span></label>
          <select id="result_visibility" name="result_visibility"<?= field_aria($errors, 'result_visibility') ?>>
            <?php foreach (POLL_VISIBILITY_LABELS as $value => $label): ?>
              <option value="<?= e($value) ?>"<?= selected($form['result_visibility'] === $value) ?>><?= e($label) ?><?= $value === 'after_vote' ? '（預設）' : '' ?></option>
            <?php endforeach; ?>
          </select>
          <?= field_error($errors, 'result_visibility') ?>
        </div>
        <div class="field<?= error_class($errors, 'guest_ip_limit') ?>">
          <label for="guest_ip_limit">訪客同一 IP 投票上限</label>
          <div class="field-inline"><input type="number" id="guest_ip_limit" name="guest_ip_limit" value="<?= e($form['guest_ip_limit']) ?>" min="0" max="65535"<?= field_aria($errors, 'guest_ip_limit', 'ip-hint') ?>> 票</div>
          <?= field_error($errors, 'guest_ip_limit') ?>
          <span class="hint" id="ip-hint">僅適用免登入投票；0 表示不限制</span>
        </div>
      </div>
    </div>
  </fieldset>

  <fieldset class="form-section">
    <legend>投票期間</legend>
    <div class="form-row">
      <div class="field<?= error_class($errors, 'start_at') ?>">
        <label for="start_at">開始時間 <?= $locked ? $lockHint : '<span class="req">*</span>' ?></label>
        <input type="datetime-local" id="start_at" name="start_at" value="<?= e($form['start_at']) ?>" required<?= $locked ? ' disabled' : '' ?><?= field_aria($errors, 'start_at') ?>>
        <?= field_error($errors, 'start_at') ?>
      </div>
      <div class="field<?= error_class($errors, 'end_at') ?>">
        <label for="end_at">結束時間 <span class="req">*</span></label>
        <input type="datetime-local" id="end_at" name="end_at" value="<?= e($form['end_at']) ?>" required<?= $locked ? ' min="' . e(date('Y-m-d\TH:i')) . '"' : '' ?><?= field_aria($errors, 'end_at', $locked ? 'end-hint' : null) ?>>
        <?= field_error($errors, 'end_at') ?>
        <?php if ($locked): ?><span class="hint" id="end-hint">可延後或提前，但不可早於現在</span><?php endif; ?>
      </div>
    </div>
  </fieldset>

  <fieldset class="form-section">
    <legend>
      投票選項
      <?php if ($locked): ?>
        <span class="lock-note">🔒 不可新增或刪除</span>
      <?php else: ?>
        <span class="option-count" data-option-count="option-list"><?= count($form['options']) ?> / <?= POLL_MAX_OPTIONS ?></span>
      <?php endif; ?>
    </legend>
    <?php if (!$locked): ?>
      <p class="hint">至少 <?= POLL_MIN_OPTIONS ?> 個、最多 <?= POLL_MAX_OPTIONS ?> 個選項；空白的選項會自動忽略。</p>
    <?php endif; ?>
    <?php if (isset($errors['options'])): ?>
      <div class="field has-error"><?= field_error($errors, 'options') ?></div>
    <?php endif; ?>

    <ol class="option-editor" id="option-list"<?= $locked ? '' : ' data-option-editor data-template="option-row-template"' ?>>
      <?php foreach ($form['options'] as $i => $row): ?>
        <?= option_row_html($row, $i, $errors, $locked) ?>
      <?php endforeach; ?>
    </ol>

    <?php if (!$locked): ?>
      <button class="btn btn-outline btn-sm" type="button" data-add-option="option-list" hidden>＋ 新增選項</button>
      <template id="option-row-template">
        <?= option_row_html(['id' => '', 'label' => '', 'description' => ''], null, [], false) ?>
      </template>
    <?php endif; ?>
  </fieldset>

  <div class="form-actions form-actions-end">
    <a class="btn btn-link" href="<?= e(url('admin/polls.php')) ?>">取消</a>
    <?php if ($isNew): ?>
      <button class="btn btn-ghost" type="submit" name="save" value="draft">存成草稿</button>
      <button class="btn btn-primary" type="submit" name="save" value="publish">儲存並上架</button>
    <?php else: ?>
      <button class="btn <?= $poll['status'] === 'published' ? 'btn-primary' : 'btn-ghost' ?>" type="submit" name="save" value="save">儲存變更</button>
      <?php if ($poll['status'] !== 'published'): ?>
        <button class="btn btn-primary" type="submit" name="save" value="publish">儲存並上架</button>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</form>
<?php require __DIR__ . '/../../includes/templates/footer.php'; ?>
