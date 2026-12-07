<?php
/**
 * 共用頁尾（與 header.php 成對使用）
 */
declare(strict_types=1);
?>
<?php if (($layout ?? 'site') === 'admin'): ?>
    </main>
  </div>
<?php else: ?>
  </main>

  <footer class="site-footer">
    <div class="container">© <?= date('Y') ?> <?= e(APP_NAME) ?> · 讓每個意見都被看見</div>
  </footer>
<?php endif; ?>

  <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
