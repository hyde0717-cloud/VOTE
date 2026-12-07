<?php
/**
 * 顯示 Flash 訊息（顯示一次即清除）。
 * 另可設定 $formError 顯示表單層級的錯誤（例如帳號或密碼錯誤）。
 */
declare(strict_types=1);

$alertIcons = ['success' => '✅', 'error' => '⚠️', 'info' => 'ℹ️', 'warning' => '⚠️'];
$alerts = take_flashes();
if (!empty($formError)) {
    $alerts[] = ['type' => 'error', 'message' => $formError];
}
?>
<?php foreach ($alerts as $alert): ?>
  <div class="alert alert-<?= e($alert['type']) ?>" role="<?= $alert['type'] === 'error' ? 'alert' : 'status' ?>">
    <span class="alert-icon" aria-hidden="true"><?= $alertIcons[$alert['type']] ?? 'ℹ️' ?></span>
    <div class="alert-body"><p><?= e($alert['message']) ?></p></div>
  </div>
<?php endforeach; ?>
